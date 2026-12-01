<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (user()) redirect(app_url('/dashboard.php'));
$title='Welcome'; require __DIR__.'/includes/header.php';
?><section class="py-5 text-center"><h1 class="display-5 fw-bold">Banking, made simple.</h1><p class="lead muted">A secure local demo banking system for XAMPP.</p><a class="btn btn-primary btn-lg" href="<?=e(app_url('/register.php'))?>">Open an account</a> <a class="btn btn-outline-primary btn-lg" href="<?=e(app_url('/login.php'))?>">Sign in</a></section><div class="text-center small"><a href="<?=e(app_url('/admin/login.php'))?>">Administrator portal</a></div><?php require __DIR__.'/includes/footer.php'; ?>
