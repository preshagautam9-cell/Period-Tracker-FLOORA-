<?php
/**
 * Floora – data access helpers for logs, symptoms, moods and insights.
 */
declare(strict_types=1);

function mood_options(): array
{
    static $moods = null;
    if ($moods === null) {
        $moods = db()->query('SELECT * FROM moods ORDER BY sort_order ASC')->fetchAll();
    }

    return $moods;
}

function symptom_options(): array
{
    static $symptoms = null;
    if ($symptoms === null) {
        $symptoms = db()->query('SELECT * FROM symptoms ORDER BY sort_order ASC')->fetchAll();
    }

    return $symptoms;
}

function get_daily_log(int $userId, string $date): ?array
{
    $stmt = db()->prepare(
        'SELECT dl.*, m.name AS mood_name, m.icon AS mood_icon, m.color AS mood_color
         FROM daily_logs dl
         LEFT JOIN moods m ON m.id = dl.mood_id
         WHERE dl.user_id = ? AND dl.log_date = ?
         LIMIT 1'
    );
    $stmt->execute([$userId, $date]);
    $log = $stmt->fetch();

    if (!$log) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT s.id, s.name, s.icon
         FROM daily_log_symptoms dls
         JOIN symptoms s ON s.id = dls.symptom_id
         WHERE dls.log_id = ?
         ORDER BY s.sort_order ASC'
    );
    $stmt->execute([(int) $log['id']]);

    $log['symptoms'] = $stmt->fetchAll();
    $log['symptom_ids'] = array_map(static fn ($s) => (int) $s['id'], $log['symptoms']);

    return $log;
}

/** Logs for a date range, keyed by date (used by the calendar). */
function logs_between(int $userId, string $start, string $end): array
{
    $stmt = db()->prepare(
        'SELECT dl.id, dl.log_date, dl.mood_id, dl.energy_level, dl.pain_level,
                m.name AS mood_name, m.icon AS mood_icon, m.color AS mood_color,
                (SELECT COUNT(*) FROM daily_log_symptoms x WHERE x.log_id = dl.id) AS symptom_count
         FROM daily_logs dl
         LEFT JOIN moods m ON m.id = dl.mood_id
         WHERE dl.user_id = ? AND dl.log_date BETWEEN ? AND ?
         ORDER BY dl.log_date ASC'
    );
    $stmt->execute([$userId, $start, $end]);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['log_date']] = $row;
    }

    return $map;
}

function reminder_list(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM reminders WHERE user_id = ? ORDER BY is_enabled DESC, id DESC');
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function symptom_frequency(int $userId, int $limit = 7): array
{
    $limit = max(1, min(20, $limit));
    $stmt = db()->prepare(
        "SELECT s.name, s.icon, COUNT(*) AS total
         FROM daily_log_symptoms dls
         JOIN daily_logs dl ON dl.id = dls.log_id
         JOIN symptoms s ON s.id = dls.symptom_id
         WHERE dl.user_id = ?
         GROUP BY s.id, s.name, s.icon, s.sort_order
         ORDER BY total DESC, s.sort_order ASC
         LIMIT {$limit}"
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function mood_distribution(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT m.name, m.icon, m.color, COUNT(*) AS total
         FROM daily_logs dl
         JOIN moods m ON m.id = dl.mood_id
         WHERE dl.user_id = ?
         GROUP BY m.id, m.name, m.icon, m.color, m.sort_order
         ORDER BY total DESC, m.sort_order ASC'
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function flow_distribution(int $userId): array
{
    $stmt = db()->prepare('SELECT flow, COUNT(*) AS total FROM periods WHERE user_id = ? GROUP BY flow');
    $stmt->execute([$userId]);

    $counts = ['light' => 0, 'medium' => 0, 'heavy' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $counts[$row['flow']] = (int) $row['total'];
    }

    return $counts;
}

/** Logs and period-days for the last N calendar months. */
function monthly_activity(int $userId, int $months = 6): array
{
    $months = max(3, min(12, $months));
    $periods = fetch_periods($userId);
    $stats = cycle_stats($userId);

    $buckets = [];
    $first = new DateTimeImmutable('first day of this month');

    for ($i = $months - 1; $i >= 0; $i--) {
        $dt = $first->modify("-$i months");
        $key = $dt->format('Y-m');
        $buckets[$key] = [
            'label' => $dt->format('M'),
            'start' => $dt->format('Y-m-01'),
            'end'   => $dt->format('Y-m-t'),
            'logs'  => 0,
            'period_days' => 0,
            'cycles' => 0,
        ];
    }

    $rangeStart = reset($buckets)['start'];
    $stmt = db()->prepare(
        "SELECT DATE_FORMAT(log_date, '%Y-%m') AS ym, COUNT(*) AS total
         FROM daily_logs
         WHERE user_id = ? AND log_date >= ?
         GROUP BY ym"
    );
    $stmt->execute([$userId, $rangeStart]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($buckets[$row['ym']])) {
            $buckets[$row['ym']]['logs'] = (int) $row['total'];
        }
    }

    foreach ($periods as $period) {
        $periodEnd = !empty($period['end_date'])
            ? $period['end_date']
            : add_days($period['start_date'], $stats['avg_period'] - 1);

        if (isset($buckets[$period['start_date'] ? substr($period['start_date'], 0, 7) : ''])) {
            $buckets[substr($period['start_date'], 0, 7)]['cycles']++;
        }

        foreach ($buckets as $key => $bucket) {
            $overlapStart = max($period['start_date'], $bucket['start']);
            $overlapEnd = min($periodEnd, $bucket['end']);
            if ($overlapStart <= $overlapEnd) {
                $buckets[$key]['period_days'] += days_between($overlapStart, $overlapEnd) + 1;
            }
        }
    }

    return [
        'labels'      => array_values(array_map(static fn ($b) => $b['label'], $buckets)),
        'logs'        => array_values(array_map(static fn ($b) => $b['logs'], $buckets)),
        'period_days' => array_values(array_map(static fn ($b) => $b['period_days'], $buckets)),
        'cycles'      => array_values(array_map(static fn ($b) => $b['cycles'], $buckets)),
        'keys'        => array_keys($buckets),
    ];
}

function tracking_streak(int $userId): int
{
    $stmt = db()->prepare('SELECT log_date FROM daily_logs WHERE user_id = ? ORDER BY log_date DESC LIMIT 120');
    $stmt->execute([$userId]);
    $dates = array_column($stmt->fetchAll(), 'log_date');
    if (!$dates) {
        return 0;
    }

    $lookup = array_fill_keys($dates, true);
    $cursor = today();

    // A streak may start today or yesterday.
    if (!isset($lookup[$cursor])) {
        $cursor = add_days($cursor, -1);
        if (!isset($lookup[$cursor])) {
            return 0;
        }
    }

    $streak = 0;
    while (isset($lookup[$cursor])) {
        $streak++;
        $cursor = add_days($cursor, -1);
    }

    return $streak;
}

function count_logs(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM daily_logs WHERE user_id = ?');
    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}

function days_logged_this_month(int $userId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM daily_logs WHERE user_id = ? AND DATE_FORMAT(log_date, '%Y-%m') = ?");
    $stmt->execute([$userId, date('Y-m')]);

    return (int) $stmt->fetchColumn();
}
