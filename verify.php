<?php
/** Target of the QR code. It only remembers the code; claiming needs sign-in and a POST. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/CodeService.php';

$code = CodeService::normalise(is_string($_GET['t'] ?? null) ? $_GET['t'] : '');
if ($code !== null) {
    $_SESSION['pending_code'] = $code;
} else {
    flash('error', 'That link does not contain a valid code. Enter the code from your slip instead.');
}
redirect('customer/scan.php');
