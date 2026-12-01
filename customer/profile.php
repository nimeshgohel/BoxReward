<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
$user = require_customer();

$errors = [];
if (is_post()) {
    csrf_verify();
    if (post('action') === 'details') {
        $name = post('name');
        $phone = post('phone');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Enter your name (2 to 100 characters).';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9 \-]{7,20}$/', $phone)) {
            $errors[] = 'Enter a valid phone number, or leave it empty.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $user['id']]);
            flash('success', 'Details saved.');
            redirect('customer/profile.php');
        }
    } elseif (post('action') === 'password') {
        $new = post_raw('new_password');
        if (!rate_limit_hit('password:' . $user['id'], 5, 900)) {
            $errors[] = 'Too many attempts. Wait 15 minutes and try again.';
        } elseif (!password_verify(post_raw('current_password'), $user['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } else {
            $errors = password_problems($new);
            if ($new !== post_raw('password_confirm')) {
                $errors[] = 'The two new passwords do not match.';
            }
        }
        if (!$errors) {
            $user['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$user['password_hash'], $user['id']]);
            login_user($user);
            flash('success', 'Password changed.');
            redirect('customer/profile.php');
        }
    }
}

$title = 'Profile';
$layout = 'customer';
require BASE_PATH . '/includes/header.php';
?>
<div class="wrap page narrow">
    <h1>Your profile</h1>
    <?php if ($errors): ?><div class="errors" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <section class="panel">
        <h2>Details</h2>
        <form method="post" data-loading>
            <?= csrf_field() ?><input type="hidden" name="action" value="details">
            <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($user['name']) ?>" required maxlength="100"></div>
            <div class="field"><label for="email">Email</label><input id="email" value="<?= e($user['email']) ?>" disabled><span class="hint">Your email is your sign-in name and cannot be changed here.</span></div>
            <div class="field"><label for="phone">Phone (optional)</label><input id="phone" type="tel" name="phone" value="<?= e($user['phone']) ?>" maxlength="20"></div>
            <button class="btn btn-dark">Save details</button>
        </form>
    </section>
    <section class="panel">
        <h2>Password</h2>
        <form method="post" data-loading>
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="field"><label for="new_password">New password</label><input id="new_password" type="password" name="new_password" required minlength="8" maxlength="72" autocomplete="new-password"></div>
            <div class="field"><label for="password_confirm">Repeat new password</label><input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password"></div>
            <button class="btn btn-dark">Change password</button>
        </form>
    </section>
    <form method="post" action="<?= e(url('auth/logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-outline"><?= icon('logout') ?> Sign out</button></form>
</div>
<?php require BASE_PATH . '/includes/footer.php';
