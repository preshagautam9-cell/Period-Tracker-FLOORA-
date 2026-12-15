<?php
/**
 * Floora – daily symptoms & mood logging.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);

$date = (string) query('date', today());
if (!valid_date_str($date)) {
    $date = today();
}
if ($date > today()) {
    $date = today();
}

$phase  = phase_for_date($userId, $date);
$log    = get_daily_log($userId, $date);
$moods  = mood_options();
$symptoms = symptom_options();

$selectedMood = $log ? (int) ($log['mood_id'] ?? 0) : 0;
$selectedSymptoms = $log ? $log['symptom_ids'] : [];
$energy = $log && $log['energy_level'] !== null ? (int) $log['energy_level'] : 3;
$pain   = $log && $log['pain_level'] !== null ? (int) $log['pain_level'] : 0;
$notes  = $log['notes'] ?? '';

$prev = add_days($date, -1);
$next = add_days($date, 1);
$canNext = $next <= today();

/* Recent check-ins */
$stmt = db()->prepare(
    'SELECT dl.log_date, dl.energy_level, dl.pain_level, m.name AS mood_name, m.icon AS mood_icon
     FROM daily_logs dl
     LEFT JOIN moods m ON m.id = dl.mood_id
     WHERE dl.user_id = ? AND dl.log_date <= ?
     ORDER BY dl.log_date DESC
     LIMIT 4'
);
$stmt->execute([$userId, today()]);
$recent = $stmt->fetchAll();

$phaseInfo = phase_meta($phase['phase']);
$cycleProgress = $phase['has_data'] ? (int) clamp_num(($phase['cycle_day'] / max(1, (int) $phase['cycle_length'])) * 100, 3, 100) : 0;

$page = 'symptoms';
$pageTitle = 'Symptoms & Mood';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="heart-pulse"></i> A gentle daily check-in</span>
        <h1 class="page-title">Symptoms &amp; Mood</h1>
        <p class="page-sub">Small notes add up. Track how you feel each day and Floora will surface the patterns in your insights.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="insights.php"><i data-lucide="bar-chart-3"></i> View insights</a>
        <a class="btn btn-primary btn-sm" href="symptoms.php?date=<?= e(today()) ?>"><i data-lucide="calendar-check"></i> Today</a>
    </div>
</div>

