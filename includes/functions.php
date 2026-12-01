<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function now(int $offsetSeconds = 0): string
{
    return date('Y-m-d H:i:s', time() + $offsetSeconds);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Returns a trimmed string from POST. Arrays and missing values become ''. */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Passwords are read without trimming. */
function post_raw(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(self), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; script-src 'self' https://cdnjs.cloudflare.com; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data: blob:; media-src 'self' blob:; connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"
    );
}

function client_ip(): string
{
    // REMOTE_ADDR only: forwarded headers can be forged by the client.
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function setting(string $key, int $default): int
{
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false ? $default : max(1, (int) $value);
}

/**
 * Records one attempt, then checks the count. Writing first means parallel
 * requests cannot all slip under the limit.
 */
function rate_limit_hit(string $bucket, int $max, int $windowSeconds): bool
{
    $bucket = hash('sha256', $bucket);
    db()->prepare('INSERT INTO rate_limits (bucket, created_at) VALUES (?, ?)')->execute([$bucket, now()]);
    $stmt = db()->prepare('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?');
    $stmt->execute([$bucket, now(-$windowSeconds)]);
    $count = (int) $stmt->fetchColumn();
    if (random_int(1, 100) === 1) {
        db()->prepare('DELETE FROM rate_limits WHERE created_at < ?')->execute([now(-86400)]);
    }
    return $count <= $max;
}

function rate_limit_clear(string $bucket): void
{
    db()->prepare('DELETE FROM rate_limits WHERE bucket = ?')->execute([hash('sha256', $bucket)]);
}

function log_fraud(?int $userId, string $type, string $severity, string $details, ?string $code = null): void
{
    // Only a masked form of the submitted code is stored.
    $masked = $code === null || $code === '' ? null : substr($code, 0, 8) . '****';
    db()->prepare(
        'INSERT INTO fraud_logs (user_id, event_type, severity, code_hint, details, ip_address, user_agent, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $userId, $type, $severity, $masked, $details, client_ip(),
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255), now(),
    ]);
}

/** Returns a list of problems; an empty list means the password is acceptable. */
function password_problems(string $password): array
{
    $problems = [];
    if (strlen($password) < 8) {
        $problems[] = 'Use at least 8 characters.';
    }
    if (strlen($password) > 72) {
        $problems[] = 'Use 72 characters or fewer.';
    }
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
        $problems[] = 'Include an uppercase letter, a lowercase letter and a number.';
    }
    return $problems;
}

function format_date(string $value): string
{
    return date('d M Y, g:i a', strtotime($value));
}
