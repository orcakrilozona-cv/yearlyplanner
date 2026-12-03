<article
    class="month-card"
    :class="{ 'is-current-month': isCurrentMonth(month.index), 'is-december': month.index === 11 }"
    :data-season="monthSeason(month.index)"
    :id="`month-card-${month.index}`"
>
    <header class="month-card-header">
        <div class="month-card-title">
            <span class="season-emblem" aria-hidden="true">
                <template x-if="monthSeason(month.index) === 'winter'">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/><line x1="19.07" y1="4.93" x2="4.93" y2="19.07"/></svg>
                </template>
                <template x-if="monthSeason(month.index) === 'spring'">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-9"/><path d="M12 13c-4.5 0-8-3.5-8-8 4.5 0 8 3.5 8 8z"/><path d="M12 13c4.5 0 8-3.5 8-8-4.5 0-8 3.5-8 8z"/></svg>
                </template>
                <template x-if="monthSeason(month.index) === 'summer'">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </template>
                <template x-if="monthSeason(month.index) === 'autumn'">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                </template>
            </span>
            <h3 x-text="month.name"></h3>
        </div>
        <div class="month-card-badges">
            <span class="december-star-badge" x-show="isChristmas && month.index === 11" aria-hidden="true">★</span>
            <span class="month-now-pill" x-show="isCurrentMonth(month.index)" x-text="t('nowPill')">Now</span>
            <button
                type="button"
                class="month-count"
                x-show="monthEntryCount(month.index) > 0"
                @click="openDay(dateKey(state.year, month.index + 1, 1))"
                x-text="`${monthEntryCount(month.index)}`"
                :title="t('scheduledCount', { count: monthEntryCount(month.index) })"
                :aria-label="`${month.name}: ${t('scheduledCount', { count: monthEntryCount(month.index) })}`"
            ></button>
            <span class="month-index" x-text="String(month.index + 1).padStart(2, '0')"></span>
        </div>
    </header>
    @include('planner.partials.month-card-inner')
</article>
