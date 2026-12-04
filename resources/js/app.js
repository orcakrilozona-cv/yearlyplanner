import Alpine from 'alpinejs';
import { buildCalendarIcs } from './calendar-export';
import {
    CATEGORY_MY_DEFAULTS,
    HOLIDAY_MY_TITLES,
    PRESET_MY_TRANSLATIONS,
    THEME_MY_TRANSLATIONS,
    TRANSLATIONS,
} from './i18n';
import {
    MAX_BACKUP_BYTES,
    MAX_YEAR,
    MIN_YEAR,
    dateKey,
    dateOverlapsYear,
    daysInMonth,
    defaultMonthlyNotes,
    defaultQuarterlyNotes,
    groupEvents,
    migrateStoredState,
    monthBounds,
    normalizeBackup,
    normalizeHolidays,
    normalizePlannerState,
    storageEnvelope,
    createId,
    DEFAULT_CATEGORIES,
} from './planner-state';

window.Alpine = Alpine;

let supportsDisplayTransition;
function canTransitionDisplay() {
    if (supportsDisplayTransition !== undefined) return supportsDisplayTransition;
    if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
        return false;
    }
    const probe = document.createElement('div');
    probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
    document.body.appendChild(probe);
    getComputedStyle(probe).display;
    probe.style.display = 'none';
    supportsDisplayTransition = getComputedStyle(probe).display === 'block';
    probe.remove();
    return supportsDisplayTransition;
}

function supportsTopLayerExit() {
    return Boolean(window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay());
}

async function closeTopLayerDialog(dialog) {
    if (!dialog || !dialog.open) return;
    if (!supportsTopLayerExit()) {
        dialog.setAttribute('data-closing', '');
        const animations = dialog.getAnimations({ subtree: true });
        if (animations.length > 0) {
            await Promise.race([
                Promise.allSettled(animations.map((a) => a.finished)),
                new Promise((resolve) => setTimeout(resolve, 400)),
            ]);
        }
        if (!dialog.hasAttribute('data-closing')) return;
        dialog.removeAttribute('data-closing');
    }
    dialog.close();
}

function wireDialogEnhancements(dialog, onCloseCallback) {
    if (!dialog || dialog.dataset.enhanced === 'true') return;
    dialog.dataset.enhanced = 'true';

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeTopLayerDialog(dialog);
    });

    dialog.addEventListener('close', () => {
        dialog.returnValue = '';
        onCloseCallback?.();
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = outside(e);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e)) {
                closeTopLayerDialog(dialog);
            }
        });
    }
}

function wireStudioMenu(trigger, popover) {
    if (!trigger || !popover || popover.dataset.enhanced === 'true') return;
    popover.dataset.enhanced = 'true';

    const menu = popover.querySelector('[focusgroup~="menu"]');
    if (!menu) return;

    let enterOnOpen = false;
    let pointerOpen = false;
    const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
    const supportsAnchor = Boolean(window.CSS?.supports?.('position-area', 'block-end'));

    const isOpen = () => (supportsPopover ? popover.matches(':popover-open') : popover.hasAttribute('data-fallback-open'));
    const enabledItems = () => [...menu.querySelectorAll('button')]
        .filter((item) => !item.disabled && item.getAttribute('aria-disabled') !== 'true');

    const positionFallbackMenu = () => {
        if (supportsAnchor || !isOpen()) return;
        const rect = trigger.getBoundingClientRect();
        const menuRect = popover.getBoundingClientRect();
        const left = Math.max(8, Math.min(rect.right - menuRect.width, window.innerWidth - menuRect.width - 8));
        let top = rect.bottom + 6;
        if (top + menuRect.height > window.innerHeight - 8 && rect.top - menuRect.height - 6 >= 8) {
            top = rect.top - menuRect.height - 6;
        }
        popover.style.left = `${left}px`;
        popover.style.top = `${Math.max(8, top)}px`;
    };

    const closeMenu = () => {
        if (!isOpen()) return;
        if (supportsPopover) {
            popover.hidePopover();
        } else {
            popover.removeAttribute('data-fallback-open');
            trigger.setAttribute('aria-expanded', 'false');
        }
    };

    const syncOpenState = (open) => {
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            positionFallbackMenu();
            if (enterOnOpen) {
                enterOnOpen = false;
                requestAnimationFrame(() => enabledItems()[0]?.focus());
            } else if (pointerOpen) {
                pointerOpen = false;
                trigger.focus({ preventScroll: true });
            }
        } else {
            enterOnOpen = false;
            pointerOpen = false;
        }
    };

    if (!supportsPopover) {
        trigger.addEventListener('click', () => {
            const nextOpen = !isOpen();
            popover.toggleAttribute('data-fallback-open', nextOpen);
            syncOpenState(nextOpen);
        });
    }

    trigger.addEventListener('pointerdown', () => {
        pointerOpen = true;
    });

    trigger.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            pointerOpen = false;
            enterOnOpen = true;
            if (!isOpen()) {
                trigger.click();
            } else {
                enterOnOpen = false;
                enabledItems()[0]?.focus();
            }
        } else if (e.key === 'Enter' || e.key === ' ') {
            pointerOpen = false;
            enterOnOpen = true;
        }
    });

    if (supportsPopover) {
        popover.addEventListener('toggle', (e) => {
            syncOpenState(e.newState === 'open');
        });
    } else {
        document.addEventListener('pointerdown', (e) => {
            if (isOpen() && !popover.contains(e.target) && !trigger.contains(e.target)) {
                closeMenu();
            }
        });
    }

    if (!('focusGroup' in HTMLElement.prototype)) {
        menu.setAttribute('role', 'menu');
        menu.querySelectorAll('button:not([role])').forEach((item) => {
            item.setAttribute('role', 'menuitem');
        });
        menu.addEventListener('keydown', (e) => {
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(e.key)) return;
            const items = enabledItems();
            const current = items.indexOf(document.activeElement);
            if (current < 0 || items.length === 0) return;
            const next = e.key === 'Home'
                ? 0
                : e.key === 'End'
                    ? items.length - 1
                    : (current + (e.key === 'ArrowUp' ? -1 : 1) + items.length) % items.length;
            e.preventDefault();
            e.stopImmediatePropagation();
            items[next].focus({ preventScroll: true });
        }, true);
    }

    menu.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            closeMenu();
            trigger.focus();
        } else if (e.key === 'Tab') {
            closeMenu();
        }
    });

    menu.addEventListener('pointermove', (e) => {
        const item = e.target.closest('button');
        if (item && menu.contains(item) && !item.disabled && document.activeElement !== item) {
            item.focus({ preventScroll: true });
        }
    });

    document.addEventListener('focusin', (e) => {
        if (isOpen() && !popover.contains(e.target) && e.target !== trigger) {
            closeMenu();
        }
    });

    window.addEventListener('resize', positionFallbackMenu);
}