<div class="log-layout">
    <section class="card log-main">
        <div class="log-date-bar">
            <div class="date-nav">
                <a class="icon-btn" href="symptoms.php?date=<?= e($prev) ?>" aria-label="Previous day">
                    <i data-lucide="chevron-left"></i>
                </a>
                <div class="date-display">
                    <strong><?= e(date_fmt($date, 'D, M j')) ?></strong>
                    <span><?= e(relative_day_label($date)) ?></span>
                </div>
                <?php if ($canNext): ?>
                    <a class="icon-btn" href="symptoms.php?date=<?= e($next) ?>" aria-label="Next day">
                        <i data-lucide="chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="icon-btn is-disabled" aria-hidden="true"><i data-lucide="chevron-right"></i></span>
                <?php endif; ?>
            </div>

            <form class="date-jump" method="get" action="symptoms.php">
                <label for="dateJump">Jump to</label>
                <input class="input" type="date" name="date" id="dateJump" value="<?= e($date) ?>"
                       max="<?= e(today()) ?>" data-autosubmit>
            </form>
        </div>

        <form id="symptomForm" class="form-grid" method="post" action="actions/save_log.php"
              data-ajax-log data-date="<?= e($date) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="date" value="<?= e($date) ?>">

            <div class="log-section">
                <div class="log-section-head">
                    <div>
                        <h2>Mood</h2>
                        <p>Pick whichever feels closest today.</p>
                    </div>
                    <span class="pill pill-soft"><?= e($phaseInfo['name']) ?></span>
                </div>
                <div class="choice-grid">
                    <label class="choice">
                        <input type="radio" name="mood_id" value="0"<?= checked_attr($selectedMood, 0) ?>>
                        <span class="choice-emoji">🫧</span>
                        <span class="choice-label">No mood</span>
                        <span class="choice-check"><i data-lucide="check"></i></span>
                    </label>
                    <?php foreach ($moods as $mood): ?>
                        <label class="choice">
                            <input type="radio" name="mood_id" value="<?= (int) $mood['id'] ?>"<?= checked_attr($selectedMood, (int) $mood['id']) ?>>
                            <span class="choice-emoji"><?= e($mood['icon']) ?></span>
                            <span class="choice-label"><?= e($mood['name']) ?></span>
                            <span class="choice-check"><i data-lucide="check"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="log-section">
                <div class="log-section-head">
                    <div>
                        <h2>Symptoms</h2>
                        <p>Select everything you noticed.</p>
                    </div>
                    <span class="field-hint">Optional</span>
                </div>
                <div class="choice-grid">
                    <?php foreach ($symptoms as $symptom): ?>
                        <label class="choice">
                            <input type="checkbox" name="symptoms[]" value="<?= (int) $symptom['id'] ?>"<?= in_array((int) $symptom['id'], $selectedSymptoms, true) ? ' checked' : '' ?>>
                            <span class="choice-emoji"><?= e($symptom['icon']) ?></span>
                            <span class="choice-label"><?= e($symptom['name']) ?></span>
                            <span class="choice-check"><i data-lucide="check"></i></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="log-section">
                <div class="log-section-head">
                    <div>
                        <h2>Energy &amp; pain</h2>
                        <p>Slide to match how your body feels.</p>
                    </div>
                </div>
                <div class="form-grid two">
                    <label class="range-field">
                        <span class="range-head">
                            <span class="range-name">Energy level</span>
                            <span class="range-value">Okay</span>
                        </span>
                        <input class="range" type="range" name="energy" min="1" max="5" step="1" value="<?= $energy ?>"
                               data-labels="Drained|Low|Okay|Good|Energised">
                        <span class="range-labels"><span>Drained</span><span>Energised</span></span>
                    </label>

                    <label class="range-field">
                        <span class="range-head">
                            <span class="range-name">Pain level</span>
                            <span class="range-value">None</span>
                        </span>
                        <input class="range" type="range" name="pain" min="0" max="5" step="1" value="<?= $pain ?>"
                               data-labels="None|Mild|Noticeable|Moderate|Strong|Severe">
                        <span class="range-labels"><span>None</span><span>Severe</span></span>
                    </label>
                </div>
            </div>

            <div class="log-section">
                <div class="log-section-head">
                    <div>
                        <h2>Notes</h2>
                        <p>Anything you want to remember about today.</p>
                    </div>
                </div>
                <div class="notes-field">
                    <textarea class="textarea" name="notes" rows="3" maxlength="2000"
                              placeholder="A sentence or two — how your body and mind felt, what helped…"><?= e($notes) ?></textarea>
                    <span class="notes-count" id="notesCount">0/2000</span>
                </div>
            </div>

            <div class="save-bar">
                <span class="save-hint" id="saveHint">
                    <i data-lucide="shield-check"></i>
                    <?= $log ? 'Saved check-in — edits are welcome.' : 'Only you can see this.' ?>
                </span>
                <button type="submit" class="btn btn-primary">
                    <span class="spinner"></span>
                    <span class="btn-label"><?= $log ? 'Update check-in' : 'Save check-in' ?></span>
                    <i data-lucide="check"></i>
                </button>
            </div>
        </form>
    </section>

    <aside class="log-side">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Cycle context</h2>
                    <p class="card-sub"><?= e(date_fmt($date, 'l, M j')) ?></p>
                </div>
                <span class="pill" style="background: <?= e($phase['phase_soft']) ?>; color: <?= e($phase['phase_color']) ?>"><?= e($phase['phase_label']) ?></span>
            </div>

            <?php if ($phase['has_data']): ?>
                <div class="side-cycle">
                    <span class="icon-tile" style="background: <?= e($phase['phase_soft']) ?>; color: <?= e($phase['phase_color']) ?>">
                        <i data-lucide="<?= e($phaseInfo['icon']) ?>"></i>
                    </span>
                    <div>
                        <strong>Cycle day <?= (int) $phase['cycle_day'] ?></strong>
                        <span><?= e($phaseInfo['tagline']) ?></span>
                    </div>
                </div>
                <div class="side-progress"><span style="width: <?= $cycleProgress ?>%"></span></div>
                <div class="side-meta">
                    <span>Day <?= (int) $phase['cycle_day'] ?></span>
                    <span><?= (int) $phase['cycle_length'] ?>-day cycle</span>
                </div>

                <?php if ($phase['is_actual_period']): ?>
                    <div class="soft-banner pink mt-2">
                        <i data-lucide="droplet"></i>
                        <span>You're on your period. Warmth, rest and hydration can help — be gentle with yourself.</span>
                    </div>
                <?php elseif ($phase['is_ovulation']): ?>
                    <div class="soft-banner mt-2">
                        <i data-lucide="sun"></i>
                        <span>Estimated ovulation day. This is a prediction, not a reliable indicator for contraception.</span>
                    </div>
                <?php elseif ($phase['is_fertile']): ?>
                    <div class="soft-banner mt-2">
                        <i data-lucide="leaf"></i>
                        <span>You're in the estimated fertile window, which runs from <?= e(date_fmt($phase['fertile_start'], 'M j')) ?> to <?= e(date_fmt($phase['fertile_end'], 'M j')) ?>.</span>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon"><i data-lucide="sparkles"></i></span>
                    <p class="empty-text">Log your first period and Floora will place each day in your cycle here.</p>
                    <a class="btn btn-soft btn-sm" href="tracking.php">Log a period</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Little reminders</h2>
                    <p class="card-sub">Small things that help.</p>
                </div>
                <span class="icon-tile tone-cream"><i data-lucide="sparkles"></i></span>
            </div>
            <ul class="tip-list">
                <li><i data-lucide="check"></i> A 30-second check-in is enough — consistency beats detail.</li>
                <li><i data-lucide="check"></i> Note sleep, stress and food when you can; patterns hide there.</li>
                <li><i data-lucide="check"></i> Logging outside your period is just as useful for predictions.</li>
                <li><i data-lucide="check"></i> Only you can see these notes. Export or delete them any time.</li>
            </ul>
        </section>

        <?php if ($recent): ?>
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Recent check-ins</h2>
                    <p class="card-sub">Your last few logged days.</p>
                </div>
                <a class="card-link" href="calendar.php"><i data-lucide="calendar-days"></i> Calendar</a>
            </div>
            <ul class="recent-list">
                <?php foreach ($recent as $item): ?>
                    <li class="recent-item">
                        <span class="recent-emoji"><?= e($item['mood_icon'] ?: '🌿') ?></span>
                        <span class="recent-info">
                            <strong><?= e($item['mood_name'] ?: 'No mood logged') ?></strong>
                            <span><?= e(date_fmt($item['log_date'], 'D, M j')) ?> · Energy <?= $item['energy_level'] !== null ? (int) $item['energy_level'] : '—' ?>/5</span>
                        </span>
                        <a class="card-link" href="symptoms.php?date=<?= e($item['log_date']) ?>"><i data-lucide="chevron-right"></i></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>
    </aside>
</div>

<?php
$pageScripts = ['assets/js/symptoms.js'];
require __DIR__ . '/includes/footer.php';
?>
