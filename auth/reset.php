<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();

// Move the token out of the address bar and into the session.
if (isset($_GET['token']) && is_string($_GET['token'])) {
    $_SESSION['reset_token'] = $_GET['token'];
    redirect('auth/reset.php');
}

$find = db()->prepare('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?');
$find->execute([hash('sha256', $_SESSION['reset_token'] ?? ''), now()]);
$reset = $find->fetch();
if (!$reset) {
    flash('error', 'That reset link has expired or was already used. Request a new one.');
    redirect('auth/forgot.php');
}

$errors = [];
if (is_post()) {
    csrf_verify();
    $password = post_raw('password');
    $errors = password_problems($password);
    if ($password !== post_raw('password_confirm')) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors) {
        $used = db()->prepare('UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL');
        $used->execute([now(), $reset['id']]);
        if ($used->rowCount() === 1) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        }
        unset($_SESSION['reset_token']);
        flash('success', 'Password changed. Sign in with the new one.');
        redirect('auth/login.php');
    }
}

$title = 'Choose a new password';
$layout = 'auth';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="panel">
        <h1>Choose a new password</h1>
        <?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
        <form method="post" data-loading>
            <?= csrf_field() ?>
            <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></div>
            <div class="field"><label for="password_confirm">Repeat new password</label><input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password"></div>
            <button class="btn btn-green btn-block btn-lg">Change password</button>
        </form>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php';
