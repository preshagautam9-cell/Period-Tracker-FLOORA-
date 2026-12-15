<?php
/**
 * Floora – delete a reminder.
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

if ($id <= 0) {
    flash('error', 'Invalid reminder.');
    redirect('../reminders.php');
}

$stmt = db()->prepare('DELETE FROM reminders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);

flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Reminder deleted.' : 'That reminder could not be found.');
redirect('../reminders.php');
