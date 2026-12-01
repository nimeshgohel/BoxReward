<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (is_string($sent) && hash_equals(csrf_token(), $sent)) {
        return;
    }
    log_fraud($_SESSION['user_id'] ?? null, 'csrf_failure', 'medium', 'Form sent without a valid security token');
    $message = 'Your session expired. Refresh the page and try again.';
    if (wants_json()) {
        json_response(['ok' => false, 'message' => $message], 403);
    }
    http_response_code(403);
    exit(e($message));
}
