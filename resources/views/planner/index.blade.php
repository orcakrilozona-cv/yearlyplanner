@extends('layouts.app')

@section('title', 'Yearly Planner — private by design')

@section('content')
<div
    x-data="plannerApp({ themes: @js($themes), holidayPresets: @js($holidayPresets) })"
    :data-theme="state.theme"
    :class="{ 'is-dark-theme': isDarkTheme }"
    :style="{
        '--canvas': themeVariables.canvas,
        '--paper': themeVariables.paper,
        '--ink': themeVariables.ink,
        '--muted': themeVariables.muted,
        '--accent': themeVariables.accent,
        '--accent-soft': themeVariables.accentSoft,
        '--grid': themeVariables.grid,
        '--header': themeVariables.header,
        '--display-font': themeVariables.displayFont
    }"
    class="planner-shell"
>
    <!-- Ambient Desk Winter Snowfall (Christmas theme only) -->
    <div class="christmas-ambient-snow" x-show="isChristmas" aria-hidden="true">
        <span class="ambient-flake">❄</span>
        <span class="ambient-flake">❅</span>
        <span class="ambient-flake">✦</span>
        <span class="ambient-flake">❆</span>
        <span class="ambient-flake">❄</span>
        <span class="ambient-flake">❅</span>
        <span class="ambient-flake">✦</span>
        <span class="ambient-flake">❄</span>
        <span class="ambient-flake">❆</span>
        <span class="ambient-flake">❅</span>
        <span class="ambient-flake">✦</span>
        <span class="ambient-flake">❄</span>
    </div>

    <header class="topbar">
        <div class="topbar-left">
            <a href="{{ route('planner.index') }}" class="brand-mark" :aria-label="t('brandTitle')" :title="t('browserLocal')">
                <span class="brand-mark-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="3"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                        <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong x-text="t('brandTitle')">Yearly Planner</strong>
                </span>
                <span class="privacy-dot" :title="t('browserLocal')" aria-hidden="true"></span>
            </a>

            <div class="year-stepper" role="group" :aria-label="t('plannerYear')">
                <button type="button" class="year-step-btn" @click="stepYear(-1)" :disabled="Number(state.year) <= 1900" :aria-label="t('previousYear')" :title="t('previousYear')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
                <button type="button" class="year-step-value" @click="openMenuDialog('plan-dialog', '#year')" :title="t('yearOverview')" x-text="state.year"></button>
                <button type="button" class="year-step-btn" @click="stepYear(1)" :disabled="Number(state.year) >= 2200" :aria-label="t('nextYear')" :title="t('nextYear')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>

        <div class="topbar-center">
            <div class="layout-pills" role="group" :aria-label="t('canvasPdfLayout')">
                <button type="button" :class="{ active: state.layout === 'matrix' }" :aria-pressed="state.layout === 'matrix'" @click="setLayout('matrix')" title="12-month matrix (1)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    <span x-text="t('layoutMatrix')">Matrix</span>
                </button>
                <button type="button" :class="{ active: state.layout === 'quarterly' }" :aria-pressed="state.layout === 'quarterly'" @click="setLayout('quarterly')" title="Quarterly view (2)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="1.5"/><rect x="3" y="13" width="18" height="7" rx="1.5"/></svg>
                    <span x-text="t('layoutQuarterly')">Quarterly</span>
                </button>
                <button type="button" :class="{ active: state.layout === 'monthly' }" :aria-pressed="state.layout === 'monthly'" @click="setLayout('monthly')" title="Monthly detail (3)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
                    <span x-text="t('layoutMonthly')">Monthly</span>
                </button>
            </div>
        </div>

        <div class="topbar-actions">
            <div class="search-box">
                <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    id="planner-search"
                    type="search"
                    class="search-input"
                    x-model="searchQuery"
                    :placeholder="t('searchPlaceholder')"
                    :aria-label="t('searchPlaceholder')"
                >
                <kbd class="search-kbd" x-show="!searchQuery">/</kbd>
                <button type="button" class="search-clear" x-show="searchQuery" @click="searchQuery = ''" aria-label="Clear search">×</button>
            </div>

            <div class="lang-switch" role="group" aria-label="Language switcher">
                <button type="button" :class="{ active: state.language === 'en' }" :aria-pressed="state.language === 'en'" @click="setLanguage('en')">EN</button>
                <button type="button" :class="{ active: state.language === 'my' }" :aria-pressed="state.language === 'my'" @click="setLanguage('my')">မြန်မာ</button>
            </div>

            <button type="button" class="button button-ghost today-btn" @click="jumpToToday" title="Jump to today (T)" :aria-label="t('today')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                <span class="btn-label-sm" x-text="t('today')">Today</span>
            </button>

            <input id="restore-file" type="file" accept="application/json,.json" hidden @change="restoreBackup">
            <button type="button" class="button button-primary export-btn" @click="exportPdf" :disabled="exporting" :aria-busy="exporting">
                <svg x-show="!exporting" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                <span class="spinner" x-show="exporting" aria-hidden="true"></span>
                <span class="export-label-full" x-text="exporting ? t('exporting') : t('exportPdf')"></span>
                <span class="export-label-short" x-text="exporting ? '…' : t('pdfShort')"></span>
            </button>

            <div class="studio-menu-wrap">
                <button
                    id="studio-menu-trigger"
                    type="button"
                    class="button button-ghost cog-menu-btn"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    :aria-label="t('menuLabel')"
                    :title="t('menuLabel')"
                    popovertarget="studio-menu"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                    </svg>
                </button>
                <div id="studio-menu" popover="auto" class="studio-menu-popover">
                    <div class="studio-menu-caption" x-text="t('menuHeading')">Workspace</div>
                    <div focusgroup="menu nomemory" aria-labelledby="studio-menu-trigger" class="studio-menu-list">
                        <button type="button" class="studio-menu-item" @click="openMenuDialog('plan-dialog', '#year')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            <span x-text="t('menuPlan')">Plan</span>
                        </button>
                        <button type="button" class="studio-menu-item" @click="openMenuDialog('entries-dialog', '#holiday-preset')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            <span x-text="t('menuEntries')">Entries</span>
                            <span class="nav-count menu-item-count" x-show="activeEvents.length" x-text="activeEvents.length"></span>
                        </button>
                        <button type="button" class="studio-menu-item" @click="openMenuDialog('style-dialog')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                            <span x-text="t('menuStyle')">Style</span>
                        </button>
                        <hr class="studio-menu-sep">
                        <button type="button" class="studio-menu-item" @click="openMenuDialog('backup-dialog')">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span x-text="t('menuBackup')">Backup</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <span x-show="storageConflict" class="storage-conflict" role="alert">
            <span x-text="t('storageConflict')">This planner changed in another tab.</span>
            <button type="button" class="mini-action" @click="refreshFromOtherTab" x-text="t('reloadVersion')">Reload that version</button>
        </span>
    </header>

    <!-- Tablet / Mobile Toolbar Strip -->
    <div class="mobile-toolbar-strip">
        <div class="mobile-controls-row">
            <div class="layout-pills mobile-layout-pills" role="group" :aria-label="t('canvasPdfLayout')">
                <button type="button" :class="{ active: state.layout === 'matrix' }" :aria-pressed="state.layout === 'matrix'" @click="setLayout('matrix')" x-text="t('layoutMatrix')">Matrix</button>
                <button type="button" :class="{ active: state.layout === 'quarterly' }" :aria-pressed="state.layout === 'quarterly'" @click="setLayout('quarterly')" x-text="t('layoutQuarterly')">Quarterly</button>
                <button type="button" :class="{ active: state.layout === 'monthly' }" :aria-pressed="state.layout === 'monthly'" @click="setLayout('monthly')" x-text="t('layoutMonthly')">Monthly</button>
            </div>
            <div class="search-box mobile-search-box">
                <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    type="search"
                    class="search-input"
                    x-model="searchQuery"
                    :placeholder="t('searchPlaceholder')"
                    :aria-label="t('searchPlaceholder')"
                >
                <button type="button" class="search-clear" x-show="searchQuery" @click="searchQuery = ''" aria-label="Clear search">×</button>
            </div>
        </div>
    </div>

    <main class="workspace" :aria-busy="presetLoading" :data-lang="state.language">
        <section class="preview-area">
            <header class="studio-hero">
                <div class="hero-backdrop-decor" aria-hidden="true">
                    <span class="hero-year-watermark" x-text="state.year"></span>

                    <!-- Executive Minimalist: Drafting Compass & Coordinate Blueprint -->
                    <svg x-show="state.theme === 'executive-minimalist'" class="hero-theme-art" width="220" height="140" viewBox="0 0 220 140" fill="none">
                        <circle cx="145" cy="70" r="56" stroke="currentColor" stroke-width="1" stroke-dasharray="3 4"/>
                        <circle cx="145" cy="70" r="38" stroke="currentColor" stroke-width="0.9"/>
                        <circle cx="145" cy="70" r="18" stroke="currentColor" stroke-width="0.7" stroke-dasharray="2 2"/>
                        <path d="M145 4v20M145 116v20M79 70h20M191 70h20" stroke="currentColor" stroke-width="1.1"/>
                        <path d="M38 112L108 42M66 26l118 88" stroke="currentColor" stroke-width="0.65" opacity=".45"/>
                        <circle cx="145" cy="70" r="2.5" fill="currentColor"/>
                    </svg>

                    <!-- Modern Nordic: Scandinavian Botanical Sprig & Hills -->
                    <svg x-show="state.theme === 'modern-nordic'" class="hero-theme-art" width="230" height="140" viewBox="0 0 230 140" fill="none">
                        <path d="M214 18C172 30 132 58 98 102" stroke="#78917d" stroke-width="2" stroke-linecap="round"/>
                        <path d="M188 26c-14 2-22 14-19 25 12-2 22-12 19-25Z" fill="#78917d" opacity=".62"/>
                        <path d="M160 44c-14 2-22 14-19 25 12-2 22-12 19-25Z" fill="#78917d" opacity=".48"/>
                        <path d="M174 36c2-14 14-21 25-18-2 12-12 21-25 18Z" fill="#78917d" opacity=".55"/>
                        <path d="M132 68c-14 2-22 14-19 25 12-2 22-12 19-25Z" fill="#78917d" opacity=".42"/>
                        <path d="M146 58c2-14 14-21 25-18-2 12-12 21-25 18Z" fill="#78917d" opacity=".46"/>
                        <circle cx="150" cy="54" r="4.5" fill="#a7644f" opacity=".82"/>
                        <circle cx="122" cy="78" r="3.6" fill="#a7644f" opacity=".72"/>
                        <circle cx="102" cy="96" r="2.8" fill="#a7644f" opacity=".62"/>
                        <path d="M16 122c38-18 82-18 124 0s76 16 84 6" stroke="#78917d" stroke-width="1" stroke-dasharray="4 4" opacity=".45"/>
                    </svg>

                    <!-- Cybernetic Dark HUD: Telemetry Radar & Orbital Circuitry -->
                    <svg x-show="state.theme === 'cybernetic-dark-hud'" class="hero-theme-art" width="230" height="140" viewBox="0 0 230 140" fill="none">
                        <circle cx="152" cy="70" r="52" stroke="#55d6d2" stroke-width="1" stroke-dasharray="12 5 3 5" opacity=".72"/>
                        <circle cx="152" cy="70" r="35" stroke="#55d6d2" stroke-width="1.2" opacity=".48"/>
                        <polygon points="152,28 188,49 188,91 152,112 116,91 116,49" stroke="#55d6d2" stroke-width="0.8" opacity=".36"/>
                        <path d="M44 32h42l14 14M20 70h68M58 108h36l14-14M204 70h18" stroke="#55d6d2" stroke-width="1.1" opacity=".65"/>
                        <circle cx="44" cy="32" r="2.8" fill="#55d6d2" opacity=".9"/>
                        <circle cx="20" cy="70" r="2.2" fill="#55d6d2" opacity=".75"/>
                        <circle cx="58" cy="108" r="2.8" fill="#55d6d2" opacity=".9"/>
                    </svg>

                    <!-- Classic Academic: Laurel Wreath, Nib & Astrolabe Star -->
                    <svg x-show="state.theme === 'classic-academic'" class="hero-theme-art" width="225" height="140" viewBox="0 0 225 140" fill="none">
                        <path d="M108 112C88 92 88 46 112 24M188 112c20-20 20-66-4-88" stroke="#8e3f4f" stroke-width="1.8" stroke-linecap="round" opacity=".65"/>
                        <path d="M98 86c-8-5-11-14-7-21 8 3 13 11 7 21ZM100 62c-7-6-8-15-3-22 8 4 11 13 3 22ZM198 86c8-5 11-14 7-21-8 3-13 11-7 21ZM196 62c7-6 8-15 3-22-8 4-11 13-3 22Z" fill="#8e3f4f" opacity=".42"/>
                        <path d="M148 24l6 14 14 6-14 6-6 14-6-14-14-6 14-6 6-14Z" stroke="#203b5e" stroke-width="1.2" fill="#c8a96e" fill-opacity=".35"/>
                        <path d="M116 118h64" stroke="#203b5e" stroke-width="1.2" opacity=".55"/>
                    </svg>

                    <!-- Christmas: Grand Holiday Crest — Evergreen Pine, Holly Cluster, Hanging Baubles, Bells & Polar Stars -->
                    <svg x-show="isChristmas" class="hero-theme-art ornament-christmas" width="290" height="156" viewBox="0 0 290 156" fill="none">
                        <!-- Candlelight Halo -->
                        <circle cx="206" cy="64" r="54" fill="url(#xmas-halo)" opacity=".45"/>
                        <defs>
                            <radialGradient id="xmas-halo" cx="50%" cy="50%" r="50%">
                                <stop offset="0%" stop-color="#d4a038" stop-opacity=".55"/>
                                <stop offset="100%" stop-color="#d4a038" stop-opacity="0"/>
                            </radialGradient>
                        </defs>
                        <!-- Main Evergreen Bough & Pine Needles -->
                        <path d="M278 14C236 22 188 46 146 86" stroke="#1d4d35" stroke-width="2.8" stroke-linecap="round"/>
                        <path d="M258 20c-12 13-10 27-4 36 12-8 20-22 4-36Z" fill="#23533a" opacity=".88"/>
                        <path d="M228 32c-14 11-14 25-8 34 12-6 22-20 8-34Z" fill="#2d6648" opacity=".88"/>
                        <path d="M196 50c-14 9-16 23-10 31 11-5 21-18 10-31Z" fill="#23533a" opacity=".88"/>
                        <path d="M168 70c-12 8-14 20-9 26 9-4 17-14 9-26Z" fill="#2d6648" opacity=".84"/>
                        <path d="M242 22c6-12 18-17 28-14-3 12-15 18-28 14Z" fill="#2d6648" opacity=".82"/>
                        <path d="M208 38c6-12 18-17 27-14-3 12-14 18-27 14Z" fill="#23533a" opacity=".82"/>
                        <!-- Ruby Holly Berry Clusters -->
                        <circle cx="218" cy="44" r="5" fill="#b4232c"/>
                        <circle cx="206" cy="50" r="4.2" fill="#d93843"/>
                        <circle cx="220" cy="55" r="4.1" fill="#9c1b23"/>
                        <circle cx="215" cy="42" r="1.4" fill="#fffaf3" opacity=".75"/>
                        <circle cx="176" cy="70" r="3.8" fill="#b4232c"/>
                        <circle cx="168" cy="76" r="3.2" fill="#d93843"/>
                        <!-- Hanging Crimson Filigree Bauble -->
                        <line x1="126" y1="8" x2="126" y2="44" stroke="#d4a038" stroke-width="1.3"/>
                        <rect x="122" y="42" width="8" height="4" rx="1" fill="#d4a038"/>
                        <circle cx="126" cy="63" r="17" stroke="#d4a038" stroke-width="1.6" fill="#b4232c" fill-opacity=".26"/>
                        <path d="M111 63c6-5 24-5 30 0M113 55c5 4 21 4 26 0M113 71c5-4 21-4 26 0" stroke="#d4a038" stroke-width="1" opacity=".85"/>
                        <path d="M119 52c-2 4-2 9 0 13" stroke="#fffaf3" stroke-width="1.5" stroke-linecap="round" opacity=".6"/>
                        <!-- Hanging Gold Bell Ornaments -->
                        <line x1="80" y1="6" x2="80" y2="30" stroke="#d4a038" stroke-width="1.2"/>
                        <circle cx="80" cy="43" r="12" stroke="#d4a038" stroke-width="1.4" fill="#d4a038" fill-opacity=".22"/>
                        <path d="M74 37l12 12M86 37L74 49" stroke="#d4a038" stroke-width="1"/>
                        <!-- Ribbon Bow & Bethlehem Star -->
                        <path d="M244 26c-8-10-20-8-18 2 6 2 13 0 18-2Zm0 0c10-8 20-2 15 6-5 1-11-2-15-6Z" fill="#b4232c" opacity=".85"/>
                        <path d="M44 26l4.4 9.5 10.6 1.4-7.8 7.4 2 10.6-9.2-5.3-9.2 5.3 2-10.6-7.8-7.4 10.6-1.4L44 26Z" fill="#d4a038"/>
                        <path d="M262 72l2.5 5.4 6 .8-4.4 4.2 1.1 6-5.2-3-5.2 3 1.1-6-4.4-4.2 6-.8 2.5-5.4Z" fill="#d4a038" opacity=".85"/>
                        <circle cx="22" cy="70" r="2.4" fill="#d4a038" opacity=".75"/>
                        <circle cx="152" cy="24" r="2.2" fill="#d4a038" opacity=".8"/>
                        <circle cx="102" cy="86" r="1.9" fill="#b4232c" opacity=".6"/>
                    </svg>
                </div>

                <div class="studio-hero-main">
                    <div class="canvas-kicker-row">
                        <p class="canvas-kicker" x-text="t('kickerYear', { year: yearLabel })"></p>
                        <button
                            type="button"
                            class="christmas-countdown-pill"
                            x-show="isChristmas"
                            @click="jumpToChristmas()"
                            :title="t('jumpToChristmasHint')"
                        >
                            <span class="xmas-pill-star" aria-hidden="true">★</span>
                            <span x-text="christmasCountdownText"></span>
                        </button>
                        <div class="year-progress" x-show="yearStats.isCurrentYear" :title="t('dayProgress', { day: yearStats.dayOfYear, total: yearStats.totalDays, percent: yearStats.percent })">
                            <div class="year-progress-bar">
                                <div class="year-progress-fill" :style="`width: ${yearStats.percent}%`"></div>
                            </div>
                            <span x-text="t('dayProgress', { day: yearStats.dayOfYear, total: yearStats.totalDays, percent: yearStats.percent })"></span>
                        </div>
                        <span class="kicker-days-pill" x-show="!yearStats.isCurrentYear" x-text="t('daysCount', { total: yearStats.totalDays })"></span>
                    </div>

                    <div class="inline-editable">
                        <h1
                            class="canvas-title"
                            x-show="editingField !== 'title'"
                            @click="startInlineEdit('title')"
                            title="Click to edit title"
                        >
                            <span x-text="displayTitle()"></span>
                            <span class="inline-edit-hint" aria-hidden="true">✎</span>
                        </h1>
                        <input
                            id="inline-title"
                            class="inline-input inline-input-title"
                            x-show="editingField === 'title'"
                            x-model="state.title"
                            maxlength="120"
                            @blur="stopInlineEdit()"
                            @keydown.enter="stopInlineEdit()"
                            @keydown.escape="stopInlineEdit()"
                        >
                    </div>

                    <div class="inline-editable">
                        <p
                            class="canvas-subtitle"
                            x-show="editingField !== 'subtitle'"
                            @click="startInlineEdit('subtitle')"
                            title="Click to edit subtitle"
                        >
                            <span x-text="displaySubtitle()"></span>
                            <span class="inline-edit-hint" aria-hidden="true">✎</span>
                        </p>
                        <input
                            id="inline-subtitle"
                            class="inline-input inline-input-subtitle"
                            x-show="editingField === 'subtitle'"
                            x-model="state.subtitle"
                            maxlength="180"
                            @blur="stopInlineEdit()"
                            @keydown.enter="stopInlineEdit()"
                            @keydown.escape="stopInlineEdit()"
                        >
                    </div>
                </div>

                <div class="studio-hero-aside">
                    <div class="canvas-studio-bar">
                        <div class="quick-theme-dots" role="group" aria-label="Quick theme switcher">
                            <template x-for="theme in themes" :key="theme.slug">
                                <button
                                    type="button"
                                    class="quick-theme-dot"
                                    :class="{ active: state.theme === theme.slug }"
                                    :aria-pressed="state.theme === theme.slug"
                                    :style="`--swatch-header: ${theme.css_variables.header}; --swatch-accent: ${theme.preview_badge_color}`"
                                    :title="themeName(theme)"
                                    :aria-label="themeName(theme)"
                                    @click="setTheme(theme.slug)"
                                >
                                    <span x-show="theme.slug === 'christmas'" class="xmas-dot-icon" aria-hidden="true">❄</span>
                                </button>
                            </template>
                        </div>
                        <button type="button" class="badge badge-interactive" @click="openMenuDialog('entries-dialog', '#holiday-preset')" x-text="`${activeEvents.length} ${activeEvents.length === 1 ? t('entrySingular') : t('entryPlural')}`"></button>
                        <button type="button" class="button button-soft quick-add-btn" @click="openDay(dateKey(state.year, new Date().getMonth() + 1, new Date().getDate()))" x-text="t('newEntry')">+ New entry</button>
                    </div>

                    <div class="canvas-owner" x-show="state.owner || state.vision">
                        <div x-show="state.owner" class="owner-block">
                            <span x-text="t('preparedFor')">Prepared for</span>
                            <strong x-text="state.owner"></strong>
                        </div>
                        <div x-show="state.vision" class="owner-block">
                            <span x-text="t('focusLabel')">Focus</span>
                            <strong x-text="state.vision"></strong>
                        </div>
                    </div>
                </div>
            </header>

            <div class="planner-canvas" :class="{ 'is-christmas-canvas': isChristmas }">
                <div class="canvas-ribbon" aria-hidden="true"></div>
                <div class="canvas-corners" aria-hidden="true">
                    <span class="canvas-corner corner-tl"></span>
                    <span class="canvas-corner corner-tr"></span>
                    <span class="canvas-corner corner-bl"></span>
                    <span class="canvas-corner corner-br"></span>
                </div>

                <!-- Victorian Gold & Holly Filigree Corners (Christmas theme) -->
                <div class="christmas-corner-filigrees" x-show="isChristmas" aria-hidden="true">
                    <svg class="filigree filigree-tl" width="44" height="44" viewBox="0 0 44 44" fill="none">
                        <path d="M2 2h28M2 2v28M6 6h16M6 6v16" stroke="#d4a038" stroke-width="1.2"/>
                        <path d="M6 18c6-5 12-10 14-14-4 7-9 12-14 14Z" fill="#2d5a3f" opacity=".82"/>
                        <circle cx="10" cy="10" r="2.2" fill="#b4232c"/>
                        <circle cx="14" cy="8" r="1.8" fill="#d93843"/>
                    </svg>
                    <svg class="filigree filigree-tr" width="44" height="44" viewBox="0 0 44 44" fill="none">
                        <path d="M42 2H14M42 2v28M38 6H22M38 6v16" stroke="#d4a038" stroke-width="1.2"/>
                        <path d="M38 18c-6-5-12-10-14-14 4 7 9 12 14 14Z" fill="#2d5a3f" opacity=".82"/>
                        <circle cx="34" cy="10" r="2.2" fill="#b4232c"/>
                        <circle cx="30" cy="8" r="1.8" fill="#d93843"/>
                    </svg>
                    <svg class="filigree filigree-bl" width="44" height="44" viewBox="0 0 44 44" fill="none">
                        <path d="M2 42h28M2 42V14M6 38h16M6 38V22" stroke="#d4a038" stroke-width="1.2"/>
                        <path d="M6 26c6 5 12 10 14 14-4-7-9-12-14-14Z" fill="#2d5a3f" opacity=".82"/>
                        <circle cx="10" cy="34" r="2.2" fill="#b4232c"/>
                    </svg>
                    <svg class="filigree filigree-br" width="44" height="44" viewBox="0 0 44 44" fill="none">
                        <path d="M42 42H14M42 42V14M38 38H22M38 38V22" stroke="#d4a038" stroke-width="1.2"/>
                        <path d="M38 26c-6 5-12 10-14 14 4-7 9-12 14-14Z" fill="#2d5a3f" opacity=".82"/>
                        <circle cx="34" cy="34" r="2.2" fill="#b4232c"/>
                    </svg>
                </div>

                <!-- Scalloped Evergreen Garland Arch + Glowing Fairy Lights (Christmas theme only) -->
                <svg class="christmas-garland" x-show="isChristmas" viewBox="0 0 1200 28" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 4 Q150 26 300 5 Q450 26 600 5 Q750 26 900 5 Q1050 26 1200 4" fill="none" stroke="#1f4c34" stroke-width="4.2" stroke-linecap="round"/>
                    <path d="M0 4 Q150 26 300 5 Q450 26 600 5 Q750 26 900 5 Q1050 26 1200 4" fill="none" stroke="#3a7250" stroke-width="2" stroke-dasharray="6 4"/>
                    <circle cx="300" cy="6" r="3.4" fill="#b4232c"/><circle cx="294" cy="8" r="2.6" fill="#d4a038"/><circle cx="306" cy="8" r="2.6" fill="#d4a038"/>
                    <circle cx="600" cy="6" r="3.8" fill="#d4a038"/><circle cx="594" cy="8" r="2.8" fill="#b4232c"/><circle cx="606" cy="8" r="2.8" fill="#b4232c"/>
                    <circle cx="900" cy="6" r="3.4" fill="#b4232c"/><circle cx="894" cy="8" r="2.6" fill="#d4a038"/><circle cx="906" cy="8" r="2.6" fill="#d4a038"/>
                </svg>
                <div class="christmas-lights" x-show="isChristmas" aria-hidden="true">
                    <span class="light-bulb bulb-red"></span>
                    <span class="light-bulb bulb-gold"></span>
                    <span class="light-bulb bulb-pine"></span>
                    <span class="light-bulb bulb-pearl"></span>
                    <span class="light-bulb bulb-red"></span>
                    <span class="light-bulb bulb-gold"></span>
                    <span class="light-bulb bulb-pine"></span>
                    <span class="light-bulb bulb-gold"></span>
                    <span class="light-bulb bulb-red"></span>
                    <span class="light-bulb bulb-pearl"></span>
                    <span class="light-bulb bulb-pine"></span>
                    <span class="light-bulb bulb-gold"></span>
                    <span class="light-bulb bulb-red"></span>
                    <span class="light-bulb bulb-pine"></span>
                    <span class="light-bulb bulb-gold"></span>
                    <span class="light-bulb bulb-red"></span>
                    <span class="light-bulb bulb-pearl"></span>
                    <span class="light-bulb bulb-gold"></span>
                </div>

                <!-- Christmas Snowfall Layer (pure CSS, disabled under prefers-reduced-motion) -->
                <div class="snow-layer" x-show="isChristmas" aria-hidden="true">
                    <span class="snowflake">❄</span>
                    <span class="snowflake">✦</span>
                    <span class="snowflake">❅</span>
                    <span class="snowflake">❄</span>
                    <span class="snowflake">✦</span>
                    <span class="snowflake">❆</span>
                    <span class="snowflake">❄</span>
                    <span class="snowflake">❅</span>
                    <span class="snowflake">✦</span>
                    <span class="snowflake">❄</span>
                    <span class="snowflake">❅</span>
                    <span class="snowflake">✦</span>
                    <span class="snowflake">❆</span>
                    <span class="snowflake">❄</span>
                    <span class="snowflake">❅</span>
                    <span class="snowflake">✦</span>
                </div>

                <!-- Unified Category Filter Strip & View Sub-Navigation -->
                <div class="canvas-control-strip">
                    @include('planner.partials.legend-bar')

                    <div class="view-subnav" x-show="state.layout === 'quarterly'">
                        <button type="button" class="subnav-pill" :class="{ active: focusedQuarter === 'all' }" @click="focusedQuarter = 'all'" x-text="t('allQuarters')">All Quarters</button>
                        <template x-for="q in ['Q1', 'Q2', 'Q3', 'Q4']" :key="q">
                            <button type="button" class="subnav-pill" :class="{ active: focusedQuarter === q }" @click="focusedQuarter = q" x-text="q"></button>
                        </template>
                    </div>

                    <div class="view-subnav" x-show="state.layout === 'monthly'">
                        <button type="button" class="subnav-pill" :class="{ active: focusedMonth === 'all' }" @click="focusedMonth = 'all'" x-text="t('all12Months')">All 12</button>
                        <template x-for="m in months" :key="m.index">
                            <button
                                type="button"
                                class="subnav-pill"
                                :class="{ active: String(focusedMonth) === String(m.index) }"
                                @click="focusedMonth = String(m.index)"
                            >
                                <span x-text="m.shortName"></span>
                                <span class="subnav-dot" x-show="monthEntryCount(m.index) > 0"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="canvas-body">
                    <template x-if="state.layout === 'matrix'">
                        <div>
                            <div class="month-grid">
                                <template x-for="month in months" :key="month.index">
                                    @include('planner.partials.month-card')
                                </template>
                            </div>
                            @include('planner.partials.notes-legend')
                        </div>
                    </template>

                    <template x-if="state.layout === 'quarterly'">
                        <div class="quarter-stack">
                            <template x-for="quarter in quarters" :key="quarter.label">
                                <section class="quarter-block">
                                    <div class="quarter-heading">
                                        <div class="quarter-heading-title">
                                            <h2 x-text="quarter.label"></h2>
                                            <span x-text="quarter.months[0].name + ' — ' + quarter.months[2].name"></span>
                                        </div>
                                        <span class="quarter-badge" x-show="quarter.entryCount > 0" x-text="`${quarter.entryCount} ${quarter.entryCount === 1 ? t('itemSingular') : t('itemsPlural')}`"></span>
                                    </div>
                                    <div class="quarter-meta-grid">
                                        <div class="quarter-meta-field">
                                            <label class="control-label sub" :for="`quarter-focus-${quarter.label}`" x-text="t('quarterFocusLabel')"></label>
                                            <input
                                                :id="`quarter-focus-${quarter.label}`"
                                                type="text"
                                                class="field quarter-focus-input"
                                                maxlength="240"
                                                x-model="quarterNote(quarter.label).focus"
                                                :placeholder="t('quarterFocusPlaceholder')"
                                            >
                                        </div>
                                        <div class="quarter-meta-field">
                                            <label class="control-label sub" :for="`quarter-notes-${quarter.label}`" x-text="t('quarterNotesLabel')"></label>
                                            <input
                                                :id="`quarter-notes-${quarter.label}`"
                                                type="text"
                                                class="field quarter-focus-input"
                                                maxlength="1200"
                                                x-model="quarterNote(quarter.label).notes"
                                                :placeholder="t('quarterNotesPlaceholder')"
                                            >
                                        </div>
                                    </div>
                                    <div class="month-grid">
                                        <template x-for="month in quarter.months" :key="month.index">
                                            @include('planner.partials.month-card')
                                        </template>
                                    </div>
                                </section>
                            </template>
                            @include('planner.partials.notes-legend')
                        </div>
                    </template>

                    <template x-if="state.layout === 'monthly'">
                        <div class="detail-stack">
                            <template x-for="month in visibleMonths" :key="month.index">
                                <section class="detail-page" :id="`detail-month-${month.index}`">
                                    <div class="detail-heading">
                                        <div>
                                            <p class="canvas-kicker" x-text="t('monthIndexPrefix', { num: String(month.index + 1).padStart(2, '0'), year: state.year })"></p>
                                            <h2 x-text="month.name"></h2>
                                        </div>
                                        <div class="detail-heading-actions">
                                            <span class="badge" x-text="t('totalCount', { count: monthAllEntries(month.index).length })"></span>
                                            <button
                                                type="button"
                                                class="button button-soft"
                                                @click="openDay(dateKey(state.year, month.index + 1, 1))"
                                                x-text="t('addInMonth', { month: month.shortName })"
                                            ></button>
                                        </div>
                                    </div>
                                    <div class="detail-focus-bar">
                                        <label class="control-label sub" :for="`month-focus-${month.index}`" x-text="t('monthFocusLabel')"></label>
                                        <input
                                            :id="`month-focus-${month.index}`"
                                            type="text"
                                            class="field month-focus-input"
                                            maxlength="240"
                                            x-model="monthNote(month.index).focus"
                                            :placeholder="t('monthFocusPlaceholder')"
                                        >
                                    </div>

                                    <div class="detail-spread">
                                        <div class="detail-calendar-wrap">
                                            @include('planner.partials.month-card-inner')
                                        </div>
                                        <aside class="detail-agenda" :aria-label="t('monthAgenda')">
                                            <div class="detail-agenda-head">
                                                <h3 x-text="t('monthAgenda')">Month agenda</h3>
                                                <span x-text="t('totalCount', { count: monthAllEntries(month.index).length })"></span>
                                            </div>
                                            <div class="detail-agenda-empty" x-show="monthAllEntries(month.index).length === 0">
                                                <p x-text="t('nothingScheduledMonth', { month: month.name })"></p>
                                            </div>
                                            <div class="detail-agenda-list" x-show="monthAllEntries(month.index).length > 0">
                                                <template x-for="entry in monthAllEntries(month.index)" :key="entry.id">
                                                    <button
                                                        type="button"
                                                        class="detail-agenda-item"
                                                        :class="{ 'is-holiday': entry.kind === 'holiday' }"
                                                        :disabled="entry.kind === 'holiday'"
                                                        @click="entry.kind === 'event' && editEvent(entry)"
                                                        :aria-label="entry.kind === 'holiday' ? `${holidayTitle(entry.title)}, ${t('holidayTag')}` : `${t('edit')} ${entry.title} (${entry.date})`"
                                                    >
                                                        <span
                                                            class="agenda-bar"
                                                            :style="`background: ${entry.kind === 'holiday' ? entry.color : category(entry.categoryId).color}`"
                                                        ></span>
                                                        <div class="agenda-copy">
                                                            <div class="agenda-meta">
                                                                <span class="agenda-date" x-text="entry.endDate && entry.endDate !== entry.date ? `${entry.date.slice(5)} → ${entry.endDate.slice(5)}` : entry.date.slice(5)"></span>
                                                                <span class="agenda-tag" x-text="entry.kind === 'holiday' ? t('holidayTag') : categoryName(category(entry.categoryId))"></span>
                                                            </div>
                                                            <strong x-text="entry.kind === 'holiday' ? holidayTitle(entry.title) : entry.title"></strong>
                                                            <p x-show="entry.details" x-text="entry.details"></p>
                                                        </div>
                                                    </button>
                                                </template>
                                            </div>
                                        </aside>
                                    </div>

                                    <div class="detail-notes-grid">
                                        <div class="detail-note-card">
                                            <label class="control-label" :for="`month-goals-${month.index}`" x-text="t('monthGoalsLabel')"></label>
                                            <textarea
                                                :id="`month-goals-${month.index}`"
                                                class="textarea-field"
                                                maxlength="1200"
                                                x-model="monthNote(month.index).goals"
                                                :placeholder="t('monthGoalsPlaceholder')"
                                            ></textarea>
                                        </div>
                                        <div class="detail-note-card">
                                            <label class="control-label" :for="`month-notes-${month.index}`" x-text="t('monthNotesLabel')"></label>
                                            <textarea
                                                :id="`month-notes-${month.index}`"
                                                class="textarea-field"
                                                maxlength="2000"
                                                x-model="monthNote(month.index).notes"
                                                :placeholder="t('monthNotesPlaceholder')"
                                            ></textarea>
                                        </div>
                                    </div>
                                </section>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL 1: PLAN SETUP & NOTES -->
    <dialog id="plan-dialog" class="planner-dialog planner-dialog--wide" closedby="any" aria-labelledby="plan-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="t('planKicker')">Year metadata &amp; yearly overview</p>
                <h1 id="plan-modal-title" x-text="t('planTitle')">Plan details</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('plan-dialog')" aria-label="Close plan dialog">×</button>
        </div>

        <div class="modal-sections">
            <div class="field-grid">
                <div>
                    <label class="control-label" for="year" x-text="t('plannerYear')">Planner year</label>
                    <input id="year" class="field" type="number" x-model.number="state.year" @change="state.year = Math.min(2200, Math.max(1900, Number(state.year) || new Date().getFullYear())); state.holidayPreset && loadHolidays()" min="1900" max="2200" step="1" inputmode="numeric" aria-describedby="year-help">
                    <p id="year-help" class="helper-copy" x-text="t('yearHelp')">Choose any calendar year from 1900 to 2200.</p>
                </div>
                <div>
                    <span class="control-label" x-text="t('weekStarts')">Week starts</span>
                    <div class="segmented">
                        <button type="button" :class="{ active: state.weekStart === 'monday' }" @click="state.weekStart = 'monday'" x-text="t('monday')">Monday</button>
                        <button type="button" :class="{ active: state.weekStart === 'sunday' }" @click="state.weekStart = 'sunday'" x-text="t('sunday')">Sunday</button>
                    </div>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="title" x-text="t('plannerTitleLabel')">Planner title</label>
                    <input id="title" class="field" x-model="state.title" maxlength="120" :placeholder="t('defaultTitle')">
                </div>
                <div>
                    <label class="control-label" for="owner" x-text="t('ownerLabel')">Owner / organization</label>
                    <input id="owner" class="field" x-model="state.owner" maxlength="120" :placeholder="t('ownerPlaceholder')">
                </div>
            </div>

            <div>
                <label class="control-label" for="subtitle" x-text="t('subtitleLabel')">Subtitle</label>
                <input id="subtitle" class="field" x-model="state.subtitle" maxlength="180" :placeholder="t('subtitlePlaceholder')">
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="vision" x-text="t('yearlyVisionLabel')">Yearly vision / focus</label>
                    <textarea id="vision" class="textarea-field" x-model="state.vision" maxlength="1200" :placeholder="t('yearlyVisionPlaceholder')"></textarea>
                </div>
                <div>
                    <label class="control-label" for="description" x-text="t('descriptionLabel')">Description</label>
                    <textarea id="description" class="textarea-field" x-model="state.description" maxlength="1200" :placeholder="t('descriptionPlaceholder')"></textarea>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="notes" x-text="t('yearlyNotesLabel')">Yearly general notes</label>
                    <textarea id="notes" class="textarea-field" x-model="state.notes" maxlength="4000" :placeholder="t('yearlyNotesPlaceholder')"></textarea>
                </div>
                <div>
                    <label class="control-label" for="milestones" x-text="t('yearlyMilestonesLabel')">Yearly key milestones</label>
                    <textarea id="milestones" class="textarea-field" x-model="state.milestones" maxlength="4000" :placeholder="t('yearlyMilestonesPlaceholder')"></textarea>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;" x-text="t('autoSaveNote')">Changes save automatically to this browser.</span>
            <button type="button" class="button button-primary" @click="closeDialog('plan-dialog')" x-text="t('done')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 2: ENTRIES, CATEGORIES & HOLIDAYS -->
    <dialog id="entries-dialog" class="planner-dialog planner-dialog--wide" closedby="any" aria-labelledby="entries-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="t('entriesKicker')">Calendar data</p>
                <h1 id="entries-modal-title" x-text="t('entriesTitle')">Entries, categories &amp; holidays</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('entries-dialog')" aria-label="Close entries dialog">×</button>
        </div>

        <div class="entries-modal-grid">
            <div class="modal-card-box">
                <div class="section-head">
                    <label class="control-label" style="margin:0;" x-text="t('categoriesLegend')">Categories &amp; legend</label>
                    <button type="button" class="mini-action" @click="addCategory" x-text="t('addCategory')">+ Add</button>
                </div>
                <div class="category-list">
                    <template x-for="category in state.categories" :key="category.id">
                        <div class="category-row">
                            <input type="color" x-model="category.color" :aria-label="`${categoryName(category)} color`">
                            <input type="text" x-model="category.name" maxlength="40" aria-label="Category name">
                            <button
                                type="button"
                                class="icon-button"
                                :class="{ 'is-filter-active': activeCategoryFilter === category.id }"
                                @click="toggleCategoryFilter(category.id)"
                                title="Filter canvas by category"
                                aria-label="Filter by category"
                            >
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                            </button>
                            <button type="button" class="icon-button" @click="deleteCategory(category)" aria-label="Delete category">×</button>
                        </div>
                    </template>
                </div>

                <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--grid);">
                    <label class="control-label" for="holiday-preset" x-text="t('holidayOverlay')">Public holiday overlay</label>
                    <select id="holiday-preset" class="select-field" x-model="state.holidayPreset" @change="loadHolidays()" :aria-busy="presetLoading">
                        <option value="" x-text="t('noOverlay')">No overlay</option>
                        <template x-for="preset in holidayPresets" :key="preset.code">
                            <option :value="preset.code" :selected="state.holidayPreset === preset.code" x-text="presetLabel(preset)"></option>
                        </template>
                    </select>
                    <p class="helper-copy" x-show="presetLoading" role="status" x-text="t('loadingPreset', { year: state.year })"></p>
                    <p class="helper-copy" x-show="!presetLoading && state.holidayPreset" x-text="t('holidaysLoaded', { count: state.holidays.length, year: state.year })"></p>
                </div>
            </div>

            <div class="modal-card-box">
                <div class="section-head">
                    <label class="control-label" style="margin:0;" x-text="t('scheduledEntries', { count: filteredEvents.length })"></label>
                    <button type="button" class="mini-action" @click="openDay(dateKey(state.year, new Date().getMonth() + 1, new Date().getDate()))" x-text="t('newEntry')">+ New entry</button>
                </div>

                <div class="entries-empty" x-show="filteredEvents.length === 0">
                    <p x-text="hasActiveFilter ? t('noMatchingEntries') : t('clickDayPrompt')"></p>
                </div>

                <div class="sidebar-entry-list" x-show="filteredEvents.length > 0">
                    <template x-for="event in filteredEvents" :key="event.id">
                        <button type="button" class="sidebar-entry-item" @click="editEvent(event)">
                            <span class="sidebar-entry-dot" :style="`background: ${category(event.categoryId).color}`"></span>
                            <span class="sidebar-entry-body">
                                <strong x-text="event.title"></strong>
                                <small x-text="event.endDate && event.endDate !== event.date ? `${event.date} → ${event.endDate}` : event.date"></small>
                            </span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <button type="button" class="button button-soft" x-show="hasActiveFilter" @click="searchQuery = ''; activeCategoryFilter = ''" x-text="t('clearFilters')">Clear filters</button>
            <span x-show="!hasActiveFilter" class="helper-copy" style="margin:0;" x-text="t('selectEntryHint')">Select an entry to edit or remove it.</span>
            <button type="button" class="button button-primary" @click="closeDialog('entries-dialog')" x-text="t('done')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 3: STYLE & PRINT (lighter backdrop so theme shifts show live behind it) -->
    <dialog id="style-dialog" class="planner-dialog planner-dialog--wide planner-dialog--live" closedby="any" aria-labelledby="style-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="t('styleKicker')">Appearance &amp; print layout</p>
                <h1 id="style-modal-title" x-text="t('styleTitle')">Style &amp; workspace settings</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('style-dialog')" aria-label="Close style dialog">×</button>
        </div>

        <div class="modal-sections">
            <div>
                <label class="control-label" x-text="t('visualTheme')">Visual theme</label>
                <div class="theme-list theme-list-grid">
                    <template x-for="theme in themes" :key="theme.slug">
                        <button type="button" class="theme-option" :class="{ active: state.theme === theme.slug }" :aria-pressed="state.theme === theme.slug" @click="setTheme(theme.slug)">
                            <span class="theme-swatch" :style="`--swatch-bg: ${theme.css_variables.paper}; --swatch-canvas: ${theme.css_variables.canvas}; --swatch-head: ${theme.css_variables.header}; --swatch-accent: ${theme.preview_badge_color}; --swatch-grid: ${theme.css_variables.grid}`">
                                <span class="theme-swatch-bar"></span>
                                <span class="theme-swatch-aa" :style="`color: ${theme.css_variables.ink}; font-family: ${theme.css_variables.displayFont}`">Aa</span>
                            </span>
                            <span class="theme-option-copy">
                                <strong x-text="themeName(theme)"></strong>
                                <small x-text="themeDescription(theme)"></small>
                            </span>
                            <span class="theme-check" x-show="state.theme === theme.slug" aria-hidden="true">✓</span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="modal-card-box">
                <label class="control-label" x-text="t('canvasPdfLayout')">Canvas &amp; PDF layout</label>
                <div class="segmented" style="grid-template-columns: repeat(3, 1fr); margin-bottom: .75rem;">
                    <button type="button" :class="{ active: state.layout === 'matrix' }" @click="setLayout('matrix')" x-text="t('layoutMatrix')">Matrix</button>
                    <button type="button" :class="{ active: state.layout === 'quarterly' }" @click="setLayout('quarterly')" x-text="t('layoutQuarterly')">Quarterly</button>
                    <button type="button" :class="{ active: state.layout === 'monthly' }" @click="setLayout('monthly')" x-text="t('layoutMonthly')">Monthly</button>
                </div>
                <div class="field-grid">
                    <div>
                        <label class="control-label sub" for="paper-size" x-text="t('paper')">Paper</label>
                        <select id="paper-size" class="select-field" x-model="state.paperSize">
                            <option value="A4">A4</option>
                            <option value="A3">A3</option>
                            <option value="Letter">Letter</option>
                        </select>
                    </div>
                    <div>
                        <label class="control-label sub" for="orientation" x-text="t('orientation')">Orientation</label>
                        <select id="orientation" class="select-field" x-model="state.orientation">
                            <option value="landscape" x-text="t('landscape')">Landscape</option>
                            <option value="portrait" x-text="t('portrait')">Portrait</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;" x-text="t('styleFooterHint')">PDF export matches your selected layout, theme, paper, and orientation.</span>
            <button type="button" class="button button-primary" @click="closeDialog('style-dialog')" x-text="t('done')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 4: LOCAL BACKUP & RESET -->
    <dialog id="backup-dialog" class="planner-dialog" closedby="any" aria-labelledby="backup-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="t('backupKicker')">Local browser data</p>
                <h1 id="backup-modal-title" x-text="t('backupTitle')">Local backup &amp; reset</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('backup-dialog')" aria-label="Close backup dialog">×</button>
        </div>

        <div class="modal-sections">
            <div class="modal-card-box">
                <label class="control-label" x-text="t('backupRestoreExport')">Backup, restore &amp; calendar export</label>
                <div class="backup-actions-row">
                    <button type="button" class="button button-soft" @click="downloadBackup" x-text="t('downloadJson')">Download JSON</button>
                    <button type="button" class="button button-soft" @click="downloadCalendar" x-text="t('exportIcs')">Export .ics</button>
                    <label class="button button-soft" for="restore-file" tabindex="0" @keydown.enter.prevent="$el.click()" @keydown.space.prevent="$el.click()" x-text="t('restoreJson')">Restore JSON</label>
                </div>
                <p class="helper-copy" style="margin-top: 0;" x-text="t('icsHelp')"></p>
            </div>

            <div class="modal-card-box">
                <label class="control-label" x-text="t('resetWorkspace')">Reset workspace</label>
                <button type="button" class="button button-danger button-full" @click="requestClearAll" x-text="t('resetButton')">Reset / clear all data</button>
                <p class="helper-copy" x-text="t('backupPrivacyCopy')"></p>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;" x-text="t('autoSaveNote')">Changes save automatically to this browser.</span>
            <button type="button" class="button button-primary" @click="closeDialog('backup-dialog')" x-text="t('done')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 5: DAY & EVENT INSPECTOR -->
    <dialog id="event-dialog" class="planner-dialog" closedby="any" aria-labelledby="event-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="formatReadableDate(selectedDayDate || eventDraft.date)"></p>
                <h1 id="event-modal-title" x-text="eventDraft.id ? t('editEntry') : t('planThisDay')"></h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeEventDialog()" aria-label="Close dialog">×</button>
        </div>

        <div class="event-list" x-show="selectedDayDate && (dayAllEvents(selectedDayDate).length || dayHolidays(selectedDayDate).length)">
            <div class="event-list-head">
                <span class="control-label" style="margin: 0;" x-text="t('onThisDay')">On this day</span>
                <button
                    type="button"
                    class="mini-action"
                    x-show="eventDraft.id"
                    @click="resetDraft(selectedDayDate)"
                    x-text="t('newEntry')"
                >+ New entry</button>
            </div>
            <template x-for="event in dayAllEvents(selectedDayDate)" :key="event.id">
                <div class="event-list-item" :class="{ 'is-editing': eventDraft.id === event.id }">
                    <span class="event-list-dot" :style="`--event-color: ${category(event.categoryId).color}`"></span>
                    <span class="event-list-copy">
                        <strong x-text="event.title"></strong>
                        <small x-text="event.details || categoryName(category(event.categoryId))"></small>
                    </span>
                    <span class="button-row">
                        <button type="button" class="mini-pill" @click="editEvent(event)" x-text="t('edit')">Edit</button>
                        <button type="button" class="icon-button" @click="deleteEvent(event)" aria-label="Delete entry">×</button>
                    </span>
                </div>
            </template>
            <template x-for="holiday in dayHolidays(selectedDayDate)" :key="`${holiday.date}-${holiday.title}`">
                <div class="event-list-item is-holiday">
                    <span class="event-list-dot" :style="`--event-color: ${holiday.color}`"></span>
                    <span class="event-list-copy">
                        <strong x-text="holidayTitle(holiday.title)"></strong>
                        <small x-text="t('publicHolidayReadOnly')">Public holiday (read-only overlay)</small>
                    </span>
                </div>
            </template>
        </div>

        <form class="modal-form" @submit.prevent="saveEvent">
            <div>
                <label class="control-label" for="event-title" x-text="t('titleLabel')">Title</label>
                <input
                    id="event-title"
                    class="field"
                    x-model="eventDraft.title"
                    maxlength="160"
                    :placeholder="t('eventTitlePlaceholder')"
                    autofocus
                >
            </div>

            <div>
                <span class="control-label" x-text="t('categoryLabel')">Category</span>
                <div class="category-picker">
                    <template x-for="cat in state.categories" :key="cat.id">
                        <button
                            type="button"
                            class="category-chip"
                            :class="{ active: eventDraft.categoryId === cat.id }"
                            :style="`--chip-color: ${cat.color}`"
                            @click="eventDraft.categoryId = cat.id"
                        >
                            <span class="legend-dot" :style="`--dot-color: ${cat.color}`"></span>
                            <span x-text="categoryName(cat)"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="event-date" x-text="t('startDate')">Start date</label>
                    <input id="event-date" class="field" type="date" x-model="eventDraft.date">
                </div>
                <div>
                    <div class="section-head" style="margin-bottom: .35rem;">
                        <label class="control-label" for="event-end-date" style="margin: 0;" x-text="t('endDate')">End date</label>
                        <div class="duration-presets">
                            <button type="button" @click="setDurationDays(1)">1d</button>
                            <button type="button" @click="setDurationDays(3)">3d</button>
                            <button type="button" @click="setDurationDays(7)">1w</button>
                        </div>
                    </div>
                    <input id="event-end-date" class="field" type="date" x-model="eventDraft.endDate" :min="eventDraft.date">
                </div>
            </div>

            <div>
                <label class="control-label" for="event-details" x-text="t('detailsLabel')">Details / note</label>
                <textarea id="event-details" class="textarea-field" x-model="eventDraft.details" maxlength="800" :placeholder="t('detailsPlaceholder')"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="button button-ghost" @click="closeEventDialog()" x-text="t('cancel')">Cancel</button>
                <div class="button-row">
                    <button type="button" class="button button-danger" x-show="eventDraft.id" @click="deleteEvent(eventDraft)" x-text="t('delete')">Delete</button>
                    <button type="submit" class="button button-primary" x-text="eventDraft.id ? t('updateEntry') : t('saveEntry')"></button>
                </div>
            </div>
        </form>
    </dialog>

    <!-- MODAL 6: CONFIRM CLEAR -->
    <dialog id="confirm-clear-dialog" class="planner-dialog planner-dialog--sm" closedby="any" aria-labelledby="confirm-clear-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="t('backupKicker')">Local browser data</p>
                <h1 id="confirm-clear-title" x-text="t('confirmClearTitle')">Reset planner?</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="cancelClearAll()" aria-label="Close confirmation">×</button>
        </div>
        <p class="confirm-copy" x-text="t('confirmClearCopy')"></p>
        <div class="modal-actions">
            <button type="button" class="button button-soft" autofocus @click="cancelClearAll()" x-text="t('cancel')">Cancel</button>
            <button type="button" class="button button-danger" @click="confirmClearAll()" x-text="t('clearEverything')">Clear everything</button>
        </div>
    </dialog>

    <!-- Accessible Toast Notification Region -->
    <div role="region" aria-label="Notifications" class="toast-region">
        <div
            id="planner-toast"
            popover="manual"
            class="toast"
            @mouseenter="toastPaused = true"
            @mouseleave="toastPaused = false"
            @focusin="toastPaused = true"
            @focusout="toastPaused = false"
        >
            <span class="toast-dot" aria-hidden="true"></span>
            <span class="toast-message" x-text="toast"></span>
            <button type="button" class="icon-button toast-close" @click="hideToast(true)" aria-label="Dismiss notification">×</button>
        </div>
        <div class="sr-only" aria-live="polite" x-text="toast"></div>
    </div>
</div>
@endsection
