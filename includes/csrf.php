<?php
/**
 * Floora – CSRF protection.
 */
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token = null): bool
{
    $token ??= $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($token)
        && $token !== ''
        && hash_equals(csrf_token(), $token);
}

function require_csrf(): void
{
    if (csrf_valid()) {
        return;
    }

    if (wants_json()) {
        json_response(['ok' => false, 'message' => 'Your session expired. Please refresh the page and try again.'], 419);
    }

    http_response_code(419);
    exit('Your session expired. Please go back, refresh the page and try again.');
}
