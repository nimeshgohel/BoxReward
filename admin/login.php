<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';
if (($u = current_user()) && $u['role'] === 'admin') redirect('admin/index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]); $admin = $stmt->fetch();
    if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
        login_user($admin); redirect('admin/index.php');
    }
    $error = 'Invalid admin email or password.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin login · BoxReward</title><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>"></head><body class="admin-auth"><main class="admin-auth-card"><a class="admin-auth-logo" href="<?= e(url()) ?>"><span class="brand-mark">B</span> BoxReward</a><div class="auth-kicker">ADMINISTRATOR ACCESS</div><h1>Welcome back</h1><p>Sign in to manage your loyalty program, customers and rewards.</p><?php if($error): ?><div class="auth-error" role="alert"><?= e($error) ?></div><?php endif; ?><form method="post"><?= csrf_field() ?><div class="auth-field"><label for="email">Admin email</label><input id="email" required type="email" name="email" autocomplete="username" placeholder="admin@example.com"></div><div class="auth-field"><label for="password">Password</label><input id="password" required type="password" name="password" autocomplete="current-password" placeholder="Enter your password"></div><button class="admin-btn admin-btn-dark" type="submit">Sign in to dashboard →</button></form><a class="auth-back" href="<?= e(url()) ?>">← Back to website</a></main></body></html>