<?php
/**
 * Floora – add or edit a period record.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    redirect('../tracking.php');
}

require_csrf();

$user = current_user();
$userId = (int) $user['id'];
$id = (int) post('id', 0);
$start = trim((string) post('start_date'));
$end = trim((string) post('end_date'));
$flow = (string) post('flow', 'medium');
$notes = trim((string) post('notes', ''));

$errors = [];
$back = 'tracking.php' . ($id > 0 ? '?edit=' . $id : '');

if (!valid_date_str($start)) {
    $errors[] = 'Please choose a valid start date.';
}
if ($end !== '' && !valid_date_str($end)) {
    $errors[] = 'Please choose a valid end date, or leave it empty.';
}
if ($start !== '' && $end !== '' && valid_date_str($start) && valid_date_str($end)) {
    if ($end < $start) {
        $errors[] = 'The end date cannot be before the start date.';
    } elseif (days_between($start, $end) + 1 > 15) {
        $errors[] = 'A period record cannot be longer than 15 days.';
    }
}
if ($start !== '' && valid_date_str($start) && $start > add_days(today(), 1)) {
    $errors[] = 'You cannot log a period that starts in the future.';
}
if (!in_array($flow, ['light', 'medium', 'heavy'], true)) {
    $flow = 'medium';
}
if (mb_strlen($notes) > 255) {
    $errors[] = 'Notes must be 255 characters or fewer.';
}

if ($id > 0) {
    $check = db()->prepare('SELECT id FROM periods WHERE id = ? AND user_id = ? LIMIT 1');
    $check->execute([$id, $userId]);
    if (!$check->fetch()) {
        flash('error', 'That period record could not be found.');
        redirect('../tracking.php');
    }
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect($back);
}

$endValue = $end !== '' ? $end : null;
$notesValue = $notes !== '' ? $notes : null;

try {
    if ($id > 0) {
        $stmt = db()->prepare(
            'UPDATE periods SET start_date = ?, end_date = ?, flow = ?, notes = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$start, $endValue, $flow, $notesValue, $id, $userId]);
        flash('success', 'Period updated.');
    } else {
        $stmt = db()->prepare(
            'INSERT INTO periods (user_id, start_date, end_date, flow, notes)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $start, $endValue, $flow, $notesValue]);
        flash('success', 'Period saved. Your predictions have been refreshed.');
    }
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        flash('error', 'A period starting on ' . date_fmt($start) . ' is already logged. Edit that record instead.');
    } else {
        flash('error', 'Could not save this period. Please try again.');
    }
}

redirect('../tracking.php');