Alpine.data('plannerApp', (config = {}) => ({
    storageKey: 'yearly-planner.v2',
    legacyStorageKey: 'yearly-planner.v1',
    activeDialog: '',
    presetLoading: false,
    exporting: false,
    storageAvailable: true,
    storageConflict: false,
    holidayRequestController: null,
    holidayRequestSequence: 0,
    holidayCache: {},
    persistTimer: null,
    pendingToast: '',
    dialogFocusTarget: null,
    searchQuery: '',
    activeCategoryFilter: '',
    focusedQuarter: 'all',
    focusedMonth: 'all',
    selectedDayDate: '',
    editingField: null,
    todayPulse: false,
    toast: '',
    toastTimer: null,
    toastPaused: false,
    lastFocusedBeforeToast: null,
    themes: config.themes || [],
    holidayPresets: config.holidayPresets || [],
    presetColors: ['#5877a5', '#a7644f', '#78917d', '#8e3f4f', '#c78c3c', '#55a8b8', '#7e6bc4', '#4d6b53'],
    state: {
        language: 'en',
        year: new Date().getFullYear(),
        weekStart: 'sunday',
        title: 'The year, intentionally arranged.',
        subtitle: 'A clear view of what matters, with room for the work in between.',
        owner: '',
        description: '',
        vision: '',
        notes: '',
        milestones: '',
        monthlyNotes: defaultMonthlyNotes(),
        quarterlyNotes: defaultQuarterlyNotes(),
        theme: 'executive-minimalist',
        layout: 'matrix',
        paperSize: 'A4',
        orientation: 'landscape',
        categories: [
            ...DEFAULT_CATEGORIES,
        ],
        events: {},
        holidays: [],
        holidayPreset: 'mm',
    },
    eventDraft: {
        date: '', endDate: '', title: '', details: '', categoryId: 'work',
    },

    init() {
        this.restoreLocal();
        if (!this.themes.some((theme) => theme.slug === this.state.theme) && this.themes[0]?.slug) {
            this.state.theme = this.themes[0].slug;
        }
        if (!this.holidayPresets.some((preset) => preset.code === this.state.holidayPreset)) {
            this.state.holidayPreset = '';
            this.state.holidays = [];
        }
        this.$watch('state', () => this.schedulePersist(), { deep: true });
        this.$watch('state.theme', () => this.applyTheme());
        this.$watch('state.language', () => this.applyLanguage());
        this.$watch('state.year', () => {
            this.state.holidays = [];
            if (this.state.holidayPreset) this.loadHolidays();
        });
        this.applyTheme();
        this.applyLanguage();
        if (this.state.holidayPreset) {
            this.loadHolidays({ silent: true });
        }
        window.addEventListener('storage', this.handleStorageEvent.bind(this));

        this.$nextTick(() => {
            wireStudioMenu(document.getElementById('studio-menu-trigger'), document.getElementById('studio-menu'));
            const creditsDialog = document.getElementById('credits-dialog');
            const creditsTrigger = document.getElementById('credits-trigger');
            if (creditsDialog && creditsTrigger) {
                wireDialogEnhancements(creditsDialog, () => {
                    if (creditsTrigger.isConnected) {
                        requestAnimationFrame(() => creditsTrigger.focus());
                    }
                });
                creditsTrigger.addEventListener('click', () => {
                    if (!creditsDialog.open) creditsDialog.showModal();
                });
                document.getElementById('credits-close-top')?.addEventListener('click', () => closeTopLayerDialog(creditsDialog));
                document.getElementById('credits-close-btn')?.addEventListener('click', () => closeTopLayerDialog(creditsDialog));
            }
            ['plan-dialog', 'entries-dialog', 'style-dialog', 'backup-dialog', 'event-dialog', 'confirm-clear-dialog'].forEach((id) => {
                wireDialogEnhancements(document.getElementById(id), () => {
                    if (this.activeDialog === id) {
                        const focusTarget = this.dialogFocusTarget;
                        this.activeDialog = '';
                        this.dialogFocusTarget = null;
                        if (focusTarget?.isConnected) {
                            requestAnimationFrame(() => focusTarget.focus());
                        }
                        if (this.pendingToast) {
                            const pendingToast = this.pendingToast;
                            this.pendingToast = '';
                            this.$nextTick(() => this.showToast(pendingToast));
                        }
                    }
                });
            });
        });

        window.addEventListener('keydown', (e) => {
            if (this.activeDialog) return;
            const tag = e.target?.tagName;
            const typing = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || e.target?.isContentEditable;
            if (typing) return;

            if (e.key === '/') {
                e.preventDefault();
                document.getElementById('planner-search')?.focus();
            } else if (e.key === '1') {
                this.setLayout('matrix');
            } else if (e.key === '2') {
                this.setLayout('quarterly');
            } else if (e.key === '3') {
                this.setLayout('monthly');
            } else if (e.key.toLowerCase() === 't') {
                this.jumpToToday();
            } else if (e.key.toLowerCase() === 'n') {
                e.preventDefault();
                const now = new Date();
                this.openDay(this.dateKey(this.state.year, now.getMonth() + 1, now.getDate()));
            }
        });
    },

    get currentTheme() {
        return this.themes.find((theme) => theme.slug === this.state.theme) || this.themes[0] || {
            name: 'Executive Minimalist', css_variables: {}, description: '', preview_badge_color: '#5d6673', slug: 'executive-minimalist',
        };
    },

    get themeVariables() {
        return this.currentTheme.css_variables || {};
    },

    get isDarkTheme() {
        const hex = (this.themeVariables.canvas || '#ffffff').replace('#', '');
        if (hex.length !== 6) return false;
        const r = parseInt(hex.slice(0, 2), 16) / 255;
        const g = parseInt(hex.slice(2, 4), 16) / 255;
        const b = parseInt(hex.slice(4, 6), 16) / 255;
        const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b;
        return luminance < 0.35;
    },

    get isChristmas() {
        return this.state.theme === 'christmas';
    },

    get yearLabel() {
        return String(this.state.year);
    },

    get yearRange() {
        return Array.from({ length: 11 }, (_, index) => Number(this.state.year) - 5 + index)
            .filter((year) => year >= MIN_YEAR && year <= MAX_YEAR);
    },

    get yearStats() {
        const year = Number(this.state.year);
        const isLeap = (year % 4 === 0 && year % 100 !== 0) || (year % 400 === 0);
        const totalDays = isLeap ? 366 : 365;
        const now = new Date();
        const isCurrentYear = now.getFullYear() === year;
        let dayOfYear = 0;
        let percent = 0;
        if (isCurrentYear) {
            const start = Date.UTC(year, 0, 1);
            const today = Date.UTC(year, now.getMonth(), now.getDate());
            dayOfYear = Math.floor((today - start) / 86400000) + 1;
            percent = Math.min(100, Math.max(0, Math.round((dayOfYear / totalDays) * 100)));
        }
        return { isCurrentYear, dayOfYear, totalDays, percent, isLeap };
    },

    get months() {
        return Array.from({ length: 12 }, (_, month) => this.monthData(month));
    },

    get visibleMonths() {
        if (this.focusedMonth === 'all') return this.months;
        const idx = Number(this.focusedMonth);
        return this.months.filter((m) => m.index === idx);
    },

    get quarters() {
        const all = [0, 1, 2, 3].map((quarter) => {
            const months = this.months.slice(quarter * 3, quarter * 3 + 3);
            const entryCount = months.reduce((sum, m) => sum + this.monthEntryCount(m.index), 0);
            return {
                label: `Q${quarter + 1}`,
                months,
                entryCount,
            };
        });
        if (this.focusedQuarter === 'all') return all;
        return all.filter((q) => q.label === this.focusedQuarter);
    },

    get activeEvents() {
        return Object.values(this.state.events)
            .flat()
            .filter((event) => dateOverlapsYear(event.date, event.endDate || event.date, Number(this.state.year)))
            .sort((a, b) => a.date.localeCompare(b.date));
    },

    get filteredEvents() {
        const q = this.searchQuery.trim().toLowerCase();
        return this.activeEvents.filter((event) => {
            if (this.activeCategoryFilter && event.categoryId !== this.activeCategoryFilter) return false;
            if (!q) return true;
            const cat = this.category(event.categoryId)?.name?.toLowerCase() || '';
            return event.title.toLowerCase().includes(q)
                || (event.details || '').toLowerCase().includes(q)
                || cat.includes(q)
                || event.date.includes(q);
        });
    },

    get hasActiveFilter() {
        return Boolean(this.searchQuery.trim() || this.activeCategoryFilter);
    },

    get exportableState() {
        return {
            ...this.state,
            holiday_preset: this.state.holidayPreset,
            events: this.activeEvents,
        };
    },

    setLayout(layout) {
        this.state.layout = layout;
        if (layout === 'quarterly' && this.focusedQuarter === 'all') {
            this.focusedQuarter = 'all';
        }
        if (layout === 'monthly' && this.focusedMonth === 'all') {
            const now = new Date();
            this.focusedMonth = this.state.year === now.getFullYear() ? String(now.getMonth()) : '0';
        }
    },

    stepYear(delta) {
        const next = Math.min(MAX_YEAR, Math.max(MIN_YEAR, (Number(this.state.year) || new Date().getFullYear()) + delta));
        if (next !== Number(this.state.year)) {
            this.state.year = next;
        }
    },

    setTheme(slug) {
        const match = this.themes.find((theme) => theme.slug === slug);
        if (!match) return;
        this.state.theme = match.slug;
        this.applyTheme();
        this.schedulePersist();
    },

    applyTheme() {
        const activeTheme = this.currentTheme;
        if (activeTheme?.slug && this.state.theme !== activeTheme.slug) {
            this.state.theme = activeTheme.slug;
        }
        const variables = this.themeVariables;
        const dark = this.isDarkTheme;
        const applyTargetVars = (target) => {
            if (!target) return;
            Object.entries(variables).forEach(([key, value]) => {
                const cssKey = key === 'displayFont' ? '--display-font' : `--${key.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`;
                target.style.setProperty(cssKey, value);
            });
            target.setAttribute('data-theme', this.state.theme);
            target.style.colorScheme = dark ? 'dark' : 'light';
        };
        applyTargetVars(document.documentElement);
        applyTargetVars(this.$el);
    },

    applyLanguage() {
        const lang = this.state.language === 'my' ? 'my' : 'en';
        document.documentElement.lang = lang;
        document.title = lang === 'my'
            ? `${this.t('brandTitle')} — ${this.t('browserLocal')}`
            : 'Yearly Planner — private by design';
    },

    setLanguage(lang) {
        this.state.language = lang === 'my' ? 'my' : 'en';
    },

    t(key, vars = {}) {
        const lang = this.state.language === 'my' ? 'my' : 'en';
        let str = TRANSLATIONS[lang]?.[key] ?? TRANSLATIONS.en[key] ?? key;
        if (typeof str !== 'string') return str;
        Object.entries(vars).forEach(([k, v]) => {
            str = str.replaceAll(`{${k}}`, String(v));
        });
        return str;
    },

    displayTitle() {
        if (this.state.language === 'my' && this.state.title === TRANSLATIONS.en.defaultTitle) {
            return TRANSLATIONS.my.defaultTitle;
        }
        return this.state.title || this.t('untitledYear');
    },

    displaySubtitle() {
        const raw = this.state.subtitle || this.state.description;
        if (this.state.language === 'my' && raw === TRANSLATIONS.en.defaultSubtitle) {
            return TRANSLATIONS.my.defaultSubtitle;
        }
        return raw || this.t('defaultSubtitle');
    },

    themeName(theme) {
        if (!theme) return '';
        if (this.state.language === 'my' && THEME_MY_TRANSLATIONS[theme.slug]) {
            return THEME_MY_TRANSLATIONS[theme.slug].name;
        }
        return theme.name;
    },

    themeDescription(theme) {
        if (!theme) return '';
        if (this.state.language === 'my' && THEME_MY_TRANSLATIONS[theme.slug]) {
            return THEME_MY_TRANSLATIONS[theme.slug].description;
        }
        return theme.description;
    },

    presetLabel(preset) {
        if (!preset) return '';
        if (this.state.language === 'my' && PRESET_MY_TRANSLATIONS[preset.code]) {
            const tr = PRESET_MY_TRANSLATIONS[preset.code];
            return `${tr.name} · ${tr.region}`;
        }
        return `${preset.name} · ${preset.region}`;
    },

    categoryName(cat) {
        if (!cat) return '';
        if (this.state.language === 'my' && CATEGORY_MY_DEFAULTS[cat.name]) {
            return CATEGORY_MY_DEFAULTS[cat.name];
        }
        return cat.name;
    },

    holidayTitle(title) {
        if (this.state.language === 'my' && HOLIDAY_MY_TITLES[title]) {
            return HOLIDAY_MY_TITLES[title];
        }
        return title;
    },

    monthNote(monthIndex) {
        const key = String(Number(monthIndex) + 1).padStart(2, '0');
        if (!this.state.monthlyNotes || typeof this.state.monthlyNotes !== 'object') {
            this.state.monthlyNotes = defaultMonthlyNotes();
        }
        if (!this.state.monthlyNotes[key]) {
            this.state.monthlyNotes[key] = { focus: '', goals: '', notes: '' };
        }
        return this.state.monthlyNotes[key];
    },

    quarterNote(label) {
        if (!this.state.quarterlyNotes || typeof this.state.quarterlyNotes !== 'object') {
            this.state.quarterlyNotes = defaultQuarterlyNotes();
        }
        if (!this.state.quarterlyNotes[label]) {
            this.state.quarterlyNotes[label] = { focus: '', notes: '' };
        }
        return this.state.quarterlyNotes[label];
    },

    monthHeaderFocus(monthIndex) {
        const note = this.monthNote(monthIndex);
        return note.focus || this.state.vision || this.state.description || this.t('monthFocusPlaceholder');
    },

    restoreLocal() {
        try {
            const current = localStorage.getItem(this.storageKey);
            const legacy = current ? null : localStorage.getItem(this.legacyStorageKey);
            const saved = JSON.parse(current || legacy || 'null');
            if (!saved || typeof saved !== 'object') return;
            this.state = migrateStoredState(saved, this.state);
            if (legacy && !current) this.schedulePersist();
        } catch {
            this.storageAvailable = false;
        }
    },

    schedulePersist() {
        clearTimeout(this.persistTimer);
        this.persistTimer = setTimeout(() => this.persistLocal(), 350);
    },

    persistLocal() {
        try {
            localStorage.setItem(this.storageKey, JSON.stringify(storageEnvelope(this.state)));
            this.storageAvailable = true;
        } catch {
            if (this.storageAvailable) this.showToast(this.t('toastStorageUnavailable'));
            this.storageAvailable = false;
        }
    },

    handleStorageEvent(event) {
        if (event.key !== this.storageKey || !event.newValue) return;
        this.storageConflict = true;
    },

    refreshFromOtherTab() {
        this.storageConflict = false;
        this.restoreLocal();
        this.applyTheme();
        this.applyLanguage();
        if (this.state.holidayPreset) this.loadHolidays();
    },

    showToast(message) {
        if (this.activeDialog) {
            this.pendingToast = message;
            return;
        }
        this.toast = message;
        this.lastFocusedBeforeToast = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        this.$nextTick(() => {
            const el = document.getElementById('planner-toast');
            if (el) {
                if (typeof el.showPopover === 'function') {
                    try {
                        if (!el.matches(':popover-open')) el.showPopover();
                    } catch {
                        el.setAttribute('data-fallback-open', '');
                    }
                } else {
                    el.setAttribute('data-fallback-open', '');
                }
            }
            if (typeof document.ariaNotify === 'function') {
                document.ariaNotify(message);
            }
        });

        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => {
            if (!this.toastPaused) this.hideToast(false);
        }, 3600);
    },

    hideToast(restoreFocus = true) {
        clearTimeout(this.toastTimer);
        const el = document.getElementById('planner-toast');
        const wasFocusedInside = el && el.contains(document.activeElement);
        if (el) {
            el.removeAttribute('data-fallback-open');
            if (typeof el.hidePopover === 'function') {
                try {
                    if (el.matches(':popover-open')) el.hidePopover();
                } catch { /* no-op */ }
            }
        }
        this.toast = '';
        if (this.pendingToast && !this.activeDialog) {
            const pendingToast = this.pendingToast;
            this.pendingToast = '';
            this.$nextTick(() => this.showToast(pendingToast));
        }
        if (restoreFocus && wasFocusedInside && this.lastFocusedBeforeToast?.isConnected) {
            this.lastFocusedBeforeToast.focus();
        }
    },

    async openDialog(id, focusSelector = null, returnFocusTarget = null) {
        if (this.activeDialog && this.activeDialog !== id) {
            await this.closeDialog(this.activeDialog);
        }
        const dialog = document.getElementById(id);
        if (!dialog) return;
        this.dialogFocusTarget = returnFocusTarget instanceof HTMLElement
            ? returnFocusTarget
            : (document.activeElement instanceof HTMLElement ? document.activeElement : null);
        this.activeDialog = id;
        if (!dialog.open) dialog.showModal();
        if (focusSelector) {
            this.$nextTick(() => {
                dialog.querySelector(focusSelector)?.focus();
            });
        }
    },

    openMenuDialog(id, focusSelector = null) {
        const popover = document.getElementById('studio-menu');
        const trigger = document.getElementById('studio-menu-trigger');
        if (popover) {
            if (typeof popover.hidePopover === 'function' && popover.matches(':popover-open')) {
                popover.hidePopover();
            } else if (popover.hasAttribute('data-fallback-open')) {
                popover.removeAttribute('data-fallback-open');
                trigger?.setAttribute('aria-expanded', 'false');
            }
        }
        return this.openDialog(id, focusSelector, trigger);
    },

    async closeDialog(id) {
        const dialog = document.getElementById(id);
        if (dialog?.open) {
            await closeTopLayerDialog(dialog);
            return;
        }
        if (this.activeDialog === id) {
            const focusTarget = this.dialogFocusTarget;
            this.activeDialog = '';
            this.dialogFocusTarget = null;
            if (focusTarget?.isConnected) {
                requestAnimationFrame(() => focusTarget.focus());
            }
        }
    },

    openPlanField(fieldId) {
        this.openDialog('plan-dialog', `#${fieldId}`);
    },

    requestClearAll() {
        this.openDialog('confirm-clear-dialog', '.button-soft');
    },

    confirmClearAll() {
        this.closeDialog('confirm-clear-dialog');
        this.holidayRequestController?.abort();
        this.holidayRequestController = null;
        try { localStorage.removeItem(this.storageKey); } catch { /* no-op */ }
        window.location.reload();
    },

    cancelClearAll() {
        this.closeDialog('confirm-clear-dialog');
    },

    loadSampleData() {
        const y = this.state.year;
        const sampleEvents = [
            { id: this.uid(), date: `${y}-01-12`, endDate: `${y}-01-16`, title: 'Q1 Strategy Sprint', details: 'Align yearly priorities, budget, and quarterly roadmap.', categoryId: this.state.categories[0]?.id || 'work' },
            { id: this.uid(), date: `${y}-03-20`, endDate: `${y}-03-22`, title: 'Spring Retreat', details: 'Unplug, reflect on Q1, and reset personal habits.', categoryId: this.state.categories[1]?.id || 'personal' },
            { id: this.uid(), date: `${y}-05-14`, endDate: `${y}-05-14`, title: 'Mid-Year Milestone', details: 'Ship primary H1 deliverable and review metrics.', categoryId: this.state.categories[2]?.id || 'milestone' },
            { id: this.uid(), date: `${y}-07-06`, endDate: `${y}-07-10`, title: 'Summer Sabbatical Week', details: 'Travel and creative recharge.', categoryId: this.state.categories[1]?.id || 'personal' },
            { id: this.uid(), date: `${y}-09-15`, endDate: `${y}-09-15`, title: 'Autumn Launch', details: 'Public release and retrospective.', categoryId: this.state.categories[2]?.id || 'milestone' },
            { id: this.uid(), date: `${y}-12-07`, endDate: `${y}-12-11`, title: 'Year-End Review', details: 'Archive highlights and outline next year.', categoryId: this.state.categories[0]?.id || 'work' },
        ];
        this.state.events = this.groupEvents([...this.activeEvents, ...sampleEvents]);
        if (!this.state.vision) {
            this.state.vision = 'Do fewer things, with steadier craft and clear margins.';
        }
        if (!this.state.milestones) {
            this.state.milestones = 'Q1 Roadmap · May Milestone · Sept Launch · Dec Retrospective';
        }
        this.showToast('Sample milestones added locally.');
    },

    downloadBackup() {
        const blob = new Blob([JSON.stringify(this.exportableState, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = `yearly-planner-${this.state.year}.json`;
        anchor.click();
        URL.revokeObjectURL(url);
        this.showToast(this.t('toastBackupDownloaded'));
    },

    downloadCalendar() {
        const ics = buildCalendarIcs({
            year: this.state.year,
            title: this.displayTitle(),
            events: this.activeEvents,
            holidays: this.state.holidays.map((h) => ({ ...h, title: this.holidayTitle(h.title) })),
        });
        const blob = new Blob([ics], { type: 'text/calendar;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = `yearly-planner-${this.state.year}.ics`;
        anchor.click();
        URL.revokeObjectURL(url);
        this.showToast(this.t('toastCalendarDownloaded'));
    },

    restoreBackup(event) {
        const file = event.target.files?.[0];
        event.target.value = '';
        if (!file) return;
        if (file.size > MAX_BACKUP_BYTES) {
            this.showToast(this.t('toastBackupTooLarge'));
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            try {
                const incoming = JSON.parse(reader.result);
                this.state = normalizeBackup(incoming, this.state);
                this.applyTheme();
                this.applyLanguage();
                if (this.state.holidayPreset) this.loadHolidays();
                this.showToast(this.t('toastBackupRestored'));
            } catch (error) {
                this.showToast(error.message || this.t('toastBackupError'));
            }
        };
        reader.onerror = () => this.showToast(this.t('toastBackupReadError'));
        reader.readAsText(file);
    },

    groupEvents(events) {
        return groupEvents(events);
    },

    uid() { return createId(); },

    monthData(month) {
        const first = new Date(Date.UTC(this.state.year, month, 1));
        const monthDayCount = daysInMonth(this.state.year, month + 1);
        const weekDay = (first.getUTCDay() + (this.state.weekStart === 'monday' ? 6 : 0)) % 7;
        const cells = Array.from({ length: weekDay }, () => null);
        for (let day = 1; day <= monthDayCount; day += 1) {
            const date = this.dateKey(this.state.year, month + 1, day);
            const jsDay = new Date(Date.UTC(this.state.year, month, day)).getUTCDay();
            cells.push({
                day,
                date,
                isWeekend: jsDay === 0 || jsDay === 6,
            });
        }
        while (cells.length % 7) cells.push(null);
        const lang = this.state.language === 'my' ? 'my' : 'en';
        return {
            index: month,
            name: TRANSLATIONS[lang].months[month],
            shortName: TRANSLATIONS[lang].monthsShort[month],
            days: cells,
            weekNumbers: this.weekNumbers(cells),
        };
    },

    weekNumbers(cells) {
        return cells.map((cell, index) => {
            if (!cell || index % 7 !== 0) return null;
            const date = new Date(`${cell.date}T12:00:00`);
            if (this.state.weekStart === 'sunday') return this.sundayWeek(date);
            const thursday = new Date(date);
            thursday.setDate(date.getDate() + 3 - ((date.getDay() + 6) % 7));
            const firstThursday = new Date(thursday.getFullYear(), 0, 4);
            return 1 + Math.round(((thursday - firstThursday) / 86400000 - 3 + ((firstThursday.getDay() + 6) % 7)) / 7);
        });
    },

    sundayWeek(date) {
        const start = new Date(date.getFullYear(), 0, 1);
        return Math.ceil((((date - start) / 86400000) + start.getDay() + 1) / 7);
    },

    dateKey(year, month, day) { return dateKey(year, month, day); },

    formatReadableDate(dateStr) {
        if (!dateStr) return '';
        const date = new Date(`${dateStr}T12:00:00`);
        if (Number.isNaN(date.getTime())) return dateStr;
        if (this.state.language === 'my') {
            const monthName = TRANSLATIONS.my.months[date.getMonth()];
            const weekdayIdx = (date.getDay() + 6) % 7;
            const weekdayName = TRANSLATIONS.my.weekdaysMonday[weekdayIdx];
            return `${date.getFullYear()} ${monthName} ${date.getDate()} (${weekdayName})`;
        }
        return date.toLocaleDateString('en-US', { weekday: 'short', month: 'long', day: 'numeric', year: 'numeric' });
    },

    weekdays() {
        const lang = this.state.language === 'my' ? 'my' : 'en';
        return this.state.weekStart === 'monday' ? TRANSLATIONS[lang].weekdaysMonday : TRANSLATIONS[lang].weekdaysSunday;
    },

    isWeekendCol(colIndex) {
        if (this.state.weekStart === 'monday') return colIndex === 5 || colIndex === 6;
        return colIndex === 0 || colIndex === 6;
    },

    isToday(date) {
        const now = new Date();
        return date === this.dateKey(now.getFullYear(), now.getMonth() + 1, now.getDate());
    },

    isCurrentMonth(monthIndex) {
        const now = new Date();
        return now.getFullYear() === Number(this.state.year) && now.getMonth() === monthIndex;
    },

    isChristmasDay(date) {
        return Boolean(date && date.endsWith('-12-25'));
    },

    isChristmasEve(date) {
        return Boolean(date && date.endsWith('-12-24'));
    },

    isNewYearsEve(date) {
        return Boolean(date && date.endsWith('-12-31'));
    },

    get christmasCountdownText() {
        const now = new Date();
        const year = Number(this.state.year);
        if (year !== now.getFullYear()) {
            return this.t('christmasBadgeDefault');
        }
        const todayUtc = Date.UTC(year, now.getMonth(), now.getDate());
        const xmasUtc = Date.UTC(year, 11, 25);
        const diffDays = Math.round((xmasUtc - todayUtc) / 86400000);
        if (diffDays === 0) return this.t('christmasDayToday');
        if (diffDays === 1) return this.t('christmasCountdownOne');
        if (diffDays > 1) return this.t('christmasCountdownDays', { days: diffDays });
        return this.t('christmasBadgeDefault');
    },

    jumpToChristmas() {
        if (this.state.layout === 'quarterly') {
            this.focusedQuarter = 'Q4';
        } else if (this.state.layout === 'monthly') {
            this.focusedMonth = '11';
        }
        this.$nextTick(() => {
            const el = document.getElementById('month-card-11') || document.getElementById('detail-month-11');
            el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    },

    monthSeason(monthIndex) {
        if (monthIndex === 11 || monthIndex <= 1) return 'winter';
        if (monthIndex <= 4) return 'spring';
        if (monthIndex <= 7) return 'summer';
        return 'autumn';
    },

    jumpToToday() {
        const now = new Date();
        this.state.year = now.getFullYear();
        const m = now.getMonth();
        if (this.state.layout === 'quarterly') {
            this.focusedQuarter = `Q${Math.floor(m / 3) + 1}`;
        } else if (this.state.layout === 'monthly') {
            this.focusedMonth = String(m);
        }
        this.todayPulse = true;
        setTimeout(() => { this.todayPulse = false; }, 1600);
        this.$nextTick(() => {
            const el = document.getElementById(`month-card-${m}`) || document.getElementById(`detail-month-${m}`);
            el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    },

    dayAllEvents(date) {
        return this.activeEvents.filter((event) => event.date <= date && (event.endDate || event.date) >= date);
    },

    dayEvents(date) {
        return this.dayAllEvents(date).slice(0, 3);
    },

    dayHolidays(date) {
        return this.state.holidays.filter((holiday) => holiday.date === date);
    },

    monthEntryCount(monthIndex) {
        const { start: monthStart, end: monthEnd } = monthBounds(this.state.year, monthIndex);
        const events = this.activeEvents.filter((event) => {
            const end = event.endDate || event.date;
            return event.date <= monthEnd && end >= monthStart;
        });
        const holidays = this.state.holidays.filter((h) => h.date >= monthStart && h.date <= monthEnd);
        return events.length + holidays.length;
    },

    monthAllEntries(monthIndex) {
        const { start: monthStart, end: monthEnd } = monthBounds(this.state.year, monthIndex);
        const events = this.activeEvents
            .filter((event) => (event.endDate || event.date) >= monthStart && event.date <= monthEnd)
            .map((event) => ({ kind: 'event', ...event }));
        const holidays = this.state.holidays
            .filter((h) => h.date >= monthStart && h.date <= monthEnd)
            .map((h) => ({ kind: 'holiday', id: `h-${h.date}-${h.title}`, ...h }));
        return [...events, ...holidays].sort((a, b) => a.date.localeCompare(b.date));
    },

    eventMatchesFilter(event) {
        if (!this.hasActiveFilter) return true;
        if (this.activeCategoryFilter && event.categoryId !== this.activeCategoryFilter) return false;
        const q = this.searchQuery.trim().toLowerCase();
        if (!q) return true;
        const cat = this.category(event.categoryId)?.name?.toLowerCase() || '';
        return event.title.toLowerCase().includes(q)
            || (event.details || '').toLowerCase().includes(q)
            || cat.includes(q);
    },

    holidayMatchesFilter(holiday) {
        if (!this.hasActiveFilter) return true;
        if (this.activeCategoryFilter) return false;
        const q = this.searchQuery.trim().toLowerCase();
        if (!q) return true;
        return holiday.title.toLowerCase().includes(q);
    },

    toggleCategoryFilter(categoryId) {
        this.activeCategoryFilter = this.activeCategoryFilter === categoryId ? '' : categoryId;
    },

    category(id) {
        return this.state.categories.find((category) => category.id === id)
            || this.state.categories[0]
            || { name: 'Event', color: this.themeVariables.accent || '#5d6673' };
    },

    cellStyle(item) { return item ? '' : 'visibility:hidden'; },

    spanKind(event, date) {
        const end = event.endDate || event.date;
        if (event.date === end) return 'single';
        if (event.date === date) return 'start';
        if (end === date) return 'end';
        return 'middle';
    },

    openDay(date) {
        this.selectedDayDate = date;
        this.resetDraft(date);
        this.showEventDialog();
    },

    resetDraft(date = this.selectedDayDate) {
        this.eventDraft = {
            date,
            endDate: date,
            title: '',
            details: '',
            categoryId: this.activeCategoryFilter || this.state.categories[0]?.id || 'work',
        };
    },

    editEvent(event) {
        this.selectedDayDate = event.date;
        this.eventDraft = { ...event };
        this.showEventDialog();
    },

    showEventDialog() {
        this.openDialog('event-dialog', '#event-title');
    },

    closeEventDialog() {
        return this.closeDialog('event-dialog');
    },

    setDurationDays(days) {
        if (!this.eventDraft.date) return;
        const base = new Date(`${this.eventDraft.date}T12:00:00`);
        if (Number.isNaN(base.getTime())) return;
        base.setDate(base.getDate() + (days - 1));
        this.eventDraft.endDate = this.dateKey(base.getFullYear(), base.getMonth() + 1, base.getDate());
    },

    async saveEvent() {
        const title = this.eventDraft.title.trim();
        if (!title || !this.eventDraft.date) {
            document.getElementById('event-title')?.focus();
            return;
        }
        const isUpdate = Boolean(this.eventDraft.id);
        const endDate = this.eventDraft.endDate && this.eventDraft.endDate >= this.eventDraft.date
            ? this.eventDraft.endDate
            : this.eventDraft.date;
        const event = {
            ...this.eventDraft,
            id: this.eventDraft.id || this.uid(),
            title: title.slice(0, 160),
            details: (this.eventDraft.details || '').trim().slice(0, 800),
            endDate,
        };
        const without = this.activeEvents.filter((item) => item.id !== event.id);
        this.state.events = this.groupEvents([...without, event]);
        await this.closeEventDialog();
        this.showToast(isUpdate ? this.t('toastEntryUpdated') : this.t('toastEntryAdded'));
    },

    deleteEvent(event) {
        this.state.events = this.groupEvents(this.activeEvents.filter((item) => item.id !== event.id));
        if (this.eventDraft.id === event.id) {
            this.resetDraft(this.selectedDayDate || event.date);
        }
        this.showToast(this.t('toastEntryRemoved'));
    },

    addCategory() {
        if (this.state.categories.length >= 20) return this.showToast(this.t('toastCategoryMax'));
        const nextColor = this.presetColors[this.state.categories.length % this.presetColors.length];
        this.state.categories.push({ id: this.uid(), name: this.state.language === 'my' ? 'အမျိုးအစားအသစ်' : 'New category', color: nextColor });
    },

    deleteCategory(category) {
        if (this.state.categories.length <= 1) return this.showToast(this.t('toastCategoryMin'));
        if (this.activeCategoryFilter === category.id) this.activeCategoryFilter = '';
        this.state.categories = this.state.categories.filter((item) => item.id !== category.id);
        this.state.events = this.groupEvents(this.activeEvents.map((event) => (
            event.categoryId === category.id ? { ...event, categoryId: this.state.categories[0].id } : event
        )));
    },

    startInlineEdit(field) {
        this.editingField = field;
        this.$nextTick(() => {
            document.getElementById(`inline-${field}`)?.focus();
        });
    },

    stopInlineEdit() {
        this.editingField = null;
    },

    async loadHolidays(options = {}) {
        const silent = Boolean(options?.silent);
        const presetCode = this.state.holidayPreset;
        const year = Number(this.state.year);
        this.holidayRequestController?.abort();
        this.holidayRequestController = null;
        this.holidayRequestSequence += 1;
        const requestSequence = this.holidayRequestSequence;

        if (!presetCode) {
            this.state.holidays = [];
            this.presetLoading = false;
            return;
        }

        const cached = this.holidayCache?.[`${presetCode}:${year}`];
        if (cached) {
            this.state.holidays = normalizeHolidays(cached.items, year);
            this.presetLoading = false;
            return;
        }

        this.presetLoading = true;
        const controller = new AbortController();
        this.holidayRequestController = controller;
        try {
            const response = await fetch(`/api/presets/holidays/${encodeURIComponent(presetCode)}/${year}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(this.t('toastPresetUnavailable'));
            const preset = await response.json();
            if (requestSequence !== this.holidayRequestSequence || presetCode !== this.state.holidayPreset || year !== Number(this.state.year)) return;
            this.holidayCache[`${presetCode}:${year}`] = preset;
            this.state.holidays = normalizeHolidays(preset.items, year);
            if (!silent) {
                const displayPresetName = this.state.language === 'my' && PRESET_MY_TRANSLATIONS[preset.code]
                    ? PRESET_MY_TRANSLATIONS[preset.code].name
                    : preset.name;
                this.showToast(this.t('toastHolidayAdded', { name: displayPresetName }));
            }
        } catch (error) {
            if (error.name !== 'AbortError' && requestSequence === this.holidayRequestSequence) {
                this.state.holidays = [];
                if (!silent) {
                    this.showToast(error.message || this.t('toastHolidaysFailed'));
                }
            }
        } finally {
            if (requestSequence === this.holidayRequestSequence) {
                this.presetLoading = false;
                this.holidayRequestController = null;
            }
        }
    },

    async exportPdf() {
        if (this.exporting) return;
        this.exporting = true;
        const payload = this.exportableState;
        const formData = new FormData();
        const normalized = {
            ...payload,
            language: payload.language === 'my' ? 'my' : 'en',
            paper_size: payload.paperSize,
            week_start: payload.weekStart,
            holiday_preset: payload.holiday_preset || payload.holidayPreset || '',
            monthly_notes: payload.monthlyNotes,
            quarterly_notes: payload.quarterlyNotes,
            events: payload.events,
            layout: payload.layout,
        };
        delete normalized.paperSize;
        delete normalized.weekStart;
        delete normalized.holidayPreset;
        delete normalized.monthlyNotes;
        delete normalized.quarterlyNotes;
        Object.entries(normalized).forEach(([key, value]) => formData.append(key, typeof value === 'object' ? JSON.stringify(value) : value));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        try {
            const response = await fetch('/export/pdf', { method: 'POST', headers: { Accept: 'application/pdf', ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}) }, body: formData });
            if (!response.ok) throw new Error(this.t('toastPdfFailed'));
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = `yearly-planner-${this.state.year}.pdf`;
            anchor.click();
            URL.revokeObjectURL(url);
            this.showToast(this.t('toastPdfGenerated'));
        } catch (error) {
            this.showToast(error.message);
        } finally {
            this.exporting = false;
        }
    },
}));

Alpine.start();
