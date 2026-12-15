<?php
/**
 * Floora – fetch everything the calendar day modal needs.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$date = (string) query('date', today());

if (!valid_date_str($date)) {
    json_response(['ok' => false, 'message' => 'Please choose a valid date.'], 422);
}

$user = current_user();
$userId = (int) $user['id'];
$phase = phase_for_date($userId, $date);
$log = get_daily_log($userId, $date);
$meta = phase_meta($phase['phase']);

json_response([
    'ok' => true,
    'date' => $date,
    'date_long' => date_fmt($date, 'l, F j, Y'),
    'relative' => relative_day_label($date),
    'can_edit' => $date <= today(),
    'phase' => [
        'key' => $phase['phase'],
        'label' => $phase['phase_label'],
        'color' => $phase['phase_color'],
        'soft' => $phase['phase_soft'],
    ],
    'cycle_day' => $phase['cycle_day'],
    'period' => [
        'is_actual' => $phase['is_actual_period'],
        'is_predicted' => $phase['is_predicted_period'],
        'is_fertile' => $phase['is_fertile'],
        'is_ovulation' => $phase['is_ovulation'],
        'flow' => $phase['flow'] ? ucfirst($phase['flow']) : null,
    ],
    'log' => $log ? [
        'mood_id' => (int) ($log['mood_id'] ?? 0),
        'energy_level' => $log['energy_level'] !== null ? (int) $log['energy_level'] : null,
        'pain_level' => $log['pain_level'] !== null ? (int) $log['pain_level'] : null,
        'notes' => (string) ($log['notes'] ?? ''),
        'symptom_ids' => array_map('intval', $log['symptom_ids']),
        'mood_icon' => $log['mood_icon'] ?? '',
    ] : null,
]);
