<?php
declare(strict_types=1);

function start_secure_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('boxreward_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();

    if (isset($_SESSION['user_id'], $_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > SESSION_IDLE_SECONDS) {
        logout_user();
        session_start();
        flash('info', 'You were signed out after 30 minutes without activity.');
    }
    $_SESSION['last_seen'] = time();
}

/** Changes whenever the password changes, which ends older sessions. */
function password_signature(string $hash): string
{
    return hash('sha256', $hash);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['pw_sig']  = password_signature($user['password_hash']);
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'],
            'httponly' => $p['httponly'], 'samesite' => $p['samesite'],
        ]);
    }
    session_destroy();
}

/** Loaded fresh from the database, so deactivation takes effect immediately. */
function current_user(bool $refresh = false): ?array
{
    static $user = false;
    if ($user === false || $refresh) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $row = $stmt->fetch();
            if ($row && (int) $row['is_active'] === 1
                && hash_equals(password_signature($row['password_hash']), $_SESSION['pw_sig'] ?? '')) {
                $user = $row;
            } else {
                unset($_SESSION['user_id'], $_SESSION['pw_sig']);
            }
        }
    }
    return $user;
}

function require_customer(): array
{
    $user = current_user();
    if ($user === null) {
        if (wants_json()) {
            json_response(['ok' => false, 'message' => 'Sign in to continue.', 'login' => url('auth/login.php')], 401);
        }
        flash('info', 'Sign in to continue.');
        redirect('auth/login.php');
    }
    if ($user['role'] !== 'customer') {
        http_response_code(403);
        exit('This area is for customer accounts.');
    }
    return $user;
}

function require_guest(): void
{
    if (current_user() !== null) {
        redirect('customer/dashboard.php');
    }
}
