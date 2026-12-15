<?php
/**
 * Floora – entry point.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

redirect('login.php');
