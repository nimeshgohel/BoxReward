<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
require_guest();

$errors = [];
$name = $email = $phone = '';

if (is_post()) {
    csrf_verify();
    $name  = post('name');
    $email = strtolower(post('email'));
    $phone = post('phone');
    $password = post_raw('password');

    if (!rate_limit_hit('register:' . client_ip(), 10, 3600)) {
        $errors[] = 'Too many sign-up attempts. Try again in an hour.';
    } else {
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Enter your name (2 to 100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9 \-]{7,20}$/', $phone)) {
            $errors[] = 'Enter a valid phone number, or leave it empty.';
        }
        $errors = array_merge($errors, password_problems($password));
        if ($password !== post_raw('password_confirm')) {
            $errors[] = 'The two passwords do not match.';
        }
    }

    if (!$errors) {
        try {
            // Role and balance are never taken from the form.
            db()->prepare('INSERT INTO users (name, email, phone, password_hash, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT), now()]);
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            login_user($stmt->fetch());
            flash('success', 'Account created.');
            redirect(isset($_SESSION['pending_code']) ? 'customer/scan.php' : 'customer/dashboard.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors[] = 'An account with this email already exists. Sign in instead.';
        }
    }
}

$title = 'Create account';
$layout = 'auth';
require BASE_PATH . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="panel">
        <h1>Create account</h1>
        <p>Collect points from every box you buy.</p>
        <?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
        <form method="post" data-loading>
            <?= csrf_field() ?>
            <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($name) ?>" required minlength="2" maxlength="100" autocomplete="name"></div>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email"></div>
            <div class="field"><label for="phone">Phone (optional)</label><input id="phone" type="tel" name="phone" value="<?= e($phone) ?>" maxlength="20" autocomplete="tel"></div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
                <span class="hint">At least 8 characters, with upper case, lower case and a number.</span></div>
            <div class="field"><label for="password_confirm">Repeat password</label><input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password"></div>
            <button class="btn btn-green btn-block btn-lg">Create account</button>
        </form>
        <p class="form-foot"><span>Already registered? <a class="link" href="<?= e(url('auth/login.php')) ?>">Sign in</a></span></p>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php';
