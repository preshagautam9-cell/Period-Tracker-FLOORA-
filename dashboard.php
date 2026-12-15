<?php
/**
 * Floora – dashboard.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user      = current_user();
$userId    = (int) $user['id'];
$state     = cycle_state($userId);
$stats     = $state['stats'];
$todayLog  = get_daily_log($userId, today());
$streak    = tracking_streak($userId);
$moods     = mood_options();
$phaseInfo = phase_meta($state['phase']);

/* Ring geometry */
$radius       = 120;
$circumference = 2 * M_PI * $radius;
$ringOffset    = $circumference * (1 - (float) $state['progress']);

/* Phase ranges for the legend */
$cycleLength  = (int) $state['cycle_length'];
$periodLength = (int) $state['period_length'];
$ovulationDay = ovulation_day($cycleLength, $periodLength);
$phaseRanges = [
    ['key' => 'menstrual',  'start' => 1, 'end' => $periodLength],
    ['key' => 'follicular', 'start' => $periodLength + 1, 'end' => max($periodLength + 1, $ovulationDay - 2)],
    ['key' => 'ovulation',  'start' => max($periodLength + 2, $ovulationDay - 1), 'end' => min($cycleLength, $ovulationDay + 1)],
    ['key' => 'luteal',     'start' => min($cycleLength, $ovulationDay + 2), 'end' => $cycleLength],
];

/* Chart series from real period history */
$chartLabels   = [];
$chartCycles   = [];
$chartPeriods  = [];
foreach ($stats['periods'] as $period) {
    if ($period['cycle_length'] === null && $period['duration'] === null) {
        continue;
    }
    $chartLabels[]  = date_fmt($period['start_date'], 'M j');
    $chartCycles[]  = $period['cycle_length'];
    $chartPeriods[] = $period['duration'];
}

$daysUntil = $state['has_data'] ? (int) $state['days_until'] : null;
$upcomingProgress = 0;
if ($state['has_data']) {
    $upcomingProgress = (int) clamp_num((($cycleLength - max(0, $daysUntil)) / max(1, $cycleLength)) * 100, 4, 100);
}

$page = 'dashboard';
$pageTitle = 'Dashboard';
$useCharts = true;
require __DIR__ . '/includes/header.php';
?>

<section class="welcome">
    <div>
        <span class="eyebrow"><i data-lucide="sparkles"></i> <?= e(date('l, F j, Y')) ?></span>
        <h1 class="welcome-title"><?= e(greeting()) ?>, <?= e(first_name($user['name'])) ?><span class="wave" aria-hidden="true">🌸</span></h1>
        <p class="welcome-sub">
            <?php if ($state['has_data']): ?>
                You're on <strong>cycle day <?= (int) $state['cycle_day'] ?></strong> in your
                <?= e(strtolower($state['phase_label'])) ?>. <?= e($phaseInfo['tagline']) ?>.
            <?php else: ?>
                Welcome to your private cycle home. Log your first period and Floora will start
                painting the picture of your rhythm.
            <?php endif; ?>
        </p>
    </div>
    <div class="welcome-actions">
        <a class="btn btn-ghost" href="calendar.php"><i data-lucide="calendar-days"></i><span class="btn-label">Open calendar</span></a>
        <a class="btn btn-primary" href="symptoms.php"><i data-lucide="plus"></i><span class="btn-label">Log today</span></a>
    </div>
</section>

