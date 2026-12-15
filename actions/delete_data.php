<?php
/**
 * Floora – erase all cycle data but keep the account.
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
    flash('error', 'Type DELETE exactly to confirm you want to erase your data.');
    redirect('../settings.php');
}

$stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$hash = (string) $stmt->fetchColumn();

if (!password_verify($password, $hash)) {
    flash('error', 'Your password is incorrect. Data was not deleted.');
    redirect('../settings.php');
}

$pdo = db();

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM daily_logs WHERE user_id = ?')->execute([$userId]);
    $pdo->prepare('DELETE FROM periods WHERE user_id = ?')->execute([$userId]);
    $pdo->prepare('DELETE FROM reminders WHERE user_id = ?')->execute([$userId]);
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Could not erase your data. Please try again.');
    redirect('../settings.php');
}

flash('success', 'All of your cycle data has been permanently erased. Your account is still active.');
redirect('../settings.php');
