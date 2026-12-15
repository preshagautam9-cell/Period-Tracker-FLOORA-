<?php
/**
 * Floora – small shared helpers (escaping, dates, formatting, flash).
 */
declare(strict_types=1);

/** Escape output for HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function wants_json(): bool
{
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $xhr    = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return $xhr === 'xmlhttprequest' || str_contains($accept, 'application/json');
}

function post(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}

function query(string $key, mixed $default = ''): mixed
{
    return $_GET[$key] ?? $default;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/* ------------------------------------------------------------
 * Dates
 * ---------------------------------------------------------- */

function today(): string
{
    return date('Y-m-d');
}

function valid_date_str(?string $date): bool
{
    if (!is_string($date) || $date === '') {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $dt instanceof DateTimeImmutable && $dt->format('Y-m-d') === $date;
}

function date_obj(string $date): DateTimeImmutable
{
    return new DateTimeImmutable($date . ' 00:00:00');
}

function date_fmt(?string $date, string $format = 'M j, Y'): string
{
    if (!$date || !valid_date_str($date)) {
        return '—';
    }

    return date_obj($date)->format($format);
}

function add_days(string $date, int $days): string
{
    $sign = $days >= 0 ? '+' : '';

    return date_obj($date)->modify($sign . $days . ' days')->format('Y-m-d');
}

/** Whole days from $from to $to (positive when $to is later). */
function days_between(string $from, string $to): int
{
    return (int) date_obj($from)->diff(date_obj($to))->format('%r%a');
}

function fmt_time(?string $time): string
{
    if (!$time) {
        return '—';
    }
    $ts = strtotime($time);

    return $ts ? date('g:i A', $ts) : '—';
}

function month_title(string $ym): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m', $ym);

    return $dt ? $dt->format('F Y') : $ym;
}

function relative_day_label(string $date): string
{
    $t = today();
    if ($date === $t) {
        return 'Today';
    }
    if ($date === add_days($t, -1)) {
        return 'Yesterday';
    }
    if ($date === add_days($t, 1)) {
        return 'Tomorrow';
    }

    return date_fmt($date, 'D, M j');
}

function ordinal(int $n): string
{
    $suffix = 'th';
    if ($n % 100 < 11 || $n % 100 > 13) {
        $suffix = match ($n % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }

    return $n . $suffix;
}

function plural(int $n, string $singular, ?string $plural = null): string
{
    return $n === 1 ? $singular : ($plural ?? $singular . 's');
}

function clamp_num(float $value, float $min, float $max): float
{
    return max($min, min($max, $value));
}

/* ------------------------------------------------------------
 * Text / UI
 * ---------------------------------------------------------- */

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $parts = array_values(array_filter($parts));
    if (count($parts) === 0) {
        return 'F';
    }
    $first = mb_substr($parts[0], 0, 1);
    $last  = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

    return mb_strtoupper($first . $last);
}

function first_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];

    return $parts[0] ?? $name;
}

function greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) {
        return 'Good morning';
    }
    if ($hour < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
}

function excerpt(?string $text, int $length = 120): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    return mb_strimwidth($text, 0, $length, '…');
}

function selected_attr(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked_attr(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' checked' : '';
}

/** JSON that is safe to print inside a <script> tag. */
function json_for_js(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
