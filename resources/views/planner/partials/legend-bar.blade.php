<div class="legend" role="region" aria-label="Category filter legend">
    <div class="legend-items">
        <span class="legend-label" x-text="t('categoriesLabel')">Categories:</span>
        <template x-for="category in state.categories" :key="category.id">
            <button
                type="button"
                class="legend-pill"
                :class="{ active: activeCategoryFilter === category.id }"
                :aria-pressed="activeCategoryFilter === category.id"
                @click="toggleCategoryFilter(category.id)"
                :title="categoryName(category)"
            >
                <span class="legend-dot" :style="`--dot-color: ${category.color}`"></span>
                <span x-text="categoryName(category)"></span>
            </button>
        </template>
        <template x-if="state.holidayPreset">
            <span class="legend-pill static">
                <span class="legend-dot" style="--dot-color: #d78b58"></span>
                <span x-text="t('publicHolidays')">Public holidays</span>
            </span>
        </template>
    </div>
    <div class="legend-actions" x-show="hasActiveFilter">
        <button
            type="button"
            class="badge badge-filter"
            @click="searchQuery = ''; activeCategoryFilter = ''"
        >
            <span x-text="activeCategoryFilter ? t('filterPrefix', { name: categoryName(category(activeCategoryFilter)) }) : t('searchPrefix', { query: searchQuery })"></span>
            <span aria-hidden="true">×</span>
        </button>
        <button
            type="button"
            class="legend-clear"
            @click="searchQuery = ''; activeCategoryFilter = ''"
            x-text="t('showAll')"
        >Show all</button>
    </div>
</div>
