<?php
/**
 * Floora – download a personal data export (JSON).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$user = current_user();
$userId = (int) $user['id'];

$settings = fetch_settings($userId);

$periodStmt = db()->prepare('SELECT start_date, end_date, flow, notes FROM periods WHERE user_id = ? ORDER BY start_date ASC');
$periodStmt->execute([$userId]);
$periods = $periodStmt->fetchAll();

$logStmt = db()->prepare(
    'SELECT dl.id, dl.log_date, m.name AS mood, dl.energy_level, dl.pain_level, dl.notes
     FROM daily_logs dl
     LEFT JOIN moods m ON m.id = dl.mood_id
     WHERE dl.user_id = ?
     ORDER BY dl.log_date ASC'
);
$logStmt->execute([$userId]);
$logs = $logStmt->fetchAll();

$symptomStmt = db()->prepare(
    'SELECT dls.log_id, s.name
     FROM daily_log_symptoms dls
     JOIN daily_logs dl ON dl.id = dls.log_id
     JOIN symptoms s ON s.id = dls.symptom_id
     WHERE dl.user_id = ?
     ORDER BY s.sort_order ASC'
);
$symptomStmt->execute([$userId]);

$symptomMap = [];
foreach ($symptomStmt->fetchAll() as $row) {
    $symptomMap[(int) $row['log_id']][] = $row['name'];
}

$dailyLogs = [];
foreach ($logs as $log) {
    $dailyLogs[] = [
        'date' => $log['log_date'],
        'mood' => $log['mood'],
        'energy_level' => $log['energy_level'] !== null ? (int) $log['energy_level'] : null,
        'pain_level' => $log['pain_level'] !== null ? (int) $log['pain_level'] : null,
        'symptoms' => $symptomMap[(int) $log['id']] ?? [],
        'notes' => $log['notes'],
    ];
}

$export = [
    'app' => 'Floora – Your Cycle Companion',
    'exported_at' => date('c'),
    'account' => [
        'name' => $user['name'],
        'email' => $user['email'],
        'member_since' => $user['created_at'],
    ],
    'cycle_settings' => [
        'cycle_length' => $settings['cycle_length'],
        'period_length' => $settings['period_length'],
        'reminders_enabled' => (bool) $settings['reminders_enabled'],
        'reminder_days_before' => $settings['reminder_days_before'],
        'reminder_time' => $settings['reminder_time'],
    ],
    'periods' => $periods,
    'daily_logs' => $dailyLogs,
    'reminders' => array_map(static function (array $reminder): array {
        return [
            'title' => $reminder['title'],
            'type' => $reminder['type'],
            'remind_on' => $reminder['remind_on'],
            'days_before' => (int) $reminder['days_before'],
            'time_of_day' => $reminder['time_of_day'],
            'message' => $reminder['message'],
            'is_enabled' => (bool) $reminder['is_enabled'],
        ];
    }, reminder_list($userId)),
];

$filename = 'floora-data-' . date('Y-m-d') . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');
echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
