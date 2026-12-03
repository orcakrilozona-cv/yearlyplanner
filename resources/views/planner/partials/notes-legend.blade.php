<section class="notes-section" aria-label="Yearly strategy and notes">
    <div class="notes-flourish" aria-hidden="true">
        <span class="flourish-line"></span>
        <span class="flourish-emblem" x-text="isChristmas ? '❄ ★ ❄' : (state.theme === 'cybernetic-dark-hud' ? '◇ // ◇' : '❖')"></span>
        <span class="flourish-line"></span>
    </div>
    <div class="notes-strip">
        <button type="button" class="notes-card notes-card-btn" @click="openPlanField('vision')" :title="t('yearlyFocus')">
            <span class="notes-card-head">
                <span class="notes-title-wrap">
                    <span class="notes-icon" aria-hidden="true">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>
                    </span>
                    <h3 x-text="t('yearlyFocus')">Yearly focus</h3>
                </span>
                <span class="notes-edit-hint" aria-hidden="true">✎</span>
            </span>
            <p :class="{ 'empty-copy': !state.vision }" x-text="state.vision || t('yearlyFocusEmpty')"></p>
        </button>
        <button type="button" class="notes-card notes-card-btn" @click="openPlanField('notes')" :title="t('generalNotes')">
            <span class="notes-card-head">
                <span class="notes-title-wrap">
                    <span class="notes-icon" aria-hidden="true">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <h3 x-text="t('generalNotes')">General notes</h3>
                </span>
                <span class="notes-edit-hint" aria-hidden="true">✎</span>
            </span>
            <p :class="{ 'empty-copy': !state.notes }" x-text="state.notes || t('generalNotesEmpty')"></p>
        </button>
        <button type="button" class="notes-card notes-card-btn" @click="openPlanField('milestones')" :title="t('keyMilestones')">
            <span class="notes-card-head">
                <span class="notes-title-wrap">
                    <span class="notes-icon" aria-hidden="true">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                    </span>
                    <h3 x-text="t('keyMilestones')">Key milestones</h3>
                </span>
                <span class="notes-edit-hint" aria-hidden="true">✎</span>
            </span>
            <p :class="{ 'empty-copy': !state.milestones }" x-text="state.milestones || t('keyMilestonesEmpty')"></p>
        </button>
    </div>
</section>
