<?php
/**
 * Floora – save cycle + reminder preferences.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    redirect('../settings.php');
}

require_csrf();

$user = current_user();
$userId = (int) $user['id'];

$cycleLength = (int) post('cycle_length', 28);
$periodLength = (int) post('period_length', 5);
$daysBefore = (int) post('reminder_days_before', 2);
$time = trim((string) post('reminder_time', '09:00'));
$remindersEnabled = post('reminders_enabled', '0') === '1' ? 1 : 0;

$errors = [];

if ($cycleLength < 20 || $cycleLength > 45) {
    $errors[] = 'Cycle length must be between 20 and 45 days.';
}
if ($periodLength < 2 || $periodLength > 10) {
    $errors[] = 'Period length must be between 2 and 10 days.';
}
if ($daysBefore < 0 || $daysBefore > 14) {
    $errors[] = 'Reminder days must be between 0 and 14.';
}
if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
    $errors[] = 'Please choose a valid reminder time.';
} else {
    [$hours, $minutes] = array_map('intval', explode(':', $time));
    if ($hours > 23 || $minutes > 59) {
        $errors[] = 'Please choose a valid reminder time.';
    } else {
        $time = sprintf('%02d:%02d:00', $hours, $minutes);
    }
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('../settings.php');
}

$stmt = db()->prepare(
    'INSERT INTO cycle_settings
        (user_id, cycle_length, period_length, reminders_enabled, reminder_days_before, reminder_time)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        cycle_length = VALUES(cycle_length),
        period_length = VALUES(period_length),
        reminders_enabled = VALUES(reminders_enabled),
        reminder_days_before = VALUES(reminder_days_before),
        reminder_time = VALUES(reminder_time)'
);
$stmt->execute([$userId, $cycleLength, $periodLength, $remindersEnabled, $daysBefore, $time]);

flash('success', 'Your cycle preferences have been updated.');
redirect('../settings.php');
