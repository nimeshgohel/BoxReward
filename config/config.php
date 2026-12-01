<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

/** Reads KEY=value pairs from .env (if present). XAMPP defaults are used otherwise. */
function env(string $key, string $default = ''): string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = BASE_PATH . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    return $vars[$key] ?? $default;
}

/** Web path of the project folder, e.g. "/BoxReward" (empty if served from the root). */
function detect_base_url(): string
{
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $docRoot = rtrim($docRoot, '/');
    $root    = str_replace('\\', '/', (string) realpath(BASE_PATH));
    if ($docRoot !== '' && stripos($root, $docRoot) === 0) {
        $relative = trim(substr($root, strlen($docRoot)), '/');
        return $relative === '' ? '' : '/' . implode('/', array_map('rawurlencode', explode('/', $relative)));
    }
    return rtrim((string) parse_url(env('APP_URL', ''), PHP_URL_PATH), '/');
}

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Kolkata'));
define('APP_NAME', 'BoxReward');
define('APP_TAGLINE', 'Scan. Collect. Redeem.');
define('APP_DEBUG', env('APP_DEBUG', 'false') === 'true');
define('BASE_URL', detect_base_url());
define('SESSION_IDLE_SECONDS', 1800);
