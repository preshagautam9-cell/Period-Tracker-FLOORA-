<?php
/**
 * Floora – cycle history.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);
$periods = array_reverse($stats['periods']);
$activity = monthly_activity($userId, 6);
$regularity = $stats['regularity'];

$toneColors = [
    'success' => '#2FB5AE',
    'warn'    => '#F0A87E',
    'danger'  => '#E78FA3',
    'neutral' => '#A9B4C5',
];
$tone = $toneColors[$regularity['tone']] ?? $toneColors['neutral'];

$page = 'history';
$pageTitle = 'Cycle History';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="history"></i> Every cycle tells a story</span>
        <h1 class="page-title">Cycle History</h1>
        <p class="page-sub">A quiet timeline of your logged periods, calculated cycle lengths and the rhythm they reveal over time.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="insights.php"><i data-lucide="bar-chart-3"></i> Insights</a>
        <a class="btn btn-primary btn-sm" href="tracking.php"><i data-lucide="plus"></i> Add period</a>
    </div>
</div>

<div class="history-layout">
    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Your timeline</h2>
                <p class="card-sub"><?= (int) $stats['cycle_count'] ?> logged <?= e(plural((int) $stats['cycle_count'], 'period')) ?><?= $stats['first_start'] ? ' since ' . e(date_fmt($stats['first_start'], 'F Y')) : '' ?>.</p>
            </div>
            <span class="pill pill-soft"><i data-lucide="sparkles"></i> Newest first</span>
        </div>

        <?php if ($periods): ?>
            <ol class="timeline">
                <?php foreach ($periods as $index => $period): ?>
                    <?php $isCurrent = $index === 0; ?>
                    <li class="timeline-item<?= $isCurrent ? ' is-current' : '' ?>">
                        <span class="timeline-dot" aria-hidden="true"></span>
                        <div class="timeline-card">
                            <div class="timeline-top">
                                <span class="timeline-title"><?= e(date_fmt($period['start_date'], 'F j, Y')) ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="pill pill-success"><i data-lucide="activity"></i> Most recent</span>
                                <?php elseif ($period['cycle_length']): ?>
                                    <span class="pill pill-soft"><?= (int) $period['cycle_length'] ?>-day cycle</span>
                                <?php endif; ?>
                            </div>
                            <div class="timeline-meta">
                                <span class="chip chip-pink">
                                    <?= $period['end_date'] ? e(date_fmt($period['start_date'], 'M j')) . ' – ' . e(date_fmt($period['end_date'], 'M j')) : 'End date not set' ?>
                                </span>
                                <?php if ($period['duration']): ?>
                                    <span class="chip"><?= (int) $period['duration'] ?> days</span>
                                <?php endif; ?>
                                <span class="chip"><?= e(ucfirst($period['flow'])) ?> flow</span>
                                <?php if ($period['start_date']): ?>
                                    <span class="chip"><?= e(date_fmt($period['start_date'], 'D')) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($period['notes'])): ?>
                                <p class="timeline-note">“<?= e($period['notes']) ?>”</p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon"><i data-lucide="history"></i></span>
                <p class="empty-title">Nothing here yet</p>
                <p class="empty-text">Your timeline will fill in as you log periods. Start with the most recent one.</p>
                <a class="btn btn-primary" href="tracking.php"><i data-lucide="plus"></i> Log a period</a>
            </div>
        <?php endif; ?>
    </section>

    <aside class="cal-side">
        <section class="card rhythm-card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Your rhythm</h2>
                    <p class="card-sub">Based on cycle variation.</p>
                </div>
            </div>

            <div class="gauge" style="--score: <?= (int) $regularity['score'] ?>; --tone: <?= e($tone) ?>">
                <div class="gauge-inner">
                    <strong><?= (int) $regularity['score'] ?>%</strong>
                    <span>Regularity</span>
                </div>
            </div>

            <span class="pill" style="background: <?= e($tone) ?>22; color: <?= e($tone) ?>"><?= e($regularity['label']) ?></span>
            <p class="rhythm-note"><?= e($regularity['note']) ?></p>

            <div class="rhythm-facts">
                <div class="rhythm-fact">
                    <span>Average cycle</span>
                    <strong><?= (int) $stats['cycle_count'] > 0 ? (int) $stats['avg_cycle'] . ' days' : '—' ?></strong>
                </div>
                <div class="rhythm-fact">
                    <span>Average period</span>
                    <strong><?= (int) $stats['cycle_count'] > 0 ? (int) $stats['avg_period'] . ' days' : '—' ?></strong>
                </div>
                <div class="rhythm-fact">
                    <span>Shortest cycle</span>
                    <strong><?= $stats['shortest_cycle'] ? (int) $stats['shortest_cycle'] . ' days' : '—' ?></strong>
                </div>
                <div class="rhythm-fact">
                    <span>Longest cycle</span>
                    <strong><?= $stats['longest_cycle'] ? (int) $stats['longest_cycle'] . ' days' : '—' ?></strong>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Recent months</h2>
                    <p class="card-sub">Logging activity at a glance.</p>
                </div>
            </div>
            <ul class="summary-list">
                <?php $last = count($activity['labels']) - 1; ?>
                <?php for ($i = max(0, $last - 2); $i <= $last; $i++): ?>
                    <li class="summary-row">
                        <span><i data-lucide="calendar"></i> <?= e($activity['labels'][$i]) ?></span>
                        <strong><?= (int) $activity['logs'][$i] ?> <small style="font-size:10px;color:var(--muted);font-weight:600;">logs</small></strong>
                    </li>
                <?php endfor; ?>
            </ul>
            <p class="rhythm-note">You've logged <?= count_logs($userId) ?> days in total. Every entry makes your predictions a little wiser.</p>
        </section>
    </aside>
</div>

<section class="card month-table-card">
    <div class="card-head">
        <div>
            <h2 class="card-title">Month by month</h2>
            <p class="card-sub">Period days, check-ins and cycles started.</p>
        </div>
        <span class="pill pill-teal">Last 6 months</span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Month</th>
                    <th>Period days</th>
                    <th>Cycles started</th>
                    <th>Check-ins</th>
                    <th>Consistency</th>
                </tr>
            </thead>
            <tbody>
                <?php $last = count($activity['labels']) - 1; ?>
                <?php for ($i = $last; $i >= 0; $i--): ?>
                    <?php
                    $logsCount = (int) $activity['logs'][$i];
                    $pct = (int) clamp_num(($logsCount / 28) * 100, 0, 100);
                    ?>
                    <tr>
                        <td class="strong"><?= e($activity['labels'][$i]) ?> <?= e(date('Y')) ?></td>
                        <td class="num"><?= (int) $activity['period_days'][$i] ?></td>
                        <td><?= (int) $activity['cycles'][$i] ?></td>
                        <td><?= $logsCount ?></td>
                        <td>
                            <span class="bar-track" style="display:block;width:110px;">
                                <span class="bar-fill" style="display:block;width:<?= $pct ?>%"></span>
                            </span>
                        </td>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
