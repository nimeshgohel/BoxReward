<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();

$errors = [];
$email = '';

if (is_post()) {
    csrf_verify();
    $email = strtolower(post('email'));
    $password = post_raw('password');
    $bucket = 'login:' . $email . '|' . client_ip();

    $ipOk   = rate_limit_hit('login-ip:' . client_ip(), 30, 900);
    $userOk = rate_limit_hit($bucket, 5, 900);

    if (!$ipOk || !$userOk) {
        log_fraud(null, 'login_rate_limit', 'medium', 'Sign-in attempt limit reached');
        $errors[] = 'Too many sign-in attempts. Wait 15 minutes and try again.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $valid = password_verify($password, $user['password_hash']);
        } else {
            password_hash($password, PASSWORD_DEFAULT); // similar work, so timing does not reveal accounts
            $valid = false;
        }

        if ($user && $valid && (int) $user['is_active'] === 1 && $user['role'] === 'customer') {
            rate_limit_clear($bucket);
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $user['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([$user['password_hash'], $user['id']]);
            }
            login_user($user);
            redirect(isset($_SESSION['pending_code']) ? 'customer/scan.php' : 'customer/dashboard.php');
        }
        $errors[] = 'Email or password is incorrect, or the account is not active.';
    }
}

$title = 'Sign in';
$layout = 'auth';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="panel">
        <h1>Sign in</h1>
        <p><?= isset($_SESSION['pending_code']) ? 'Your code is saved. Sign in to collect the points.' : 'See your points and rewards.' ?></p>
        <?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
        <form method="post" data-loading>
            <?= csrf_field() ?>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="username"></div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
            <button class="btn btn-dark btn-block btn-lg">Sign in</button>
        </form>
        <p class="form-foot">
            <a class="link" href="<?= e(url('auth/forgot.php')) ?>">Forgot password?</a>
            <a class="link" href="<?= e(url('auth/register.php')) ?>">Create account</a>
        </p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php';
