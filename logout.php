<?php
/**
 * Floora – sign out (POST + CSRF protected).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!is_post()) {
    redirect('dashboard.php');
}

require_csrf();
auth_logout();
flash('info', 'You have been signed out. Take care of yourself.');
redirect('login.php');