<section class="stat-grid" aria-label="Cycle overview">
    <article class="card stat-card">
        <span class="icon-tile tone-teal"><i data-lucide="flower-2"></i></span>
        <div class="stat-body">
            <span class="stat-label">Current cycle day</span>
            <div class="stat-value">
                <?php if ($state['has_data']): ?>
                    <span data-count="<?= (int) $state['cycle_day'] ?>">0</span><small>of <?= $cycleLength ?></small>
                <?php else: ?>
                    —<small>no data yet</small>
                <?php endif; ?>
            </div>
            <span class="stat-meta"><i data-lucide="<?= $state['has_data'] ? 'activity' : 'sparkles' ?>"></i>
                <?= $state['has_data'] ? e($state['phase_label']) : 'Log a period to begin' ?></span>
        </div>
    </article>

    <article class="card stat-card">
        <span class="icon-tile tone-pink"><i data-lucide="droplet"></i></span>
        <div class="stat-body">
            <span class="stat-label">Next expected period</span>
            <div class="stat-value">
                <?php if ($state['has_data'] && !$state['is_late']): ?>
                    <span data-count="<?= max(0, $daysUntil) ?>">0</span><small><?= e(plural(max(0, $daysUntil), 'day')) ?> away</small>
                <?php elseif ($state['has_data'] && $state['is_late']): ?>
                    <span data-count="<?= (int) $state['late_days'] ?>">0</span><small>days late</small>
                <?php else: ?>
                    —<small>waiting for data</small>
                <?php endif; ?>
            </div>
            <span class="stat-meta <?= $state['is_late'] ? 'is-warn' : '' ?>"><i data-lucide="calendar"></i>
                <?= $state['has_data'] ? e(date_fmt($state['next_period'], 'D, M j')) : 'Add your first period' ?></span>
        </div>
    </article>

    <article class="card stat-card">
        <span class="icon-tile tone-lav"><i data-lucide="repeat"></i></span>
        <div class="stat-body">
            <span class="stat-label">Average cycle length</span>
            <?php if ((int) $stats['cycle_count'] > 0): ?>
                <div class="stat-value"><span data-count="<?= (int) $stats['avg_cycle'] ?>">0</span><small>days</small></div>
                <span class="stat-meta"><i data-lucide="waves"></i>
                    <?= e($stats['regularity']['label']) ?><?= $stats['shortest_cycle'] ? ' · ' . (int) $stats['shortest_cycle'] . '–' . (int) $stats['longest_cycle'] . ' days' : '' ?></span>
            <?php else: ?>
                <div class="stat-value">—<small>no data yet</small></div>
                <span class="stat-meta"><i data-lucide="sparkles"></i> Log two periods to see your range</span>
            <?php endif; ?>
        </div>
    </article>

    <article class="card stat-card">
        <span class="icon-tile tone-peach"><i data-lucide="hourglass"></i></span>
        <div class="stat-body">
            <span class="stat-label">Average period length</span>
            <?php if ((int) $stats['cycle_count'] > 0): ?>
                <div class="stat-value"><span data-count="<?= (int) $stats['avg_period'] ?>">0</span><small>days</small></div>
            <?php else: ?>
                <div class="stat-value">—<small>no data yet</small></div>
            <?php endif; ?>
            <span class="stat-meta"><i data-lucide="notebook-pen"></i>
                <?= $streak > 0 ? (int) $streak . '-day logging streak' : 'Log a day to start a streak' ?></span>
        </div>
    </article>
</section>

