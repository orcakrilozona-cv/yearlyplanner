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
    <header class="topbar">
        <div class="topbar-left">
            <a href="{{ route('planner.index') }}" class="brand-mark" aria-label="Yearly Planner home">
                <span class="brand-mark-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="3"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                        <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>Yearly Planner</strong>
                    <span>Browser-resident studio</span>
                </span>
            </a>
                <span class="privacy-pill" title="Planner entries stay in this browser. PDF export temporarily sends selected data to the server for rendering, then discards it.">
                <span class="privacy-dot" aria-hidden="true"></span>
                <span>Browser-local</span>
            </span>
        </div>

        <div class="topbar-center">
            <div class="layout-pills" role="group" aria-label="Planner layout">
                <button type="button" :class="{ active: state.layout === 'matrix' }" :aria-pressed="state.layout === 'matrix'" @click="setLayout('matrix')" title="12-month matrix (1)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    <span>Matrix</span>
                </button>
                <button type="button" :class="{ active: state.layout === 'quarterly' }" :aria-pressed="state.layout === 'quarterly'" @click="setLayout('quarterly')" title="Quarterly view (2)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="1.5"/><rect x="3" y="13" width="18" height="7" rx="1.5"/></svg>
                    <span>Quarterly</span>
                </button>
                <button type="button" :class="{ active: state.layout === 'monthly' }" :aria-pressed="state.layout === 'monthly'" @click="setLayout('monthly')" title="Monthly detail (3)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
                    <span>Monthly</span>
                </button>
            </div>
        </div>

        <div class="topbar-actions">
            <div class="studio-modal-triggers hide-tablet">
                <button type="button" class="button button-ghost" @click="openDialog('plan-dialog', '#year')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Plan</span>
                </button>
                <button type="button" class="button button-ghost" @click="openDialog('entries-dialog', '#holiday-preset')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                    <span>Entries</span>
                    <span class="nav-count" x-show="activeEvents.length" x-text="activeEvents.length"></span>
                </button>
                <button type="button" class="button button-ghost" @click="openDialog('style-dialog')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                    <span>Style</span>
                </button>
                <button type="button" class="button button-ghost" @click="openDialog('backup-dialog')" title="Local backup, calendar export &amp; reset">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Backup</span>
                </button>
            </div>

            <div class="search-box">
                <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    id="planner-search"
                    type="search"
                    class="search-input"
                    x-model="searchQuery"
                    placeholder="Search year…"
                    aria-label="Search entries and holidays"
                >
                <kbd class="search-kbd" x-show="!searchQuery">/</kbd>
                <button type="button" class="search-clear" x-show="searchQuery" @click="searchQuery = ''" aria-label="Clear search">×</button>
            </div>

            <button type="button" class="button button-ghost today-btn" @click="jumpToToday" title="Jump to today (T)" aria-label="Jump to today">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></svg>
                <span class="btn-label-sm">Today</span>
            </button>

            <input id="restore-file" type="file" accept="application/json,.json" hidden @change="restoreBackup">
            <button type="button" class="button button-primary export-btn" @click="exportPdf" :disabled="exporting" :aria-busy="exporting">
                <svg x-show="!exporting" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
                <span class="spinner" x-show="exporting" aria-hidden="true"></span>
                <span class="export-label-full" x-text="exporting ? 'Exporting…' : 'Export PDF'"></span>
                <span class="export-label-short" x-text="exporting ? '…' : 'PDF'"></span>
            </button>
        </div>
        <span x-show="storageConflict" class="storage-conflict" role="alert">
            This planner changed in another tab.
            <button type="button" class="mini-action" @click="refreshFromOtherTab">Reload that version</button>
        </span>
    </header>

    <!-- Tablet / Mobile Toolbar Strip -->
    <div class="mobile-toolbar-strip">
        <div class="mobile-modal-row">
            <button type="button" class="button button-soft" @click="openDialog('plan-dialog', '#year')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <span>Plan</span>
            </button>
            <button type="button" class="button button-soft" @click="openDialog('entries-dialog', '#holiday-preset')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                <span>Entries</span>
                <span class="nav-count" x-show="activeEvents.length" x-text="activeEvents.length"></span>
            </button>
            <button type="button" class="button button-soft" @click="openDialog('style-dialog')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                <span>Style</span>
            </button>
            <button type="button" class="button button-soft" @click="openDialog('backup-dialog')" title="Local backup, calendar export &amp; reset">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Backup</span>
            </button>
        </div>
        <div class="mobile-controls-row">
            <div class="layout-pills mobile-layout-pills" role="group" aria-label="Planner layout">
                <button type="button" :class="{ active: state.layout === 'matrix' }" :aria-pressed="state.layout === 'matrix'" @click="setLayout('matrix')">Matrix</button>
                <button type="button" :class="{ active: state.layout === 'quarterly' }" :aria-pressed="state.layout === 'quarterly'" @click="setLayout('quarterly')">Quarterly</button>
                <button type="button" :class="{ active: state.layout === 'monthly' }" :aria-pressed="state.layout === 'monthly'" @click="setLayout('monthly')">Monthly</button>
            </div>
            <div class="search-box mobile-search-box">
                <svg class="search-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input
                    type="search"
                    class="search-input"
                    x-model="searchQuery"
                    placeholder="Search year…"
                    aria-label="Search entries and holidays"
                >
                <button type="button" class="search-clear" x-show="searchQuery" @click="searchQuery = ''" aria-label="Clear search">×</button>
            </div>
        </div>
    </div>

    <main class="workspace" :aria-busy="presetLoading">
        <section class="preview-area">
            <div class="preview-toolbar">
                <div class="preview-heading">
                    <div class="preview-title-row">
                        <h1>Workspace <span class="accent-year" x-text="state.year"></span></h1>
                        <div class="year-progress" x-show="yearStats.isCurrentYear" :title="`Day ${yearStats.dayOfYear} of ${yearStats.totalDays}`">
                            <div class="year-progress-bar">
                                <div class="year-progress-fill" :style="`width: ${yearStats.percent}%`"></div>
                            </div>
                            <span x-text="`Day ${yearStats.dayOfYear}/${yearStats.totalDays} · ${yearStats.percent}%`"></span>
                        </div>
                        <span class="badge" x-show="!yearStats.isCurrentYear" x-text="`${yearStats.totalDays} days`"></span>
                    </div>
                    <p class="hint-desktop">Click any date to schedule · Click a title or note card to edit · Press <kbd>/</kbd> to search or <kbd>N</kbd> to add.</p>
                    <p class="hint-mobile">Tap any date to plan · Tap the title or note cards to edit.</p>
                </div>

                <div class="preview-meta">
                    <div class="quick-theme-dots" role="group" aria-label="Quick theme switcher">
                        <template x-for="theme in themes" :key="theme.slug">
                            <button
                                type="button"
                                class="quick-theme-dot"
                                :class="{ active: state.theme === theme.slug }"
                                :style="`--swatch-header: ${theme.css_variables.header}; --swatch-accent: ${theme.preview_badge_color}`"
                                :title="`Switch theme: ${theme.name}`"
                                :aria-label="`Switch theme to ${theme.name}`"
                                @click="state.theme = theme.slug"
                            >
                                <span x-show="theme.slug === 'christmas'" class="xmas-dot-icon" aria-hidden="true">❄</span>
                            </button>
                        </template>
                    </div>
                    <button
                        type="button"
                        class="badge badge-action"
                        x-show="activeEvents.length === 0"
                        @click="loadSampleData"
                    >✨ Try sample year</button>
                    <button
                        type="button"
                        class="badge badge-filter"
                        x-show="hasActiveFilter"
                        @click="searchQuery = ''; activeCategoryFilter = ''"
                    >
                        <span x-text="activeCategoryFilter ? `Filter: ${category(activeCategoryFilter).name}` : `Search: “${searchQuery}”`"></span>
                        <span aria-hidden="true">×</span>
                    </button>
                    <span class="badge" x-text="currentTheme.name"></span>
                    <span class="badge" x-text="`${activeEvents.length} ${activeEvents.length === 1 ? 'entry' : 'entries'}`"></span>
                </div>
            </div>

            <!-- Sub-navigation for Quarterly or Monthly focus -->
            <div class="view-subnav" x-show="state.layout === 'quarterly'">
                <button type="button" class="subnav-pill" :class="{ active: focusedQuarter === 'all' }" @click="focusedQuarter = 'all'">All Quarters</button>
                <template x-for="q in ['Q1', 'Q2', 'Q3', 'Q4']" :key="q">
                    <button type="button" class="subnav-pill" :class="{ active: focusedQuarter === q }" @click="focusedQuarter = q" x-text="q"></button>
                </template>
            </div>

            <div class="view-subnav" x-show="state.layout === 'monthly'">
                <button type="button" class="subnav-pill" :class="{ active: focusedMonth === 'all' }" @click="focusedMonth = 'all'">All 12</button>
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

            <div class="planner-canvas" :class="{ 'is-christmas-canvas': isChristmas }">
                <div class="canvas-ribbon" aria-hidden="true"></div>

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
                </div>

                <header class="canvas-header">
                    <!-- Theme-Specific Decorative Corner Crest -->
                    <div class="canvas-ornament" aria-hidden="true">
                        <!-- Executive Minimalist: Architectural Compass & Blueprint Ring -->
                        <svg x-show="state.theme === 'executive-minimalist'" class="ornament-art" width="136" height="120" viewBox="0 0 136 120" fill="none">
                            <circle cx="76" cy="58" r="48" stroke="currentColor" stroke-width="1" stroke-dasharray="4 4"/>
                            <circle cx="76" cy="58" r="34" stroke="currentColor" stroke-width="0.9"/>
                            <path d="M76 4v14M76 98v14M22 58h14M116 58h14" stroke="currentColor" stroke-width="1.2"/>
                            <path d="M48 30l56 56M104 30L48 86" stroke="currentColor" stroke-width="0.7" opacity=".55"/>
                        </svg>

                        <!-- Modern Nordic: Scandinavian Botanical Sprig -->
                        <svg x-show="state.theme === 'modern-nordic'" class="ornament-art" width="146" height="122" viewBox="0 0 146 122" fill="none">
                            <path d="M136 14C108 24 84 44 62 72" stroke="#78917d" stroke-width="2.2" stroke-linecap="round"/>
                            <path d="M118 22c-12 2-18 12-16 21 10-2 18-10 16-21Z" fill="#78917d" opacity=".7"/>
                            <path d="M98 38c-12 2-18 12-16 21 10-2 18-10 16-21Z" fill="#78917d" opacity=".55"/>
                            <path d="M108 32c2-12 12-18 21-16-2 10-10 18-21 16Z" fill="#78917d" opacity=".6"/>
                            <path d="M80 56c-12 2-18 12-16 21 10-2 18-10 16-21Z" fill="#78917d" opacity=".48"/>
                            <circle cx="88" cy="46" r="4.2" fill="#a7644f" opacity=".82"/>
                            <circle cx="70" cy="64" r="3.5" fill="#a7644f" opacity=".72"/>
                            <circle cx="56" cy="80" r="2.8" fill="#a7644f" opacity=".62"/>
                        </svg>

                        <!-- Cybernetic Dark HUD: Telemetry Reticle & Circuit Nodes -->
                        <svg x-show="state.theme === 'cybernetic-dark-hud'" class="ornament-art" width="146" height="122" viewBox="0 0 146 122" fill="none">
                            <circle cx="82" cy="58" r="44" stroke="#55d6d2" stroke-width="1" stroke-dasharray="10 5 2 5" opacity=".7"/>
                            <circle cx="82" cy="58" r="30" stroke="#55d6d2" stroke-width="1.2" opacity=".5"/>
                            <path d="M26 24h24l10 10M136 24h-18M26 92h18l10-10" stroke="#55d6d2" stroke-width="1.1" opacity=".65"/>
                            <circle cx="26" cy="24" r="2.5" fill="#55d6d2" opacity=".85"/>
                            <circle cx="26" cy="92" r="2.5" fill="#55d6d2" opacity=".85"/>
                            <path d="M82 6v10M82 100v10M30 58h10M124 58h10" stroke="#55d6d2" stroke-width="1.4" opacity=".8"/>
                        </svg>

                        <!-- Classic Academic: Laurel Wreath & Scholarly Crest -->
                        <svg x-show="state.theme === 'classic-academic'" class="ornament-art" width="146" height="122" viewBox="0 0 146 122" fill="none">
                            <path d="M46 86C34 72 34 44 50 28M110 86c12-14 12-42-4-58" stroke="#8e3f4f" stroke-width="1.8" stroke-linecap="round" opacity=".68"/>
                            <path d="M38 66c-6-4-8-11-5-16 6 2 10 8 5 16ZM40 48c-5-5-6-12-2-17 6 3 8 10 2 17ZM118 66c6-4 8-11 5-16-6 2-10 8-5 16ZM116 48c5-5 6-12 2-17-6 3-8 10-2 17Z" fill="#8e3f4f" opacity=".48"/>
                            <polygon points="78,16 86,26 78,36 70,26" stroke="#203b5e" stroke-width="1.4" fill="#c8a96e" fill-opacity=".35"/>
                            <path d="M54 96h48" stroke="#203b5e" stroke-width="1.2" opacity=".55"/>
                        </svg>

                        <!-- Christmas: Evergreen Pine, Holly Berries & Golden Star -->
                        <svg x-show="isChristmas" class="ornament-art ornament-christmas" width="150" height="120" viewBox="0 0 150 120" fill="none">
                            <path d="M138 14C112 18 86 34 68 58" stroke="#2d5a3f" stroke-width="2.5" stroke-linecap="round"/>
                            <path d="M126 18c-8 10-6 20-2 26 8-6 14-16 2-26Z" fill="#2d5a3f" opacity=".88"/>
                            <path d="M104 28c-10 8-10 18-6 24 8-4 16-14 6-24Z" fill="#3a7250" opacity=".88"/>
                            <path d="M84 44c-10 6-12 16-8 22 8-3 15-12 8-22Z" fill="#2d5a3f" opacity=".88"/>
                            <circle cx="110" cy="34" r="4.2" fill="#b4232c"/>
                            <circle cx="101" cy="39" r="3.6" fill="#d93843"/>
                            <circle cx="112" cy="43" r="3.5" fill="#9c1b23"/>
                            <path d="M52 24l3.5 7.5 8.2 1-6 5.7 1.6 8.2L52 42.3l-7.3 4.1 1.6-8.2-6-5.7 8.2-1L52 24Z" fill="#d4a038"/>
                            <circle cx="32" cy="52" r="2" fill="#d4a038" opacity=".75"/>
                            <circle cx="72" cy="18" r="1.8" fill="#d4a038" opacity=".75"/>
                        </svg>
                        <span class="ornament-year" x-text="state.year"></span>
                    </div>

                    <div class="canvas-header-main">
                        <p class="canvas-kicker">Yearly planner · <span x-text="yearLabel"></span></p>

                        <div class="inline-editable">
                            <h2
                                class="canvas-title"
                                x-show="editingField !== 'title'"
                                @click="startInlineEdit('title')"
                                title="Click to edit title"
                            >
                                <span x-text="state.title || 'Untitled year'"></span>
                                <span class="inline-edit-hint" aria-hidden="true">✎</span>
                            </h2>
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
                                <span x-text="state.subtitle || state.description || 'A clear view of what matters.'"></span>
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

                    <div class="canvas-owner" x-show="state.owner || state.vision">
                        <div x-show="state.owner" class="owner-block">
                            <span>Prepared for</span>
                            <strong x-text="state.owner"></strong>
                        </div>
                        <div x-show="state.vision" class="owner-block">
                            <span>Focus</span>
                            <strong x-text="state.vision"></strong>
                        </div>
                    </div>
                </header>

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
                                        <div>
                                            <h2 x-text="quarter.label"></h2>
                                            <span x-text="quarter.months[0].name + ' — ' + quarter.months[2].name"></span>
                                        </div>
                                        <span class="quarter-badge" x-show="quarter.entryCount > 0" x-text="`${quarter.entryCount} ${quarter.entryCount === 1 ? 'item' : 'items'}`"></span>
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
                                            <p class="canvas-kicker" x-text="`Month ${String(month.index + 1).padStart(2, '0')} · ${state.year}`"></p>
                                            <h2 x-text="month.name"></h2>
                                        </div>
                                        <div class="detail-heading-actions">
                                            <p x-text="state.description || state.vision || 'A dedicated spread for the commitments that shape this month.'"></p>
                                            <button
                                                type="button"
                                                class="button button-soft"
                                                @click="openDay(dateKey(state.year, month.index + 1, 1))"
                                            >+ Add in <span x-text="month.shortName"></span></button>
                                        </div>
                                    </div>

                                    <div class="detail-spread">
                                        <div class="detail-calendar-wrap">
                                            @include('planner.partials.month-card-inner')
                                        </div>
                                        <aside class="detail-agenda" aria-label="Month agenda">
                                            <div class="detail-agenda-head">
                                                <h3>Month agenda</h3>
                                                <span x-text="`${monthAllEntries(month.index).length} total`"></span>
                                            </div>
                                            <div class="detail-agenda-empty" x-show="monthAllEntries(month.index).length === 0">
                                                <p>Nothing scheduled in <span x-text="month.name"></span> yet. Click any day to add an entry.</p>
                                            </div>
                                            <div class="detail-agenda-list" x-show="monthAllEntries(month.index).length > 0">
                                                <template x-for="entry in monthAllEntries(month.index)" :key="entry.id">
                                                    <button
                                                        type="button"
                                                        class="detail-agenda-item"
                                                        :class="{ 'is-holiday': entry.kind === 'holiday' }"
                                                        :disabled="entry.kind === 'holiday'"
                                                        @click="entry.kind === 'event' && editEvent(entry)"
                                                        :aria-label="entry.kind === 'holiday' ? `${entry.title}, public holiday` : `Edit ${entry.title} on ${entry.date}`"
                                                    >
                                                        <span
                                                            class="agenda-bar"
                                                            :style="`background: ${entry.kind === 'holiday' ? entry.color : category(entry.categoryId).color}`"
                                                        ></span>
                                                        <div class="agenda-copy">
                                                            <div class="agenda-meta">
                                                                <span class="agenda-date" x-text="entry.date.slice(5)"></span>
                                                                <span class="agenda-tag" x-text="entry.kind === 'holiday' ? 'Holiday' : category(entry.categoryId).name"></span>
                                                            </div>
                                                            <strong x-text="entry.title"></strong>
                                                            <p x-show="entry.details" x-text="entry.details"></p>
                                                        </div>
                                                    </button>
                                                </template>
                                            </div>
                                        </aside>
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
                <p class="modal-date-kicker">Year metadata &amp; focus</p>
                <h1 id="plan-modal-title">Plan details</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('plan-dialog')" aria-label="Close plan dialog">×</button>
        </div>

        <div class="modal-sections">
            <div class="field-grid">
                <div>
                    <label class="control-label" for="year">Planner year</label>
                    <input id="year" class="field" type="number" x-model.number="state.year" @change="state.year = Math.min(2200, Math.max(1900, Number(state.year) || new Date().getFullYear())); state.holidayPreset && loadHolidays()" min="1900" max="2200" step="1" inputmode="numeric" aria-describedby="year-help">
                    <p id="year-help" class="helper-copy">Choose any calendar year from 1900 to 2200.</p>
                </div>
                <div>
                    <span class="control-label">Week starts</span>
                    <div class="segmented">
                        <button type="button" :class="{ active: state.weekStart === 'monday' }" @click="state.weekStart = 'monday'">Monday</button>
                        <button type="button" :class="{ active: state.weekStart === 'sunday' }" @click="state.weekStart = 'sunday'">Sunday</button>
                    </div>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="title">Planner title</label>
                    <input id="title" class="field" x-model="state.title" maxlength="120" placeholder="The year, intentionally arranged.">
                </div>
                <div>
                    <label class="control-label" for="owner">Owner / organization</label>
                    <input id="owner" class="field" x-model="state.owner" maxlength="120" placeholder="Your name or team">
                </div>
            </div>

            <div>
                <label class="control-label" for="subtitle">Subtitle</label>
                <input id="subtitle" class="field" x-model="state.subtitle" maxlength="180" placeholder="A clear view of what matters.">
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="vision">Yearly vision / focus</label>
                    <textarea id="vision" class="textarea-field" x-model="state.vision" maxlength="1200" placeholder="The one sentence you want to keep visible."></textarea>
                </div>
                <div>
                    <label class="control-label" for="description">Description</label>
                    <textarea id="description" class="textarea-field" x-model="state.description" maxlength="1200" placeholder="What this year is about..."></textarea>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="notes">General notes</label>
                    <textarea id="notes" class="textarea-field" x-model="state.notes" maxlength="4000" placeholder="Keep the useful details close."></textarea>
                </div>
                <div>
                    <label class="control-label" for="milestones">Key milestones</label>
                    <textarea id="milestones" class="textarea-field" x-model="state.milestones" maxlength="4000" placeholder="Dates and moments worth remembering."></textarea>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <button type="button" class="button button-soft" x-show="activeEvents.length === 0" @click="loadSampleData(); closeDialog('plan-dialog')">✨ Load sample milestones</button>
            <span x-show="activeEvents.length > 0" class="helper-copy" style="margin:0;">Changes save automatically to this browser.</span>
            <button type="button" class="button button-primary" @click="closeDialog('plan-dialog')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 2: ENTRIES, CATEGORIES & HOLIDAYS -->
    <dialog id="entries-dialog" class="planner-dialog planner-dialog--wide" closedby="any" aria-labelledby="entries-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker">Calendar data</p>
                <h1 id="entries-modal-title">Entries, categories &amp; holidays</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('entries-dialog')" aria-label="Close entries dialog">×</button>
        </div>

        <div class="entries-modal-grid">
            <div class="modal-card-box">
                <div class="section-head">
                    <label class="control-label" style="margin:0;">Categories &amp; legend</label>
                    <button type="button" class="mini-action" @click="addCategory">+ Add</button>
                </div>
                <div class="category-list">
                    <template x-for="category in state.categories" :key="category.id">
                        <div class="category-row">
                            <input type="color" x-model="category.color" :aria-label="`${category.name} color`">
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
                    <label class="control-label" for="holiday-preset">Public holiday overlay</label>
                    <select id="holiday-preset" class="select-field" x-model="state.holidayPreset" @change="loadHolidays()" :aria-busy="presetLoading">
                        <option value="">No overlay</option>
                        <template x-for="preset in holidayPresets" :key="preset.code">
                            <option :value="preset.code" x-text="`${preset.name} · ${preset.region}`"></option>
                        </template>
                    </select>
                    <p class="helper-copy" x-show="presetLoading" role="status">Loading read-only preset for <span x-text="state.year"></span>…</p>
                    <p class="helper-copy" x-show="!presetLoading && state.holidayPreset" x-text="`${state.holidays.length} holidays overlaid for ${state.year} (read-only).`"></p>
                </div>
            </div>

            <div class="modal-card-box">
                <div class="section-head">
                    <label class="control-label" style="margin:0;">Scheduled entries (<span x-text="filteredEvents.length"></span>)</label>
                    <button type="button" class="mini-action" @click="openDay(dateKey(state.year, new Date().getMonth() + 1, new Date().getDate()))">+ New entry</button>
                </div>

                <div class="entries-empty" x-show="filteredEvents.length === 0">
                    <p x-text="hasActiveFilter ? 'No entries match your current search or category filter.' : 'Click any day on the calendar to schedule an entry.'"></p>
                    <button type="button" class="button button-soft button-full" x-show="!hasActiveFilter" @click="loadSampleData(); closeDialog('entries-dialog')">✨ Load sample milestones</button>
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
            <button type="button" class="button button-soft" x-show="hasActiveFilter" @click="searchQuery = ''; activeCategoryFilter = ''">Clear filters</button>
            <span x-show="!hasActiveFilter" class="helper-copy" style="margin:0;">Select an entry to edit or remove it.</span>
            <button type="button" class="button button-primary" @click="closeDialog('entries-dialog')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 3: STYLE & PRINT (lighter backdrop so theme shifts show live behind it) -->
    <dialog id="style-dialog" class="planner-dialog planner-dialog--wide planner-dialog--live" closedby="any" aria-labelledby="style-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker">Appearance &amp; print layout</p>
                <h1 id="style-modal-title">Style &amp; workspace settings</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('style-dialog')" aria-label="Close style dialog">×</button>
        </div>

        <div class="modal-sections">
            <div>
                <label class="control-label">Visual theme</label>
                <div class="theme-list theme-list-grid">
                    <template x-for="theme in themes" :key="theme.slug">
                        <button type="button" class="theme-option" :class="{ active: state.theme === theme.slug }" @click="state.theme = theme.slug">
                            <span class="theme-swatch" :style="`background: linear-gradient(135deg, ${theme.css_variables.canvas} 0%, ${theme.css_variables.header} 52%, ${theme.preview_badge_color} 52%)`">
                                <span class="theme-swatch-aa" :style="`color: ${theme.css_variables.ink}; font-family: ${theme.css_variables.displayFont}`">Aa</span>
                            </span>
                            <span class="theme-option-copy">
                                <strong x-text="theme.name"></strong>
                                <small x-text="theme.description"></small>
                            </span>
                            <span class="theme-check" x-show="state.theme === theme.slug" aria-hidden="true">✓</span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="modal-card-box">
                <label class="control-label">Canvas &amp; PDF layout</label>
                <div class="segmented" style="grid-template-columns: repeat(3, 1fr); margin-bottom: .75rem;">
                    <button type="button" :class="{ active: state.layout === 'matrix' }" @click="setLayout('matrix')">Matrix</button>
                    <button type="button" :class="{ active: state.layout === 'quarterly' }" @click="setLayout('quarterly')">Quarterly</button>
                    <button type="button" :class="{ active: state.layout === 'monthly' }" @click="setLayout('monthly')">Monthly</button>
                </div>
                <div class="field-grid">
                    <div>
                        <label class="control-label sub" for="paper-size">Paper</label>
                        <select id="paper-size" class="select-field" x-model="state.paperSize">
                            <option value="A4">A4</option>
                            <option value="A3">A3</option>
                            <option value="Letter">Letter</option>
                        </select>
                    </div>
                    <div>
                        <label class="control-label sub" for="orientation">Orientation</label>
                        <select id="orientation" class="select-field" x-model="state.orientation">
                            <option value="landscape">Landscape</option>
                            <option value="portrait">Portrait</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;">PDF export matches your selected layout, theme, paper, and orientation.</span>
            <button type="button" class="button button-primary" @click="closeDialog('style-dialog')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 4: LOCAL BACKUP & RESET -->
    <dialog id="backup-dialog" class="planner-dialog" closedby="any" aria-labelledby="backup-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker">Local browser data</p>
                <h1 id="backup-modal-title">Local backup &amp; reset</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeDialog('backup-dialog')" aria-label="Close backup dialog">×</button>
        </div>

        <div class="modal-sections">
            <div class="modal-card-box">
                <label class="control-label">Backup, restore &amp; calendar export</label>
                <div class="backup-actions-row">
                    <button type="button" class="button button-soft" @click="downloadBackup">Download JSON</button>
                    <button type="button" class="button button-soft" @click="downloadCalendar">Export .ics</button>
                    <label class="button button-soft" for="restore-file" tabindex="0" @keydown.enter.prevent="$el.click()" @keydown.space.prevent="$el.click()">Restore JSON</label>
                </div>
                <p class="helper-copy" style="margin-top: 0;">Calendar export downloads an importable .ics file locally so you can import planned events and loaded holidays into Google Calendar, Apple Calendar, Outlook, or another compatible calendar.</p>
            </div>

            <div class="modal-card-box">
                <label class="control-label">Reset workspace</label>
                <button type="button" class="button button-danger button-full" @click="requestClearAll">Reset / clear all data</button>
                <p class="helper-copy">Your planner lives in this browser only. PDF export temporarily sends selected planner data to the server for rendering and does not retain it as planner content. Export a backup before clearing it.</p>
            </div>
        </div>

        <div class="modal-actions">
            <span class="helper-copy" style="margin:0;">Changes save automatically to this browser.</span>
            <button type="button" class="button button-primary" @click="closeDialog('backup-dialog')">Done</button>
        </div>
    </dialog>

    <!-- MODAL 5: DAY & EVENT INSPECTOR -->
    <dialog id="event-dialog" class="planner-dialog" closedby="any" aria-labelledby="event-modal-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker" x-text="formatReadableDate(selectedDayDate || eventDraft.date)"></p>
                <h1 id="event-modal-title" x-text="eventDraft.id ? 'Edit entry' : 'Plan this day'"></h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="closeEventDialog()" aria-label="Close dialog">×</button>
        </div>

        <div class="event-list" x-show="selectedDayDate && (dayAllEvents(selectedDayDate).length || dayHolidays(selectedDayDate).length)">
            <div class="event-list-head">
                <span class="control-label" style="margin: 0;">On this day</span>
                <button
                    type="button"
                    class="mini-action"
                    x-show="eventDraft.id"
                    @click="resetDraft(selectedDayDate)"
                >+ New entry</button>
            </div>
            <template x-for="event in dayAllEvents(selectedDayDate)" :key="event.id">
                <div class="event-list-item" :class="{ 'is-editing': eventDraft.id === event.id }">
                    <span class="event-list-dot" :style="`--event-color: ${category(event.categoryId).color}`"></span>
                    <span class="event-list-copy">
                        <strong x-text="event.title"></strong>
                        <small x-text="event.details || category(event.categoryId).name"></small>
                    </span>
                    <span class="button-row">
                        <button type="button" class="mini-pill" @click="editEvent(event)">Edit</button>
                        <button type="button" class="icon-button" @click="deleteEvent(event)" aria-label="Delete entry">×</button>
                    </span>
                </div>
            </template>
            <template x-for="holiday in dayHolidays(selectedDayDate)" :key="`${holiday.date}-${holiday.title}`">
                <div class="event-list-item is-holiday">
                    <span class="event-list-dot" :style="`--event-color: ${holiday.color}`"></span>
                    <span class="event-list-copy">
                        <strong x-text="holiday.title"></strong>
                        <small>Public holiday (read-only overlay)</small>
                    </span>
                </div>
            </template>
        </div>

        <form class="modal-form" @submit.prevent="saveEvent">
            <div>
                <label class="control-label" for="event-title">Title</label>
                <input
                    id="event-title"
                    class="field"
                    x-model="eventDraft.title"
                    maxlength="160"
                    placeholder="What needs a place in the year?"
                    autofocus
                >
            </div>

            <div>
                <span class="control-label">Category</span>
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
                            <span x-text="cat.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div class="field-grid">
                <div>
                    <label class="control-label" for="event-date">Start date</label>
                    <input id="event-date" class="field" type="date" x-model="eventDraft.date">
                </div>
                <div>
                    <div class="section-head" style="margin-bottom: .35rem;">
                        <label class="control-label" for="event-end-date" style="margin: 0;">End date</label>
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
                <label class="control-label" for="event-details">Details / note</label>
                <textarea id="event-details" class="textarea-field" x-model="eventDraft.details" maxlength="800" placeholder="A little context for later."></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="button button-ghost" @click="closeEventDialog()">Cancel</button>
                <div class="button-row">
                    <button type="button" class="button button-danger" x-show="eventDraft.id" @click="deleteEvent(eventDraft)">Delete</button>
                    <button type="submit" class="button button-primary" x-text="eventDraft.id ? 'Update entry' : 'Save entry'"></button>
                </div>
            </div>
        </form>
    </dialog>

    <!-- MODAL 6: CONFIRM CLEAR -->
    <dialog id="confirm-clear-dialog" class="planner-dialog planner-dialog--sm" closedby="any" aria-labelledby="confirm-clear-title">
        <div class="modal-header">
            <div>
                <p class="modal-date-kicker">Local browser data</p>
                <h1 id="confirm-clear-title">Reset planner?</h1>
            </div>
            <button type="button" class="icon-button dialog-close" @click="cancelClearAll()" aria-label="Close confirmation">×</button>
        </div>
        <p class="confirm-copy">This removes every locally stored entry, note, and custom category from this browser and restores the starter template. Download a JSON backup first if you want to keep your work.</p>
        <div class="modal-actions">
            <button type="button" class="button button-soft" autofocus @click="cancelClearAll()">Cancel</button>
            <button type="button" class="button button-danger" @click="confirmClearAll()">Clear everything</button>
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
