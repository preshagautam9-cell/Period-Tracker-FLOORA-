<?php
/**
 * Floora – permanently delete the account and every record.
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

$password = (string) post('password', '');
$confirm = trim((string) post('confirm', ''));

if ($confirm !== 'DELETE') {
    flash('error', 'Type DELETE exactly to confirm account deletion.');
    redirect('../settings.php');
}

$stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$hash = (string) $stmt->fetchColumn();

if (!password_verify($password, $hash)) {
    flash('error', 'Your password is incorrect. Your account was not deleted.');
    redirect('../settings.php');
}

try {
    $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$userId]);
} catch (PDOException $exception) {
    flash('error', 'Could not delete your account. Please try again.');
    redirect('../settings.php');
}

auth_logout();
redirect('../login.php?deleted=1');
