<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();

if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    if (rate_limit_hit('forgot:' . client_ip(), 5, 900)) {
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1 AND role = 'customer'");
        $stmt->execute([$email]);
        if ($id = $stmt->fetchColumn()) {
            $token = bin2hex(random_bytes(32));
            db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$id]);
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([$id, hash('sha256', $token), now(1800)]);
            // No mail server locally: the link is written to a file the web server will not serve.
            $link = rtrim(env('APP_URL', 'http://localhost/BoxReward'), '/') . '/auth/reset.php?token=' . $token;
            file_put_contents(BASE_PATH . '/storage/mail.log', '[' . now() . "] Password reset for user {$id}: {$link}\n", FILE_APPEND | LOCK_EX);
        }
    }
    flash('info', 'If that email has an account, a reset link has been created. It works for 30 minutes.');
    redirect('auth/forgot.php');
}

$title = 'Forgot password';
$layout = 'auth';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="panel">
        <h1>Reset your password</h1>
        <p>Enter your email to request a reset link.</p>
        <form method="post" data-loading>
            <?= csrf_field() ?>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="email"></div>
            <button class="btn btn-dark btn-block btn-lg">Request reset link</button>
        </form>
        <p class="hint">Local demo: no email is sent. Open storage/mail.log in the project folder to find the link.</p>
        <p class="form-foot"><a class="link" href="<?= e(url('auth/login.php')) ?>">Back to sign in</a></p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php';
