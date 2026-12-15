<?php
/**
 * Floora – monthly calendar.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);
$moods  = mood_options();

$month = (string) query('month', date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$first = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
if (!$first || (int) $first->format('Y') < 1970 || (int) $first->format('Y') > 2200) {
    $month = date('Y-m');
    $first = new DateTimeImmutable($month . '-01');
}

$daysInMonth = (int) $first->format('t');
$offset      = (int) $first->format('N') - 1; // Monday-first grid
$gridStart   = $first->modify('-' . $offset . ' days');
$gridEnd     = $gridStart->modify('+41 days');

$prevMonth = $first->modify('-1 month')->format('Y-m');
$nextMonth = $first->modify('+1 month')->format('Y-m');
$isCurrentMonth = $month === date('Y-m');

$logs = logs_between($userId, $gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d'));

/* Month summary */
$monthPeriodDays = 0;
$monthLogged = 0;
for ($d = 1; $d <= $daysInMonth; $d++) {
    $date = $month . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
    if (find_period_for_date($stats['periods'], $date)) {
        $monthPeriodDays++;
    }
    if (isset($logs[$date])) {
        $monthLogged++;
    }
}

$upcoming = array_slice(predicted_periods($stats, 4), 0, 3);
$today = today();

$page = 'calendar';
$pageTitle = 'My Calendar';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="calendar-days"></i> Your month at a glance</span>
        <h1 class="page-title">My Calendar</h1>
        <p class="page-sub">Period days in pink, predicted days softly outlined, and your fertile window in lavender. Tap any day to log how you felt.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="symptoms.php?date=<?= e($today) ?>"><i data-lucide="plus"></i> Log today</a>
        <a class="btn btn-primary btn-sm" href="tracking.php"><i data-lucide="droplet"></i> Log a period</a>
    </div>
</div>

<div class="calendar-layout">
    <section class="card calendar-card">
        <div class="calendar-head">
            <div class="calendar-nav">
                <a class="icon-btn" href="calendar.php?month=<?= e($prevMonth) ?>" aria-label="Previous month">
                    <i data-lucide="chevron-left"></i>
                </a>
                <a class="icon-btn" href="calendar.php?month=<?= e($nextMonth) ?>" aria-label="Next month">
                    <i data-lucide="chevron-right"></i>
                </a>
            </div>

            <div class="calendar-title-wrap">
                <h2 class="calendar-title"><?= e(month_title($month)) ?></h2>
                <?php if ($isCurrentMonth): ?>
                    <span class="pill pill-soft">This month</span>
                <?php endif; ?>
            </div>

            <div class="calendar-tools">
                <a class="btn btn-ghost btn-sm" href="calendar.php?month=<?= e(date('Y-m')) ?>">Today</a>
            </div>
        </div>

        <div class="calendar-legend">
            <span><i class="legend-swatch swatch-period"></i>Period</span>
            <span><i class="legend-swatch swatch-predicted"></i>Predicted</span>
            <span><i class="legend-swatch swatch-fertile"></i>Fertile</span>
            <span><i class="legend-swatch swatch-ovulation"></i>Ovulation</span>
            <span><i class="legend-swatch swatch-logged"></i>Logged day</span>
        </div>

        <div class="calendar-grid" role="grid" aria-label="<?= e(month_title($month)) ?> calendar">
            <?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dow): ?>
                <div class="cal-dow" role="columnheader"><?= $dow ?></div>
            <?php endforeach; ?>

            <?php for ($i = 0; $i < 42; $i++): ?>
                <?php
                $cellDate = $gridStart->modify("+$i days")->format('Y-m-d');
                $inMonth  = $cellDate >= $month . '-01' && $cellDate <= $month . '-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT);
                $phase    = phase_for_date($userId, $cellDate);
                $log      = $logs[$cellDate] ?? null;

                $classes = ['cal-cell'];
                if (!$inMonth) {
                    $classes[] = 'is-outside';
                }
                if ($phase['is_actual_period']) {
                    $classes[] = 'is-period';
                } elseif ($phase['is_predicted_period']) {
                    $classes[] = 'is-predicted';
                } elseif ($phase['is_ovulation']) {
                    $classes[] = 'is-ovulation';
                } elseif ($phase['is_fertile']) {
                    $classes[] = 'is-fertile';
                }
                if ($cellDate === $today) {
                    $classes[] = 'is-today';
                }
                ?>
                <button type="button"
                        class="<?= e(implode(' ', $classes)) ?>"
                        data-date="<?= e($cellDate) ?>"
                        role="gridcell"
                        aria-label="<?= e(date_fmt($cellDate, 'l, F j, Y')) ?><?= $phase['is_actual_period'] ? ', period day' : '' ?>">
                    <span class="cal-day"><?= (int) date('j', strtotime($cellDate)) ?></span>
                    <span class="cal-flags">
                        <?php if ($log): ?><span class="cal-dot logged" title="Logged"></span><?php endif; ?>
                        <?php if ($phase['is_ovulation']): ?><span class="cal-dot ovu" title="Estimated ovulation"></span><?php endif; ?>
                        <?php if ($log && !empty($log['mood_icon'])): ?><span class="cal-mood"><?= e($log['mood_icon']) ?></span><?php endif; ?>
                    </span>
                </button>
            <?php endfor; ?>
        </div>

        <p class="calendar-note">
            <i data-lucide="info"></i>
            Predicted and fertile days are estimates based on your logged cycles, not medical or contraceptive advice.
        </p>
    </section>

    <aside class="cal-side">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">This month</h2>
                    <p class="card-sub"><?= e($first->format('F Y')) ?></p>
                </div>
                <span class="icon-tile tone-teal"><i data-lucide="calendar-check"></i></span>
            </div>
            <ul class="summary-list">
                <li class="summary-row">
                    <span><i data-lucide="droplet"></i> Period days</span>
                    <strong><?= $monthPeriodDays ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="notebook-pen"></i> Days logged</span>
                    <strong><?= $monthLogged ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="repeat"></i> Average cycle</span>
                    <strong><?= (int) $stats['cycle_count'] > 0 ? (int) $stats['avg_cycle'] . 'd' : '—' ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="hourglass"></i> Average period</span>
                    <strong><?= (int) $stats['cycle_count'] > 0 ? (int) $stats['avg_period'] . 'd' : '—' ?></strong>
                </li>
            </ul>
        </section>

        <section class="card predictions-card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Predictions</h2>
                    <p class="card-sub">Gentle estimates ahead.</p>
                </div>
                <span class="pill pill-pink">Estimate</span>
            </div>

            <?php if ($upcoming): ?>
                <ul class="prediction-list">
                    <?php foreach ($upcoming as $prediction): ?>
                        <li class="prediction-item">
                            <span class="prediction-date">
                                <strong><?= e(date_fmt($prediction['start'], 'j')) ?></strong>
                                <span><?= e(date_fmt($prediction['start'], 'M')) ?></span>
                            </span>
                            <span class="prediction-info">
                                <strong>Expected period</strong>
                                <span><?= e(date_fmt($prediction['start'], 'D, M j')) ?> – <?= e(date_fmt($prediction['end'], 'M j')) ?></span>
                            </span>
                            <span class="pill pill-soft"><?= max(0, days_between($today, $prediction['start'])) ?>d</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon"><i data-lucide="sparkles"></i></span>
                    <p class="empty-text">Log a period and your next few predictions will appear here.</p>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/day_modal.php'; ?>

<?php
$pageScripts = ['assets/js/calendar.js'];
require __DIR__ . '/includes/footer.php';
?>
