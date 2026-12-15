<?php
/**
 * Floora – cycle calculations and phase prediction.
 *
 * Everything here works from the user's own period records. Predictions are
 * always estimates: we use the average of the user's logged cycles, falling
 * back to her saved default when there is not enough history.
 */
declare(strict_types=1);

function phase_meta(?string $key = null): array
{
    $phases = [
        'menstrual' => [
            'label'  => 'Menstrual phase',
            'name'   => 'Menstrual',
            'color'  => '#E78FA3',
            'soft'   => '#FDE7EC',
            'icon'   => 'droplet',
            'tagline' => 'Rest, warmth and gentle care',
        ],
        'follicular' => [
            'label'  => 'Follicular phase',
            'name'   => 'Follicular',
            'color'  => '#3FB3A9',
            'soft'   => '#E1F6F2',
            'icon'   => 'leaf',
            'tagline' => 'Energy and creativity are building',
        ],
        'ovulation' => [
            'label'  => 'Ovulation phase',
            'name'   => 'Ovulation',
            'color'  => '#9B8BE6',
            'soft'   => '#EFEBFC',
            'icon'   => 'sun',
            'tagline' => 'Estimated peak fertility window',
        ],
        'luteal' => [
            'label'  => 'Luteal phase',
            'name'   => 'Luteal',
            'color'  => '#F0A87E',
            'soft'   => '#FDEDE3',
            'icon'   => 'moon',
            'tagline' => 'Slow down, nourish and unwind',
        ],
        'none' => [
            'label'  => 'Not enough data',
            'name'   => '—',
            'color'  => '#8A97AE',
            'soft'   => '#F1F4F8',
            'icon'   => 'sparkles',
            'tagline' => 'Log a period to begin',
        ],
    ];

    if ($key === null) {
        return $phases;
    }

    return $phases[$key] ?? $phases['none'];
}

function ovulation_day(int $cycleLength, int $periodLength): int
{
    // A luteal phase is typically ~14 days, so ovulation happens
    // cycleLength - 14 days after the period starts.
    return (int) clamp_num(max($periodLength + 2, $cycleLength - 14), 6, $cycleLength - 2);
}

function phase_from_day(int $day, int $cycleLength, int $periodLength): string
{
    $ovulation = ovulation_day($cycleLength, $periodLength);

    if ($day <= $periodLength) {
        return 'menstrual';
    }
    if ($day < $ovulation - 1) {
        return 'follicular';
    }
    if ($day <= $ovulation + 1) {
        return 'ovulation';
    }

    return 'luteal';
}

function fetch_settings(int $userId): array
{
    static $cache = [];

    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $stmt = db()->prepare('SELECT * FROM cycle_settings WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row) {
        db()->prepare('INSERT IGNORE INTO cycle_settings (user_id) VALUES (?)')->execute([$userId]);
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];
    }

    $row['cycle_length']          = (int) clamp_num((int) ($row['cycle_length'] ?? 28), 20, 45);
    $row['period_length']         = (int) clamp_num((int) ($row['period_length'] ?? 5), 2, 10);
    $row['reminders_enabled']     = (int) ($row['reminders_enabled'] ?? 1);
    $row['reminder_days_before']  = (int) clamp_num((int) ($row['reminder_days_before'] ?? 2), 0, 14);
    $row['reminder_time']         = $row['reminder_time'] ?? '09:00:00';

    return $cache[$userId] = $row;
}

function fetch_periods(int $userId): array
{
    static $cache = [];

    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $stmt = db()->prepare('SELECT * FROM periods WHERE user_id = ? ORDER BY start_date ASC, id ASC');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $i => $row) {
        $duration = null;
        if (!empty($row['end_date'])) {
            $duration = days_between($row['start_date'], $row['end_date']) + 1;
            if ($duration < 1 || $duration > 30) {
                $duration = null;
            }
        }

        $cycleLength = null;
        if ($i > 0) {
            $diff = days_between($rows[$i - 1]['start_date'], $row['start_date']);
            if ($diff >= 15 && $diff <= 60) {
                $cycleLength = $diff;
            }
        }

        $rows[$i]['duration']     = $duration;
        $rows[$i]['cycle_length'] = $cycleLength;
    }

    return $cache[$userId] = $rows;
}

function regularity_meta(array $cycleLengths): array
{
    $count = count($cycleLengths);
    if ($count < 2) {
        return [
            'label' => 'Need more data',
            'tone'  => 'neutral',
            'score' => 0,
            'sd'    => 0.0,
            'note'  => 'Log at least three periods to see your pattern.',
        ];
    }

    $mean = array_sum($cycleLengths) / $count;
    $variance = 0.0;
    foreach ($cycleLengths as $length) {
        $variance += ($length - $mean) ** 2;
    }
    $sd = sqrt($variance / $count);

    if ($sd < 1.5) {
        $meta = ['label' => 'Very regular', 'tone' => 'success', 'score' => 96, 'note' => 'Your cycles are beautifully consistent.'];
    } elseif ($sd < 3) {
        $meta = ['label' => 'Regular', 'tone' => 'success', 'score' => 85, 'note' => 'Your cycles stay within a comfortable range.'];
    } elseif ($sd < 5) {
        $meta = ['label' => 'Slightly irregular', 'tone' => 'warn', 'score' => 65, 'note' => 'A little variation is common — keep logging to spot trends.'];
    } else {
        $meta = ['label' => 'Irregular', 'tone' => 'danger', 'score' => 40, 'note' => 'Your cycles vary quite a bit. Consider talking to a clinician.'];
    }

    $meta['sd'] = round($sd, 1);

    return $meta;
}

