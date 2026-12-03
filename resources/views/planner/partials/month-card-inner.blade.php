<div class="weekdays">
    <template x-for="(weekday, colIdx) in weekdays()" :key="weekday">
        <span :class="{ 'is-weekend-col': isWeekendCol(colIdx) }" x-text="weekday"></span>
    </template>
</div>
<div class="days">
    <template x-for="(item, index) in month.days" :key="`${month.index}-${index}`">
        <div
            class="day-cell"
            role="gridcell"
            :tabindex="item ? 0 : -1"
            :class="{
                empty: !item,
                'is-weekend': item && item.isWeekend,
                today: item && isToday(item.date),
                'today-pulse': item && isToday(item.date) && todayPulse,
                'is-christmas-eve': isChristmas && item && isChristmasEve(item.date),
                'is-christmas-day': isChristmas && item && isChristmasDay(item.date),
                'is-new-years-eve': isChristmas && item && isNewYearsEve(item.date),
                'has-entries': item && (dayAllEvents(item.date).length + dayHolidays(item.date).length) > 0
            }"
            :style="cellStyle(item)"
            :aria-label="item ? `Open ${formatReadableDate(item.date)}` : 'Empty calendar cell'"
            @click="item && openDay(item.date)"
            @keydown.enter.prevent="item && openDay(item.date)"
            @keydown.space.prevent="item && openDay(item.date)"
        >
            <template x-if="item">
                <div class="day-cell-inner">
                    <div class="day-cell-top">
                        <button
                            type="button"
                            class="day-trigger"
                            @click.stop="openDay(item.date)"
                            :aria-label="`Open ${item.date}`"
                        >
                            <span class="day-number" x-text="item.day"></span>
                        </button>
                        <span class="day-meta-right">
                            <span class="xmas-star" x-show="isChristmas && isChristmasDay(item.date)" aria-hidden="true">★</span>
                            <span class="xmas-eve-spark" x-show="isChristmas && isChristmasEve(item.date)" aria-hidden="true">✦</span>
                            <span class="nye-spark" x-show="isChristmas && isNewYearsEve(item.date)" aria-hidden="true">✧</span>
                            <span class="week-number" x-show="month.weekNumbers[index]" x-text="`W${month.weekNumbers[index]}`"></span>
                            <span class="day-add-hint" aria-hidden="true">+</span>
                        </span>
                    </div>
                    <div class="event-stack">
                        <template x-for="event in dayEvents(item.date)" :key="event.id">
                            <button
                                type="button"
                                class="event-chip"
                                :class="{
                                    'is-dimmed': hasActiveFilter && !eventMatchesFilter(event),
                                    'is-highlighted': hasActiveFilter && eventMatchesFilter(event)
                                }"
                                :data-span="spanKind(event, item.date)"
                                :style="`--event-color: ${category(event.categoryId).color}`"
                                :title="event.details ? `${event.title} — ${event.details}` : event.title"
                                @click.stop="editEvent(event)"
                            >
                                <span class="event-chip-text" x-text="event.title"></span>
                            </button>
                        </template>
                        <template x-for="holiday in dayHolidays(item.date).slice(0, Math.max(0, 3 - dayEvents(item.date).length))" :key="`${holiday.date}-${holiday.title}`">
                            <span
                                class="event-chip holiday"
                                :class="{ 'is-dimmed': hasActiveFilter && !holidayMatchesFilter(holiday) }"
                                :style="`--event-color: ${holiday.color}`"
                                :title="holidayTitle(holiday.title)"
                                x-text="holidayTitle(holiday.title)"
                            ></span>
                        </template>
                        <span
                            class="more-events"
                            x-show="(dayAllEvents(item.date).length + dayHolidays(item.date).length) > 3"
                            x-text="t('moreCount', { count: (dayAllEvents(item.date).length + dayHolidays(item.date).length) - 3 })"
                        ></span>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
