<?php
/**
 * Floora – add or edit a reminder.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    redirect('../reminders.php');
}

require_csrf();

$user = current_user();
$userId = (int) $user['id'];
$id = (int) post('id', 0);

$title = trim((string) post('title', ''));
$type = (string) post('type', 'period');
$remindOn = trim((string) post('remind_on', ''));
$daysBefore = (int) post('days_before', 0);
$time = trim((string) post('time_of_day', '09:00'));
$message = trim((string) post('message', ''));
$enabled = post('is_enabled', '0') === '1' ? 1 : 0;

$errors = [];

if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
    $errors[] = 'Please give the reminder a title (2–120 characters).';
}
if (!in_array($type, ['period', 'ovulation', 'custom'], true)) {
    $type = 'period';
}
if ($type === 'custom' && !valid_date_str($remindOn)) {
    $errors[] = 'Please choose a valid date for this custom reminder.';
}
if ($type !== 'custom') {
    $remindOn = '';
}
if ($daysBefore < 0 || $daysBefore > 14) {
    $daysBefore = 0;
}
if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
    $errors[] = 'Please choose a valid time.';
} else {
    [$hours, $minutes] = array_map('intval', explode(':', $time));
    if ($hours > 23 || $minutes > 59) {
        $errors[] = 'Please choose a valid time.';
    } else {
        $time = sprintf('%02d:%02d:00', $hours, $minutes);
    }
}
if (mb_strlen($message) > 255) {
    $errors[] = 'The reminder message must be 255 characters or fewer.';
}

if ($id > 0) {
    $check = db()->prepare('SELECT id FROM reminders WHERE id = ? AND user_id = ? LIMIT 1');
    $check->execute([$id, $userId]);
    if (!$check->fetch()) {
        flash('error', 'That reminder could not be found.');
        redirect('../reminders.php');
    }
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('../reminders.php');
}

try {
    if ($id > 0) {
        $stmt = db()->prepare(
            'UPDATE reminders
             SET title = ?, type = ?, remind_on = ?, days_before = ?, time_of_day = ?, message = ?, is_enabled = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $title,
            $type,
            $remindOn !== '' ? $remindOn : null,
            $daysBefore,
            $time,
            $message !== '' ? $message : null,
            $enabled,
            $id,
            $userId,
        ]);
        flash('success', 'Reminder updated.');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO reminders (user_id, title, type, remind_on, days_before, time_of_day, message, is_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $title,
            $type,
            $remindOn !== '' ? $remindOn : null,
            $daysBefore,
            $time,
            $message !== '' ? $message : null,
            $enabled,
        ]);
        flash('success', 'Reminder added.');
    }
} catch (PDOException $exception) {
    flash('error', 'Could not save this reminder. Please try again.');
}

redirect('../reminders.php');
