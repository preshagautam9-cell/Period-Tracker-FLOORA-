<?php
/**
 * Floora – shared "log this day" modal (used by the calendar).
 * Expects $moods and $symptoms to be available.
 */
declare(strict_types=1);

$moods    = $moods ?? mood_options();
$symptoms = $symptoms ?? symptom_options();
?>
<div class="modal" id="dayModal" hidden>
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-card day-modal" role="dialog" aria-modal="true" aria-labelledby="dayTitle">
        <button type="button" class="modal-x" data-close-modal aria-label="Close"><i data-lucide="x"></i></button>

        <div class="day-modal-head">
            <div>
                <span class="eyebrow"><i data-lucide="calendar-heart"></i> <span id="dayRelative">Daily check-in</span></span>
                <h3 id="dayTitle">Loading…</h3>
                <div class="day-badges">
                    <span class="pill" id="dayPhaseBadge">…</span>
                </div>
            </div>
        </div>

        <div class="day-summary" id="daySummary"></div>

        <div class="modal-loading" id="dayLoading">
            <div class="skeleton"></div>
            <div class="skeleton"></div>
            <div class="skeleton"></div>
        </div>

        <div class="soft-banner day-future" id="dayFuture" hidden>
            <i data-lucide="calendar-clock"></i>
            <span>This day hasn't arrived yet. You can log your mood and symptoms once the day is here.</span>
        </div>

        <form class="modal-form day-form" id="dayForm" action="actions/save_log.php" method="post" data-ajax-log hidden>
            <?= csrf_field() ?>
            <input type="hidden" name="date" id="dayDate" value="">

            <div class="modal-section">
                <span class="modal-section-title">How was your mood?</span>
                <div class="choice-grid compact">
                    <label class="choice compact">
                        <input type="radio" name="mood_id" value="0" checked>
                        <span class="choice-emoji">🫧</span>
                        <span class="choice-label">No mood</span>
                        <span class="choice-check"><i data-lucide="check"></i></span>
                    </label>
                    <?php foreach ($moods as $mood): ?>
                        <label class="choice compact">
                            <input type="radio" name="mood_id" value="<?= (int) $mood['id'] ?>">
                            <span class="choice-emoji"><?= e($mood['icon']) ?></span>
                            <span class="choice-label"><?= e($mood['name']) ?></span>
                            <span class="choice-check"><i data-lucide="check"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="modal-section">
                <span class="modal-section-title">Any symptoms?</span>
                <div class="choice-grid compact">
                    <?php foreach ($symptoms as $symptom): ?>
                        <label class="choice compact">
                            <input type="checkbox" name="symptoms[]" value="<?= (int) $symptom['id'] ?>">
                            <span class="choice-emoji"><?= e($symptom['icon']) ?></span>
                            <span class="choice-label"><?= e($symptom['name']) ?></span>
                            <span class="choice-check"><i data-lucide="check"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-grid two modal-section">
                <label class="range-field">
                    <span class="range-head">
                        <span class="range-name">Energy</span>
                        <span class="range-value">Okay</span>
                    </span>
                    <input class="range" type="range" name="energy" min="1" max="5" step="1" value="3"
                           data-labels="Drained|Low|Okay|Good|Energised">
                    <span class="range-labels"><span>Drained</span><span>Energised</span></span>
                </label>

                <label class="range-field">
                    <span class="range-head">
                        <span class="range-name">Pain</span>
                        <span class="range-value">None</span>
                    </span>
                    <input class="range" type="range" name="pain" min="0" max="5" step="1" value="0"
                           data-labels="None|Mild|Noticeable|Moderate|Strong|Severe">
                    <span class="range-labels"><span>None</span><span>Severe</span></span>
                </label>
            </div>

            <label class="field modal-section" for="dayNotes">
                <span class="field-label">Notes <span class="text-muted">(optional)</span></span>
                <textarea class="textarea" name="notes" id="dayNotes" rows="3" maxlength="2000"
                          placeholder="Anything you want to remember about today…"></textarea>
            </label>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary" id="daySaveBtn">
                    <span class="spinner"></span>
                    <span class="btn-label">Save check-in</span>
                    <i data-lucide="check"></i>
                </button>
            </div>
        </form>
    </div>
</div>
