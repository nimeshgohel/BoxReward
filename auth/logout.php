<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';

if (is_post()) {
    csrf_verify();
    logout_user();
    start_secure_session();
    flash('success', 'You are signed out.');
}
redirect('auth/login.php');
