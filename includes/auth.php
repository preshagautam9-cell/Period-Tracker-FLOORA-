<?php
/**
 * Floora – session authentication helpers.
 */
declare(strict_types=1);

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['user_id']);

        return null;
    }

    $user = $row;

    return $user;
}

function require_login(): void
{
    $user = current_user();
    $base = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/actions/') ? '../' : '';

    if ($user === null) {
        if (wants_json()) {
            json_response(['ok' => false, 'message' => 'Your session expired. Please sign in again.'], 401);
        }
        $target = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
        $_SESSION['intended'] = $target;
        flash('info', 'Please sign in to continue.');
        redirect($base . 'login.php');
    }

    // Idle timeout: 12 hours.
    $lastSeen = (int) ($_SESSION['last_seen'] ?? time());
    if (time() - $lastSeen > 60 * 60 * 12) {
        auth_logout();
        if (wants_json()) {
            json_response(['ok' => false, 'message' => 'Your session timed out. Please sign in again.'], 401);
        }
        flash('info', 'Your session timed out. Please sign in again.');
        redirect($base . 'login.php');
    }
    $_SESSION['last_seen'] = time();
}

function guest_only(): void
{
    if (current_user() !== null) {
        redirect('dashboard.php');
    }
}

function auth_login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['login_at']  = time();
    $_SESSION['last_seen'] = time();
    unset($_SESSION['login_attempts']);
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?: '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_regenerate_id(true);
}

/** Simple brute-force throttle. */
function login_throttled(): bool
{
    $attempts = $_SESSION['login_attempts'] ?? [];
    $attempts = array_values(array_filter($attempts, static fn ($t) => $t > time() - 600));

    return count($attempts) >= 6;
}

function login_failed(): void
{
    $attempts   = $_SESSION['login_attempts'] ?? [];
    $attempts[] = time();
    $_SESSION['login_attempts'] = array_slice($attempts, -10);
}
