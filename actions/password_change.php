<?php
/**
 * Floora – change password.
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

$current = (string) post('current_password', '');
$new = (string) post('new_password', '');
$confirm = (string) post('new_password_confirm', '');

$errors = [];

if ($current === '') {
    $errors[] = 'Please enter your current password.';
}
if (mb_strlen($new) < 8) {
    $errors[] = 'Your new password needs at least 8 characters.';
} elseif (mb_strlen($new) > 72) {
    $errors[] = 'Please choose a password shorter than 72 characters.';
} elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
    $errors[] = 'Use at least one letter and one number in your new password.';
}
if ($new !== $confirm) {
    $errors[] = 'The two new passwords do not match.';
}

if (!$errors) {
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $hash = (string) $stmt->fetchColumn();

    if (!password_verify($current, $hash)) {
        $errors[] = 'Your current password is incorrect.';
    } elseif (password_verify($new, $hash)) {
        $errors[] = 'Please choose a password different from your current one.';
    }
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('../settings.php');
}

$stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
$stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);

flash('success', 'Password changed. Use your new password next time you sign in.');
redirect('../settings.php');
