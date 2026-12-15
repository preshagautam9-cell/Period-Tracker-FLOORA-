<?php
/**
 * Floora – insights & analytics.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);
$activity = monthly_activity($userId, 6);
$symptomFreq = symptom_frequency($userId, 7);
$moodDist = mood_distribution($userId);
$flow = flow_distribution($userId);

$cycleLabels = [];
$cycleValues = [];
$durationLabels = [];
$durationValues = [];
foreach ($stats['periods'] as $period) {
    if ($period['cycle_length'] !== null) {
        $cycleLabels[] = date_fmt($period['start_date'], 'M j');
        $cycleValues[] = (int) $period['cycle_length'];
    }
    if ($period['duration'] !== null) {
        $durationLabels[] = date_fmt($period['start_date'], 'M j');
        $durationValues[] = (int) $period['duration'];
    }
}

$maxSymptom = 0;
foreach ($symptomFreq as $row) {
    $maxSymptom = max($maxSymptom, (int) $row['total']);
}

$totalCycles = $stats['cycle_count'];
$loggingDays = count_logs($userId);
$hasPeriods  = (int) $stats['cycle_count'] > 0;
$hasActivity = array_sum($activity['logs']) + array_sum($activity['period_days']) + array_sum($activity['cycles']) > 0;

$page = 'insights';
$pageTitle = 'Insights & Analytics';
$useCharts = true;
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="bar-chart-3"></i> Patterns, gently surfaced</span>
        <h1 class="page-title">Insights &amp; Analytics</h1>
        <p class="page-sub">Numbers from your own records — cycle length, period duration and the symptoms that keep showing up. Estimates for self-awareness, never diagnosis.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="history.php"><i data-lucide="history"></i> Timeline</a>
        <a class="btn btn-primary btn-sm" href="symptoms.php"><i data-lucide="plus"></i> Log today</a>
    </div>
</div>

<section class="stat-grid five">
    <article class="card stat-card">
        <span class="icon-tile tone-teal"><i data-lucide="repeat"></i></span>
        <div class="stat-body">
            <span class="stat-label">Average cycle</span>
            <?php if ($hasPeriods): ?>
                <div class="stat-value"><span data-count="<?= (int) $stats['avg_cycle'] ?>">0</span><small>days</small></div>
            <?php else: ?>
                <div class="stat-value">—<small>no data</small></div>
            <?php endif; ?>
        </div>
    </article>
    <article class="card stat-card">
        <span class="icon-tile tone-pink"><i data-lucide="hourglass"></i></span>
        <div class="stat-body">
            <span class="stat-label">Average period</span>
            <?php if ($hasPeriods): ?>
                <div class="stat-value"><span data-count="<?= (int) $stats['avg_period'] ?>">0</span><small>days</small></div>
            <?php else: ?>
                <div class="stat-value">—<small>no data</small></div>
            <?php endif; ?>
        </div>
    </article>
    <article class="card stat-card">
        <span class="icon-tile tone-lav"><i data-lucide="arrow-down-wide-narrow"></i></span>
        <div class="stat-body">
            <span class="stat-label">Shortest cycle</span>
            <div class="stat-value"><?= $stats['shortest_cycle'] ? '<span data-count="' . (int) $stats['shortest_cycle'] . '">0</span><small>days</small>' : '—' ?></div>
        </div>
    </article>
    <article class="card stat-card">
        <span class="icon-tile tone-peach"><i data-lucide="arrow-up-wide-narrow"></i></span>
        <div class="stat-body">
            <span class="stat-label">Longest cycle</span>
            <div class="stat-value"><?= $stats['longest_cycle'] ? '<span data-count="' . (int) $stats['longest_cycle'] . '">0</span><small>days</small>' : '—' ?></div>
        </div>
    </article>
    <article class="card stat-card">
        <span class="icon-tile tone-success"><i data-lucide="waves"></i></span>
        <div class="stat-body">
            <span class="stat-label">Regularity</span>
            <div class="stat-value" style="font-size:19px;"><?= e($stats['regularity']['label']) ?></div>
            <span class="stat-meta"><i data-lucide="activity"></i> <?= (int) $totalCycles ?> periods · <?= (int) $loggingDays ?> logs</span>
        </div>
    </article>
</section>

<div class="insights-grid">
    <article class="card span-8">
        <div class="card-head">
            <div>
                <h2 class="card-title">Tracking activity</h2>
                <p class="card-sub">Check-ins and period days across the last six months.</p>
            </div>
            <span class="pill pill-soft"><i data-lucide="calendar-days"></i> 6 months</span>
        </div>
        <?php if ($hasActivity): ?>
            <div class="chart-wrap"><canvas id="activityChart" aria-label="Monthly tracking activity"></canvas></div>
            <div class="chart-legend">
                <span class="legend-item"><span class="legend-dot" style="--dot:#2FB5AE"></span> Check-ins</span>
                <span class="legend-item"><span class="legend-dot" style="--dot:#E78FA3"></span> Period days</span>
                <span class="legend-item"><span class="legend-dot" style="--dot:#9B8BE6"></span> Cycles started</span>
            </div>
        <?php else: ?>
            <div class="chart-wrap"><div class="chart-empty">Your activity chart will grow as you check in and log periods. Every entry counts.</div></div>
        <?php endif; ?>
    </article>

    <article class="card span-4">
        <div class="card-head">
            <div>
                <h2 class="card-title">Mood mix</h2>
                <p class="card-sub">How you've felt most often.</p>
            </div>
        </div>
        <?php if ($moodDist): ?>
            <div class="chart-wrap sm"><canvas id="moodChart" aria-label="Mood distribution"></canvas></div>
            <div class="chart-legend">
                <?php foreach ($moodDist as $mood): ?>
                    <span class="legend-item"><span class="legend-dot" style="--dot:<?= e($mood['color']) ?>"></span> <?= e($mood['name']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="chart-wrap sm"><div class="chart-empty">Your mood mix appears after a few check-ins.</div></div>
        <?php endif; ?>
    </article>

    <article class="card span-7">
        <div class="card-head">
            <div>
                <h2 class="card-title">Cycle length trend</h2>
                <p class="card-sub">Each point is a logged cycle.</p>
            </div>
            <span class="pill pill-teal"><?= count($cycleValues) ?> cycles</span>
        </div>
        <?php if ($cycleValues): ?>
            <div class="chart-wrap sm"><canvas id="lengthChart" aria-label="Cycle length trend"></canvas></div>
        <?php else: ?>
            <div class="chart-wrap sm"><div class="chart-empty">Log at least two periods to reveal your cycle length trend.</div></div>
        <?php endif; ?>
    </article>

    <article class="card span-5">
        <div class="card-head">
            <div>
                <h2 class="card-title">Most frequent symptoms</h2>
                <p class="card-sub">Across all your check-ins.</p>
            </div>
        </div>
        <?php if ($symptomFreq): ?>
            <div class="bar-list">
                <?php foreach ($symptomFreq as $row): ?>
                    <?php $pct = $maxSymptom > 0 ? (int) round(((int) $row['total'] / $maxSymptom) * 100) : 0; ?>
                    <div class="bar-row">
                        <span class="bar-label"><?= e($row['icon']) ?> <?= e($row['name']) ?></span>
                        <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= $pct ?>%"></span></span>
                        <span class="bar-value"><?= (int) $row['total'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="insight-note">
                <i data-lucide="lightbulb"></i>
                Symptoms often cluster around certain phases. Cross-check this list with your calendar to spot your own pattern.
            </p>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><i data-lucide="heart-pulse"></i></span>
                <p class="empty-text">No symptoms logged yet. Your most frequent ones will show up here.</p>
            </div>
        <?php endif; ?>
    </article>

    <article class="card span-6">
        <div class="card-head">
            <div>
                <h2 class="card-title">Period duration by cycle</h2>
                <p class="card-sub">How many days each period lasted.</p>
            </div>
        </div>
        <?php if ($durationValues): ?>
            <div class="chart-wrap sm"><canvas id="durationChart" aria-label="Period duration history"></canvas></div>
        <?php else: ?>
            <div class="chart-wrap sm"><div class="chart-empty">Add end dates to your periods to see duration.</div></div>
        <?php endif; ?>
    </article>

    <article class="card span-6">
        <div class="card-head">
            <div>
                <h2 class="card-title">Flow balance</h2>
                <p class="card-sub">Light, medium and heavy days recorded.</p>
            </div>
        </div>
        <div class="bar-list">
            <?php $maxFlow = max(1, max($flow)); foreach (['light' => 'Light', 'medium' => 'Medium', 'heavy' => 'Heavy'] as $key => $label): ?>
                <?php $pct = (int) round(($flow[$key] / $maxFlow) * 100); ?>
                <div class="bar-row">
                    <span class="bar-label"><?= e($label) ?></span>
                    <span class="bar-track"><span class="bar-fill" style="display:block;width:<?= $pct ?>%;background: <?= $key === 'heavy' ? 'linear-gradient(90deg,#f0a7b6,#d16f88)' : ($key === 'light' ? 'linear-gradient(90deg,#fbdde3,#f2b6c3)' : 'linear-gradient(90deg,#f7c6d0,#e78fa3)') ?>"></span></span>
                    <span class="bar-value"><?= (int) $flow[$key] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="insight-note">
            <i data-lucide="info"></i>
            Every body is different. If your flow or cycle changes suddenly and worries you, a clinician is the right person to ask.
        </p>
    </article>
</div>

<script>
(function () {
    if (!window.Chart) { return; }

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#8C97AB';

    const tooltip = {
        backgroundColor: '#26334D',
        padding: 11,
        cornerRadius: 12,
        displayColors: false,
        titleFont: { family: "'Fraunces', serif", size: 13, weight: '600' },
        bodyFont: { size: 12 }
    };

    const activityEl = document.getElementById('activityChart');
    if (activityEl) {
        new Chart(activityEl, {
            type: 'bar',
            data: {
                labels: <?= json_for_js($activity['labels']) ?>,
                datasets: [
                    {
                        label: 'Check-ins',
                        data: <?= json_for_js($activity['logs']) ?>,
                        backgroundColor: 'rgba(47, 181, 174, .78)',
                        hoverBackgroundColor: '#219F9A',
                        borderRadius: 7,
                        borderSkipped: false,
                        barPercentage: .58,
                        categoryPercentage: .72
                    },
                    {
                        label: 'Period days',
                        data: <?= json_for_js($activity['period_days']) ?>,
                        backgroundColor: 'rgba(231, 143, 163, .7)',
                        hoverBackgroundColor: '#D16F88',
                        borderRadius: 7,
                        borderSkipped: false,
                        barPercentage: .58,
                        categoryPercentage: .72
                    },
                    {
                        label: 'Cycles started',
                        type: 'line',
                        data: <?= json_for_js($activity['cycles']) ?>,
                        borderColor: '#9B8BE6',
                        backgroundColor: '#9B8BE6',
                        tension: .4,
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#fff',
                        pointBorderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 1100, easing: 'easeOutQuart' },
                plugins: { legend: { display: false }, tooltip: tooltip },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(120,145,150,.1)' }, border: { display: false }, ticks: { font: { size: 10 }, precision: 0 } }
                }
            }
        });
    }

    const moodEl = document.getElementById('moodChart');
    if (moodEl) {
        new Chart(moodEl, {
            type: 'doughnut',
            data: {
                labels: <?= json_for_js(array_column($moodDist, 'name')) ?>,
                datasets: [{
                    data: <?= json_for_js(array_map('intval', array_column($moodDist, 'total'))) ?>,
                    backgroundColor: <?= json_for_js(array_column($moodDist, 'color')) ?>,
                    borderColor: '#fff',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                animation: { animateRotate: true, duration: 1100 },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltip, {
                        displayColors: true,
                        callbacks: { label: (ctx) => ' ' + ctx.label + ': ' + ctx.parsed + ' days' }
                    })
                }
            }
        });
    }

    const lengthEl = document.getElementById('lengthChart');
    if (lengthEl) {
        new Chart(lengthEl, {
            type: 'line',
            data: {
                labels: <?= json_for_js($cycleLabels) ?>,
                datasets: [{
                    data: <?= json_for_js($cycleValues) ?>,
                    borderColor: '#219F9A',
                    backgroundColor: 'rgba(47, 181, 174, .12)',
                    fill: true,
                    tension: .42,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#219F9A',
                    pointBorderWidth: 2.5,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 1100, easing: 'easeOutQuart' },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltip, { callbacks: { label: (ctx) => ctx.parsed.y + ' days' } })
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                    y: { suggestedMin: 20, suggestedMax: 40, grid: { color: 'rgba(120,145,150,.1)' }, border: { display: false }, ticks: { font: { size: 10 }, precision: 0 } }
                }
            }
        });
    }

    const durationEl = document.getElementById('durationChart');
    if (durationEl) {
        new Chart(durationEl, {
            type: 'bar',
            data: {
                labels: <?= json_for_js($durationLabels) ?>,
                datasets: [{
                    data: <?= json_for_js($durationValues) ?>,
                    backgroundColor: 'rgba(155, 139, 230, .72)',
                    hoverBackgroundColor: '#8470DC',
                    borderRadius: 7,
                    borderSkipped: false,
                    barPercentage: .6,
                    categoryPercentage: .72
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 1100, easing: 'easeOutQuart' },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltip, { callbacks: { label: (ctx) => ctx.parsed.y + ' days' } })
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 10 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(120,145,150,.1)' }, border: { display: false }, ticks: { font: { size: 10 }, precision: 0 } }
                }
            }
        });
    }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
