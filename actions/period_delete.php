<?php
/**
 * Floora – delete a period record.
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

if ($id <= 0) {
    flash('error', 'Invalid period record.');
    redirect('../tracking.php');
}

$stmt = db()->prepare('DELETE FROM periods WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Period record deleted.');
} else {
    flash('error', 'That period record could not be found.');
}

redirect('../tracking.php');
