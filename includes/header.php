<?php
/** Expects optional $title and $layout ('public' | 'customer' | 'auth'). */
$layout = $layout ?? 'public';
$title  = $title ?? APP_NAME;
$viewer = current_user();
$here   = basename($_SERVER['SCRIPT_NAME']);
$nav = [
    'dashboard.php' => ['Home', 'home'],
    'rewards.php'   => ['Rewards', 'gift'],
    'scan.php'      => ['Scan', 'scan'],
    'history.php'   => ['History', 'clock'],
    'profile.php'   => ['Profile', 'user'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <?php if ($layout === 'customer'): ?>
    <link rel="stylesheet" href="<?= e(asset('css/customer.css')) ?>">
    <?php endif; ?>
</head>
<body class="layout-<?= e($layout) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= e(url($viewer ? 'customer/dashboard.php' : 'index.php')) ?>">
            <img src="<?= e(asset('images/favicon.svg')) ?>" alt="" width="34" height="34"><span><?= e(APP_NAME) ?></span>
        </a>
        <?php if ($layout === 'customer' && $viewer): ?>
            <nav class="mainnav" aria-label="Main">
                <?php foreach ($nav as $file => [$label, $ico]): ?>
                    <a href="<?= e(url('customer/' . $file)) ?>" <?= $here === $file ? 'aria-current="page"' : '' ?>>
                        <?= icon($ico) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="topbar-actions">
                <span class="points-chip" title="Available points"><b data-balance><?= number_format((int) $viewer['points_balance']) ?></b> pts</span>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="icon-btn" title="Sign out" aria-label="Sign out"><?= icon('logout') ?></button>
                </form>
            </div>
        <?php else: ?>
            <div class="topbar-actions">
                <?php if ($viewer): ?>
                    <a class="btn btn-dark" href="<?= e(url('customer/dashboard.php')) ?>">Open my account</a>
                <?php else: ?>
                    <a class="btn btn-plain" href="<?= e(url('auth/login.php')) ?>">Sign in</a>
                    <a class="btn btn-dark" href="<?= e(url('auth/register.php')) ?>">Create account</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>
<div class="toasts" aria-live="polite">
    <?php foreach (take_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>" role="status">
            <span><?= e($f['message']) ?></span>
            <button type="button" data-dismiss aria-label="Dismiss">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<main id="main">
