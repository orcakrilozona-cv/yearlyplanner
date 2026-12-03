<div class="notes-strip">
    <button type="button" class="notes-card notes-card-btn" @click="openPlanField('vision')" title="Click to edit Yearly focus">
        <span class="notes-card-head">
            <span class="notes-title-wrap">
                <span class="notes-icon" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
                </span>
                <h3>Yearly focus</h3>
            </span>
            <span class="notes-edit-hint" aria-hidden="true">✎</span>
        </span>
        <p :class="{ 'empty-copy': !state.vision }" x-text="state.vision || 'Add a focus statement in Plan.'"></p>
    </button>
    <button type="button" class="notes-card notes-card-btn" @click="openPlanField('notes')" title="Click to edit General notes">
        <span class="notes-card-head">
            <span class="notes-title-wrap">
                <span class="notes-icon" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                </span>
                <h3>General notes</h3>
            </span>
            <span class="notes-edit-hint" aria-hidden="true">✎</span>
        </span>
        <p :class="{ 'empty-copy': !state.notes }" x-text="state.notes || 'Leave yourself room for the useful details.'"></p>
    </button>
    <button type="button" class="notes-card notes-card-btn" @click="openPlanField('milestones')" title="Click to edit Key milestones">
        <span class="notes-card-head">
            <span class="notes-title-wrap">
                <span class="notes-icon" aria-hidden="true">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                </span>
                <h3>Key milestones</h3>
            </span>
            <span class="notes-edit-hint" aria-hidden="true">✎</span>
        </span>
        <p :class="{ 'empty-copy': !state.milestones }" x-text="state.milestones || 'Mark the moments you want to move toward.'"></p>
    </button>
</div>
<div class="legend" aria-label="Category filter legend">
    <span class="legend-label">Categories:</span>
    <template x-for="category in state.categories" :key="category.id">
        <button
            type="button"
            class="legend-pill"
            :class="{ active: activeCategoryFilter === category.id }"
            @click="toggleCategoryFilter(category.id)"
            :title="activeCategoryFilter === category.id ? 'Clear category filter' : `Filter by ${category.name}`"
        >
            <span class="legend-dot" :style="`--dot-color: ${category.color}`"></span>
            <span x-text="category.name"></span>
        </button>
    </template>
    <template x-if="state.holidayPreset">
        <span class="legend-pill static">
            <span class="legend-dot" style="--dot-color: #d78b58"></span>
            <span>Public holidays</span>
        </span>
    </template>
    <button
        type="button"
        class="legend-clear"
        x-show="activeCategoryFilter"
        @click="activeCategoryFilter = ''"
    >Show all</button>
</div>