<section class="dash-grid">
    <!-- Cycle visualisation -->
    <article class="card cycle-card dash-span-7">
        <div class="card-head">
            <div>
                <h2 class="card-title">Your cycle, right now</h2>
                <p class="card-sub"><?= $state['has_data'] ? 'An estimate based on ' . (int) $stats['cycle_count'] . ' logged ' . e(plural((int) $stats['cycle_count'], 'period')) . '.' : 'Your phases and predictions will appear once you log a period.' ?></p>
            </div>
            <a class="card-link" href="tracking.php"><i data-lucide="plus"></i> Log period</a>
        </div>

        <?php if ($state['has_data']): ?>
        <div class="cycle-body">
            <div class="cycle-ring-wrap">
                <svg class="cycle-ring" viewBox="0 0 272 272" role="img" aria-label="Cycle day <?= (int) $state['cycle_day'] ?> of <?= $cycleLength ?>">
                    <defs>
                        <linearGradient id="ringGradient" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="<?= e($state['phase_color']) ?>" stop-opacity=".55"/>
                            <stop offset="100%" stop-color="<?= e($state['phase_color']) ?>"/>
                        </linearGradient>
                    </defs>
                    <circle class="ring-deco" cx="136" cy="136" r="103"/>
                    <circle class="ring-track" cx="136" cy="136" r="<?= $radius ?>"/>
                    <circle class="ring-progress"
                            cx="136" cy="136" r="<?= $radius ?>"
                            stroke="url(#ringGradient)"
                            stroke-dasharray="<?= round($circumference, 2) ?>"
                            stroke-dashoffset="<?= round($circumference, 2) ?>"
                            data-offset="<?= round($ringOffset, 2) ?>"/>
                </svg>
                <div class="ring-center">
                    <span class="ring-eyebrow">Cycle day</span>
                    <span class="ring-day" data-count="<?= (int) $state['cycle_day_ring'] ?>">1</span>
                    <span class="ring-of">of <?= $cycleLength ?> days</span>
                    <span class="ring-phase" style="--phase-soft: <?= e($state['phase_soft']) ?>; --phase-color: <?= e($state['phase_color']) ?>">
                        <?= e($phaseInfo['name']) ?>
                    </span>
                </div>
            </div>

            <div class="cycle-info">
                <div class="phase-card" style="--phase-soft: <?= e($state['phase_soft']) ?>; --phase-color: <?= e($state['phase_color']) ?>">
                    <span class="phase-icon"><i data-lucide="<?= e($phaseInfo['icon']) ?>"></i></span>
                    <div>
                        <strong><?= e($state['phase_label']) ?></strong>
                        <p><?= e($phaseInfo['tagline']) ?>. Every body is different — this is a gentle estimate.</p>
                    </div>
                </div>

                <ul class="phase-legend">
                    <?php foreach ($phaseRanges as $range): ?>
                        <?php $m = phase_meta($range['key']); ?>
                        <li class="legend-item">
                            <span class="legend-dot" style="--dot: <?= e($m['color']) ?>"></span>
                            <?= e($m['name']) ?>
                            <span class="days"><?= (int) $range['start'] ?>–<?= (int) $range['end'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="mini-stats">
                    <div class="mini-stat">
                        <span>Ovulation</span>
                        <strong><?= e(date_fmt($state['ovulation_date'], 'M j')) ?></strong>
                    </div>
                    <div class="mini-stat">
                        <span>Fertile window</span>
                        <strong><?= e(date_fmt($state['fertile_start'], 'M j')) ?>–<?= e(date_fmt($state['fertile_end'], 'M j')) ?></strong>
                    </div>
                    <div class="mini-stat">
                        <span>Regularity</span>
                        <strong><?= e($stats['regularity']['label']) ?></strong>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="flower-2"></i></span>
            <p class="empty-title">Your cycle story starts here</p>
            <p class="empty-text">Log the start of your last period and Floora will map your phases, predict your next period and gently estimate your fertile window.</p>
            <a class="btn btn-primary" href="tracking.php"><i data-lucide="plus"></i> Log my first period</a>
        </div>
        <?php endif; ?>
    </article>

    <!-- Upcoming period -->
    <article class="upcoming-card dash-span-5">
        <div class="upcoming-top">
            <span class="upcoming-label"><?= $state['is_late'] ? 'Period is late' : 'Upcoming period' ?></span>
            <span class="upcoming-flower" aria-hidden="true">🌷</span>
        </div>

        <?php if ($state['has_data']): ?>
            <div class="upcoming-days">
                <?= $state['is_late'] ? (int) $state['late_days'] : max(0, $daysUntil) ?>
                <small><?= e(plural($state['is_late'] ? (int) $state['late_days'] : max(0, $daysUntil), 'day')) ?> <?= $state['is_late'] ? 'late' : 'to go' ?></small>
            </div>
            <div class="upcoming-date">
                <i data-lucide="calendar-heart"></i>
                <?= e(date_fmt($state['next_period'], 'l, F j')) ?>
            </div>

            <div class="upcoming-progress">
                <div class="upcoming-progress-head">
                    <span>Cycle progress</span>
                    <span><?= (int) $upcomingProgress ?>%</span>
                </div>
                <div class="upcoming-track">
                    <div class="upcoming-fill" style="width: <?= (int) $upcomingProgress ?>%"></div>
                </div>
            </div>

            <p class="upcoming-note">
                <i data-lucide="info"></i>
                Estimated from your average <?= $cycleLength ?>-day cycle. Stress, travel and illness can shift things — this isn't medical advice.
            </p>

            <div class="upcoming-actions">
                <a class="btn btn-white btn-sm" href="calendar.php"><i data-lucide="calendar-days"></i> See calendar</a>
                <a class="btn btn-ghost btn-sm" href="tracking.php"><i data-lucide="square-pen"></i> Update period</a>
            </div>
        <?php else: ?>
            <div class="upcoming-days">—</div>
            <div class="upcoming-date"><i data-lucide="calendar-heart"></i> No prediction yet</div>
            <p class="upcoming-note">
                <i data-lucide="info"></i>
                Add one period to unlock an estimate. Floora never guesses without your data.
            </p>
            <div class="upcoming-actions">
                <a class="btn btn-white btn-sm" href="tracking.php"><i data-lucide="plus"></i> Log a period</a>
            </div>
        <?php endif; ?>
    </article>

    <!-- Daily overview -->
    <article class="card daily-card dash-span-5">
        <div class="card-head">
            <div>
                <h2 class="card-title">Today's check-in</h2>
                <p class="card-sub"><?= e(date('l, F j')) ?></p>
            </div>
            <?php if ($todayLog): ?>
                <span class="pill pill-success"><i data-lucide="check"></i> Logged</span>
            <?php else: ?>
                <span class="pill pill-neutral"><i data-lucide="circle-dashed"></i> Not logged</span>
            <?php endif; ?>
        </div>

        <?php if ($todayLog): ?>
            <div class="daily-head">
                <span class="daily-emoji"><?= e($todayLog['mood_icon'] ?: '🌿') ?></span>
                <div>
                    <strong><?= e($todayLog['mood_name'] ?: 'A quiet day') ?></strong>
                    <span><?= $todayLog['energy_level'] !== null ? 'Energy ' . (int) $todayLog['energy_level'] . '/5' : 'Energy not set' ?> · <?= $todayLog['pain_level'] !== null ? 'Pain ' . (int) $todayLog['pain_level'] . '/5' : 'No pain logged' ?></span>
                </div>
            </div>

            <div class="daily-metrics">
                <div class="daily-metric">
                    <div class="daily-metric-head"><span>Energy</span><strong><?= $todayLog['energy_level'] !== null ? (int) $todayLog['energy_level'] . '/5' : '—' ?></strong></div>
                    <div class="daily-meter"><span style="width: <?= (int) round((($todayLog['energy_level'] ?? 0) / 5) * 100) ?>%"></span></div>
                </div>
                <div class="daily-metric pain">
                    <div class="daily-metric-head"><span>Pain</span><strong><?= $todayLog['pain_level'] !== null ? (int) $todayLog['pain_level'] . '/5' : '—' ?></strong></div>
                    <div class="daily-meter"><span style="width: <?= (int) round((($todayLog['pain_level'] ?? 0) / 5) * 100) ?>%"></span></div>
                </div>
            </div>

            <?php if ($todayLog['symptoms']): ?>
                <div class="daily-symptoms">
                    <?php foreach ($todayLog['symptoms'] as $symptom): ?>
                        <span class="chip"><?= e($symptom['icon']) ?> <?= e($symptom['name']) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($todayLog['notes'])): ?>
                <p class="daily-note">“<?= e(excerpt($todayLog['notes'], 150)) ?>”</p>
            <?php endif; ?>

            <div class="daily-actions">
                <span class="daily-date">Saved for today</span>
                <a class="btn btn-soft btn-sm" href="symptoms.php?date=<?= e(today()) ?>"><i data-lucide="pencil"></i> Edit check-in</a>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><i data-lucide="heart-pulse"></i></span>
                <p class="empty-title">How are you feeling?</p>
                <p class="empty-text">A 30-second check-in helps Floora spot the patterns behind your moods and symptoms.</p>
                <a class="btn btn-primary btn-sm" href="symptoms.php"><i data-lucide="plus"></i> Log how I feel</a>
            </div>
        <?php endif; ?>
    </article>

    <!-- Cycle length chart -->
    <article class="card chart-card dash-span-7">
        <div class="card-head">
            <div>
                <h2 class="card-title">Cycle length history</h2>
                <p class="card-sub">How your cycles have varied over time.</p>
            </div>
            <?php if ((int) $stats['cycle_count'] > 0): ?>
                <span class="pill pill-teal"><?= (int) $stats['avg_cycle'] ?> day average</span>
            <?php else: ?>
                <span class="pill pill-soft">Awaiting first period</span>
            <?php endif; ?>
        </div>

        <?php if ($chartLabels): ?>
            <div class="chart-wrap"><canvas id="cycleChart" aria-label="Cycle length over time"></canvas></div>
        <?php else: ?>
            <div class="chart-wrap"><div class="chart-empty">Your cycle chart will bloom after you log a couple of periods.</div></div>
        <?php endif; ?>
    </article>

    <!-- Period duration chart -->
    <article class="card chart-card dash-span-12">
        <div class="card-head">
            <div>
                <h2 class="card-title">Period duration</h2>
                <p class="card-sub">Bleeding days per cycle.</p>
            </div>
            <?php if ((int) $stats['cycle_count'] > 0): ?>
                <span class="pill pill-pink"><?= (int) $stats['avg_period'] ?> day average</span>
            <?php else: ?>
                <span class="pill pill-soft">Awaiting first period</span>
            <?php endif; ?>
        </div>

        <?php if ($chartLabels): ?>
            <div class="chart-wrap"><canvas id="periodChart" aria-label="Period duration over time"></canvas></div>
        <?php else: ?>
            <div class="chart-wrap"><div class="chart-empty">Log a full period to see how long it lasts.</div></div>
        <?php endif; ?>
    </article>
