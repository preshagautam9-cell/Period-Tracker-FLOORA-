<?php
/**
 * Floora – cycle tracking (period records).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);

$editId = (int) query('edit', 0);
$editing = null;
foreach ($stats['periods'] as $period) {
    if ((int) $period['id'] === $editId) {
        $editing = $period;
        break;
    }
}

$formStart = $editing['start_date'] ?? '';
$formEnd   = $editing['end_date'] ?? '';
$formFlow  = $editing['flow'] ?? 'medium';
$formNotes = $editing['notes'] ?? '';

$upcoming = array_slice(predicted_periods($stats, 3), 0, 3);
$periods  = array_reverse($stats['periods']);

$page = 'tracking';
$pageTitle = 'Cycle Tracking';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="flower-2"></i> Your records, your rhythm</span>
        <h1 class="page-title">Cycle Tracking</h1>
        <p class="page-sub">Log each period as it arrives. Floora uses your own history to calculate cycle length and estimate what's next.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="history.php"><i data-lucide="history"></i> Full history</a>
        <?php if ($editing): ?>
            <a class="btn btn-primary btn-sm" href="tracking.php"><i data-lucide="plus"></i> New record</a>
        <?php endif; ?>
    </div>
</div>

<div class="tracking-grid">
    <section class="card form-card">
        <div class="card-head">
            <div>
                <h2 class="card-title"><?= $editing ? 'Edit period record' : 'Log a period' ?></h2>
                <p class="card-sub"><?= $editing ? 'Update the dates, flow or notes for this record.' : 'Start with the first day of bleeding. You can add the end date later.' ?></p>
            </div>
            <span class="icon-tile tone-pink"><i data-lucide="droplet"></i></span>
        </div>

        <form class="form-grid" method="post" action="actions/period_save.php">
            <?= csrf_field() ?>
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
            <?php endif; ?>

            <div class="form-grid two">
                <label class="field" for="startDate">
                    <span class="field-label">Period start</span>
                    <input class="input" type="date" name="start_date" id="startDate"
                           value="<?= e($formStart) ?>" max="<?= e(today()) ?>" required>
                </label>

                <label class="field" for="endDate">
                    <span class="field-label">Period end <span class="text-muted">(optional)</span></span>
                    <input class="input" type="date" name="end_date" id="endDate"
                           value="<?= e($formEnd) ?>" max="<?= e(today()) ?>">
                </label>
            </div>

            <fieldset class="field">
                <legend class="field-label">Flow intensity</legend>
                <div class="segmented">
                    <?php foreach (['light' => 'Light', 'medium' => 'Medium', 'heavy' => 'Heavy'] as $value => $label): ?>
                        <label class="segment">
                            <input type="radio" name="flow" value="<?= e($value) ?>"<?= checked_attr($formFlow, $value) ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <label class="field" for="periodNotes">
                <span class="field-label">Notes <span class="text-muted">(optional)</span></span>
                <textarea class="textarea" name="notes" id="periodNotes" rows="2" maxlength="255"
                          placeholder="Cramps, clots, anything worth remembering…"><?= e($formNotes) ?></textarea>
            </label>

            <div class="soft-banner">
                <i data-lucide="info"></i>
                <span>Predictions are estimates based on your average cycle and can shift with stress, travel or illness. They are not medical advice.</span>
            </div>

            <div class="form-actions between">
                <?php if ($editing): ?>
                    <a class="btn btn-ghost btn-sm" href="tracking.php">Cancel edit</a>
                <?php else: ?>
                    <span class="field-hint">Your data is private to you.</span>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">
                    <span class="spinner"></span>
                    <span class="btn-label"><?= $editing ? 'Save changes' : 'Save period' ?></span>
                    <i data-lucide="check"></i>
                </button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Your period records</h2>
                <p class="card-sub"><?= (int) $stats['cycle_count'] ?> logged <?= e(plural((int) $stats['cycle_count'], 'period')) ?><?= $stats['shortest_cycle'] ? ' · cycles range ' . (int) $stats['shortest_cycle'] . '–' . (int) $stats['longest_cycle'] . ' days' : '' ?>.</p>
            </div>
            <span class="pill pill-soft"><?= e($stats['regularity']['label']) ?></span>
        </div>

        <?php if ($periods): ?>
            <ul class="period-list">
                <?php foreach (array_slice($periods, 0, 8) as $period): ?>
                    <li class="period-item">
                        <span class="period-date">
                            <strong><?= e(date_fmt($period['start_date'], 'j')) ?></strong>
                            <span><?= e(date_fmt($period['start_date'], 'M')) ?></span>
                        </span>
                        <span class="period-info">
                            <strong><?= e(date_fmt($period['start_date'], 'l, M j, Y')) ?></strong>
                            <span>
                                <?php if ($period['end_date']): ?>
                                    <?= e(date_fmt($period['end_date'], 'M j')) ?> · <?= (int) $period['duration'] ?> days
                                <?php else: ?>
                                    End date not set
                                <?php endif; ?>
                                · <span class="flow-badge <?= e($period['flow']) ?>"><?= e(ucfirst($period['flow'])) ?></span>
                                <?php if ($period['cycle_length']): ?>
                                    · <?= (int) $period['cycle_length'] ?>-day cycle
                                <?php endif; ?>
                            </span>
                        </span>
                        <span class="period-actions">
                            <a class="icon-btn" href="tracking.php?edit=<?= (int) $period['id'] ?>" aria-label="Edit period">
                                <i data-lucide="pencil"></i>
                            </a>
                            <form method="post" action="actions/period_delete.php"
                                  data-confirm="Delete the period starting <?= e(date_fmt($period['start_date'], 'M j, Y')) ?>? This can't be undone.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $period['id'] ?>">
                                <button type="submit" class="icon-btn danger" aria-label="Delete period">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if (count($periods) > 8): ?>
                <div class="form-actions between">
                    <span class="field-hint">Showing your 8 most recent records.</span>
                    <a class="btn btn-ghost btn-sm" href="history.php">See all <i data-lucide="arrow-right"></i></a>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><i data-lucide="droplet"></i></span>
                <p class="empty-title">No periods logged yet</p>
                <p class="empty-text">Add your most recent period start date and Floora will begin mapping your cycle straight away.</p>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($upcoming): ?>
<section class="card mt-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Next estimated periods</h2>
            <p class="card-sub">Based on your average <?= (int) $stats['avg_cycle'] ?>-day cycle. Estimates only.</p>
        </div>
        <span class="pill pill-pink"><i data-lucide="sparkles"></i> Prediction</span>
    </div>

    <div class="prediction-grid">
        <?php foreach ($upcoming as $index => $prediction): ?>
            <div class="prediction-card">
                <span class="upcoming-label"><?= $index === 0 ? 'Next expected' : ordinal($index + 1) . ' cycle' ?></span>
                <strong><?= e(date_fmt($prediction['start'], 'M j')) ?></strong>
                <span><?= e(date_fmt($prediction['start'], 'D')) ?> – <?= e(date_fmt($prediction['end'], 'M j')) ?> · in <?= max(0, days_between(today(), $prediction['start'])) ?> days</span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
