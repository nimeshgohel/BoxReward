<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/app/services/CodeService.php';
$user = require_customer();

if (is_post()) {
    csrf_verify();
    unset($_SESSION['pending_code']);
    $result = CodeService::claim((int) $user['id'], post('code'));
    if (wants_json()) {
        json_response($result, $result['ok'] ? 200 : 422);
    }
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect('customer/scan.php');
}

$pending = $_SESSION['pending_code'] ?? '';

$title = 'Scan a product';
$layout = 'customer';
$scripts = ['https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js', asset('js/scanner.js')];
require BASE_PATH . '/includes/header.php';
?>
<div class="wrap page">
    <h1>Scan a product</h1>
    <p class="muted">Use the slip inside your box. Points are added as soon as the code is checked.</p>

    <div class="scan-grid">
        <section class="panel">
            <h2>Scan the QR code</h2>
            <div class="viewfinder">
                <div id="reader"></div>
                <div class="viewfinder-idle" id="idle"><?= icon('scan') ?><span>Camera is off</span></div>
            </div>
            <div class="scan-buttons">
                <button type="button" class="btn btn-dark" id="start-camera"><?= icon('camera') ?> Start camera</button>
                <button type="button" class="btn btn-outline" id="stop-camera" hidden>Stop camera</button>
                <label class="btn btn-outline"><?= icon('image') ?> Upload QR photo
                    <input type="file" id="qr-file" accept="image/*" class="visually-hidden">
                </label>
            </div>
        </section>

        <section class="panel">
            <h2>Or type the code</h2>
            <form method="post" id="claim-form" action="<?= e(url('customer/scan.php')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="code">Product code</label>
                    <input id="code" class="code-input" name="code" value="<?= e($pending) ?>" placeholder="BXR-XXXX-XXXX-XXXX" required maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false">
                    <span class="hint"><?= $pending !== '' ? 'Code filled in from your link. Press the button to collect.' : 'Letters and numbers, with or without dashes.' ?></span>
                </div>
                <button class="btn btn-green btn-block btn-lg">Collect points</button>
            </form>
            <p class="error-line" id="claim-error" role="alert" hidden></p>
        </section>
    </div>
</div>

<dialog id="success" class="success-dialog">
    <div class="burst" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><span><?= icon('check') ?></span></div>
    <div class="earned">+<span id="earned">0</span></div>
    <h3 id="success-text"></h3>
    <p>New balance: <strong id="new-balance"></strong> points</p>
    <div class="dialog-actions">
        <button type="button" class="btn btn-plain" data-close>Scan another</button>
        <a class="btn btn-green" href="<?= e(url('customer/rewards.php')) ?>">Browse rewards</a>
    </div>
</dialog>
<?php require BASE_PATH . '/includes/footer.php';