</section>

<?php if ($chartLabels): ?>
<script>
(function () {
    const labels = <?= json_for_js($chartLabels) ?>;
    const cycleData = <?= json_for_js($chartCycles) ?>;
    const periodData = <?= json_for_js($chartPeriods) ?>;

    if (window.Chart) {
        Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.color = '#8C97AB';

        const base = {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 1100, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#26334D',
                    padding: 11,
                    cornerRadius: 12,
                    displayColors: false,
                    titleFont: { family: "'Fraunces', serif", size: 13, weight: '600' },
                    bodyFont: { size: 12 },
                    callbacks: {
                        label: (ctx) => ctx.parsed.y + ' days'
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font: { size: 10 }, maxRotation: 0 }
                },
                y: {
                    beginAtZero: false,
                    grid: { color: 'rgba(120, 145, 150, .1)' },
                    border: { display: false },
                    ticks: { font: { size: 10 }, precision: 0 }
                }
            }
        };

        const cycleEl = document.getElementById('cycleChart');
        if (cycleEl) {
            const ctx = cycleEl.getContext('2d');
            const fill = ctx.createLinearGradient(0, 0, 0, 250);
            fill.addColorStop(0, 'rgba(47, 181, 174, .28)');
            fill.addColorStop(1, 'rgba(47, 181, 174, .01)');

            new Chart(cycleEl, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        data: cycleData,
                        borderColor: '#219F9A',
                        backgroundColor: fill,
                        fill: true,
                        tension: .42,
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#219F9A',
                        pointBorderWidth: 2.5,
                        pointHoverRadius: 6,
                        spanGaps: true
                    }]
                },
                options: base
            });
        }

        const periodEl = document.getElementById('periodChart');
        if (periodEl) {
            const periodOptions = {
                ...base,
                scales: {
                    x: base.scales.x,
                    y: { ...base.scales.y, beginAtZero: true }
                }
            };

            new Chart(periodEl, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        data: periodData,
                        backgroundColor: 'rgba(231, 143, 163, .78)',
                        hoverBackgroundColor: '#D16F88',
                        borderRadius: 7,
                        borderSkipped: false,
                        barPercentage: .62,
                        categoryPercentage: .72
                    }]
                },
                options: periodOptions
            });
        }
    }
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