function cycle_stats(int $userId): array
{
    static $cache = [];

    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $periods  = fetch_periods($userId);
    $settings = fetch_settings($userId);

    $cycleLengths = [];
    $periodDurations = [];
    foreach ($periods as $period) {
        if ($period['cycle_length'] !== null) {
            $cycleLengths[] = (int) $period['cycle_length'];
        }
        if ($period['duration'] !== null) {
            $periodDurations[] = (int) $period['duration'];
        }
    }

    $avgCycle = $cycleLengths
        ? (int) round(array_sum($cycleLengths) / count($cycleLengths))
        : (int) $settings['cycle_length'];
    $avgPeriod = $periodDurations
        ? (int) round(array_sum($periodDurations) / count($periodDurations))
        : (int) $settings['period_length'];

    $avgCycle  = (int) clamp_num($avgCycle, 20, 45);
    $avgPeriod = (int) clamp_num($avgPeriod, 2, 10);

    $last  = $periods ? $periods[count($periods) - 1] : null;
    $first = $periods ? $periods[0] : null;

    return $cache[$userId] = [
        'periods'         => $periods,
        'settings'        => $settings,
        'cycle_lengths'   => $cycleLengths,
        'period_lengths'  => $periodDurations,
        'avg_cycle'       => $avgCycle,
        'avg_period'      => $avgPeriod,
        'shortest_cycle'  => $cycleLengths ? min($cycleLengths) : null,
        'longest_cycle'   => $cycleLengths ? max($cycleLengths) : null,
        'regularity'      => regularity_meta($cycleLengths),
        'last_start'      => $last['start_date'] ?? null,
        'first_start'     => $first['start_date'] ?? null,
        'last_period'     => $last,
        'cycle_count'     => count($periods),
        'days_since_last' => $last ? days_between($last['start_date'], today()) : null,
    ];
}

/**
 * Current cycle overview for the dashboard.
 */
function cycle_state(int $userId, ?string $date = null): array
{
    $date  = ($date && valid_date_str($date)) ? $date : today();
    $stats = cycle_stats($userId);

    $none = [
        'has_data'      => false,
        'date'          => $date,
        'phase'         => 'none',
        'phase_label'   => 'Not enough data',
        'phase_color'   => '#8A97AE',
        'phase_soft'    => '#F1F4F8',
        'cycle_day'     => 0,
        'cycle_day_ring'=> 0,
        'cycle_length'  => $stats['avg_cycle'],
        'period_length' => $stats['avg_period'],
        'next_period'   => null,
        'days_until'    => null,
        'is_late'       => false,
        'late_days'     => 0,
        'progress'      => 0,
        'cycle_start'   => null,
        'ovulation_date'=> null,
        'fertile_start' => null,
        'fertile_end'   => null,
        'stats'         => $stats,
    ];

    if (!$stats['last_start']) {
        return $none;
    }

    $cycleLength = $stats['avg_cycle'];
    $periodLength = $stats['avg_period'];

    $cycleStart = $stats['last_start'];
    $nextPeriod = add_days($cycleStart, $cycleLength);

    // If the user has been away for more than one full cycle, project
    // forward so the dashboard still shows a meaningful current cycle.
    $guard = 0;
    while (days_between($nextPeriod, $date) >= $cycleLength && $guard < 60) {
        $cycleStart = $nextPeriod;
        $nextPeriod = add_days($nextPeriod, $cycleLength);
        $guard++;
    }

    $diff = days_between($cycleStart, $date);
    if ($diff < 0) {
        $cycleStart = $stats['last_start'];
        $nextPeriod = add_days($cycleStart, $cycleLength);
        $diff = 0;
    }

    $cycleDay = $diff + 1;
    $ringDay  = (int) clamp_num($cycleDay, 1, $cycleLength);
    $daysUntil = days_between($date, $nextPeriod);
    $isLate   = $daysUntil < 0;
    $phase    = phase_from_day($ringDay, $cycleLength, $periodLength);
    $meta     = phase_meta($phase);

    $ovulationDate = add_days($cycleStart, ovulation_day($cycleLength, $periodLength) - 1);

    return [
        'has_data'       => true,
        'date'           => $date,
        'phase'          => $phase,
        'phase_label'    => $meta['label'],
        'phase_color'    => $meta['color'],
        'phase_soft'     => $meta['soft'],
        'cycle_day'      => $cycleDay,
        'cycle_day_ring' => $ringDay,
        'cycle_length'   => $cycleLength,
        'period_length'  => $periodLength,
        'next_period'    => $nextPeriod,
        'days_until'     => $daysUntil,
        'is_late'        => $isLate,
        'late_days'      => $isLate ? abs($daysUntil) : 0,
        'progress'       => (float) clamp_num($ringDay / $cycleLength, 0.02, 1),
        'cycle_start'    => $cycleStart,
        'ovulation_date' => $ovulationDate,
        'fertile_start'  => add_days($ovulationDate, -5),
        'fertile_end'    => add_days($ovulationDate, 1),
        'stats'          => $stats,
    ];
}

