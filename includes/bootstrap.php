<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/csrf.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/icons.php';

ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/app.log');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $message = 'Something went wrong on our side. Please try again in a moment.';
    if ($e instanceof PDOException && APP_DEBUG) {
        $message = 'Database error: ' . $e->getMessage();
    }
    if (wants_json()) {
        json_response(['ok' => false, 'message' => $message], 500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>BoxReward</title>'
        . '<div style="font-family:sans-serif;max-width:32rem;margin:15vh auto;padding:1rem">'
        . '<h1>We could not load this page</h1><p>' . e($message) . '</p>'
        . '<p>Setting up for the first time? Start MySQL in XAMPP and import the two files in the database folder.</p></div>';
    exit;
});

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    start_secure_session();
}
