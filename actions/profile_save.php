<?php
/**
 * Floora – update name + email.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    redirect('../profile.php');
}

require_csrf();

$user = current_user();
$userId = (int) $user['id'];

$name = trim((string) post('name', ''));
$email = strtolower(trim((string) post('email', '')));

$errors = [];

if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    $errors[] = 'Please enter your name (2–80 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors[] = 'Please enter a valid email address.';
}

if (!$errors) {
    $check = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $check->execute([$email, $userId]);
    if ($check->fetch()) {
        $errors[] = 'That email is already used by another account.';
    }
}

if ($errors) {
    flash('error', implode(' ', $errors));
    redirect('../profile.php');
}

try {
    $stmt = db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
    $stmt->execute([$name, $email, $userId]);
    flash('success', 'Your profile has been updated.');
} catch (PDOException $exception) {
    flash('error', 'Could not update your profile. Please try again.');
}

redirect('../profile.php');