/** Phase / prediction information for any calendar date. */
function phase_for_date(int $userId, string $date): array
{
    $stats = cycle_stats($userId);
    $none = [
        'has_data' => false,
        'date' => $date,
        'phase' => 'none',
        'phase_label' => 'Not enough data',
        'phase_color' => '#8A97AE',
        'phase_soft' => '#F1F4F8',
        'cycle_day' => 0,
        'cycle_length' => $stats['avg_cycle'],
        'period_length' => $stats['avg_period'],
        'is_actual_period' => false,
        'is_predicted_period' => false,
        'is_fertile' => false,
        'is_ovulation' => false,
        'flow' => null,
        'next_period' => null,
        'ovulation_date' => null,
        'fertile_start' => null,
        'fertile_end' => null,
    ];

    if (!$stats['last_start'] || !$stats['first_start'] || $date < $stats['first_start']) {
        return $none;
    }

    $cycleLength = $stats['avg_cycle'];
    $periodLength = $stats['avg_period'];

    $actual = null;
    foreach ($stats['periods'] as $period) {
        $end = !empty($period['end_date']) ? $period['end_date'] : $period['start_date'];
        if ($date >= $period['start_date'] && $date <= $end) {
            $actual = $period;
            break;
        }
    }

    $refStart = $stats['first_start'];
    foreach ($stats['periods'] as $period) {
        if ($period['start_date'] <= $date) {
            $refStart = $period['start_date'];
        } else {
            break;
        }
    }

    $diff = max(0, days_between($refStart, $date));
    $index = intdiv($diff, $cycleLength);
    $cycleStart = add_days($refStart, $index * $cycleLength);
    $cycleDay = $diff - ($index * $cycleLength) + 1;

    $phase = $actual ? 'menstrual' : phase_from_day($cycleDay, $cycleLength, $periodLength);
    $meta = phase_meta($phase);
    $ovulationDate = add_days($cycleStart, ovulation_day($cycleLength, $periodLength) - 1);
    $fertileStart = add_days($ovulationDate, -5);
    $fertileEnd = add_days($ovulationDate, 1);

    return [
        'has_data' => true,
        'date' => $date,
        'phase' => $phase,
        'phase_label' => $meta['label'],
        'phase_color' => $meta['color'],
        'phase_soft' => $meta['soft'],
        'cycle_day' => $cycleDay,
        'cycle_length' => $cycleLength,
        'period_length' => $periodLength,
        'is_actual_period' => (bool) $actual,
        'is_predicted_period' => is_predicted_period_date($stats, $date),
        'is_fertile' => $date >= $fertileStart && $date <= $fertileEnd,
        'is_ovulation' => $date === $ovulationDate,
        'flow' => $actual['flow'] ?? null,
        'next_period' => add_days($cycleStart, $cycleLength),
        'ovulation_date' => $ovulationDate,
        'fertile_start' => $fertileStart,
        'fertile_end' => $fertileEnd,
    ];
}

function is_predicted_period_date(array $stats, string $date): bool
{
    if (!$stats['last_start'] || $date <= $stats['last_start']) {
        return false;
    }

    $cycleLength = $stats['avg_cycle'];
    $periodLength = $stats['avg_period'];
    $diff = days_between($stats['last_start'], $date);

    if ($diff < $cycleLength) {
        return false;
    }

    return ($diff % $cycleLength) < $periodLength;
}

/**
 * Predicted upcoming periods (used by the calendar).
 */
function predicted_periods(array $stats, int $count = 18): array
{
    if (!$stats['last_start']) {
        return [];
    }

    $cycleLength = $stats['avg_cycle'];
    $periodLength = $stats['avg_period'];
    $ovulationDay = ovulation_day($cycleLength, $periodLength);
    $today = today();

    $periods = [];
    $start = add_days($stats['last_start'], $cycleLength);

    for ($i = 0; $i < $count; $i++) {
        $end = add_days($start, $periodLength - 1);
        if ($end >= $today) {
            $ovulation = add_days($start, $ovulationDay - 1);
            $periods[] = [
                'start' => $start,
                'end' => $end,
                'ovulation' => $ovulation,
                'fertile_start' => add_days($ovulation, -5),
                'fertile_end' => add_days($ovulation, 1),
            ];
        }
        $start = add_days($start, $cycleLength);
    }

    return $periods;
}

function find_period_for_date(array $periods, string $date): ?array
{
    foreach ($periods as $period) {
        $end = !empty($period['end_date']) ? $period['end_date'] : $period['start_date'];
        if ($date >= $period['start_date'] && $date <= $end) {
            return $period;
        }
    }

    return null;
}
