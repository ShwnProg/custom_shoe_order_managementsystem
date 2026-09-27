<?php
require_once __DIR__ . "/../../config/paths.php";

if (!isset($content)) {
    header("Location: " . app_url("views/auth/login.php"));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? "Soleform", ENT_QUOTES, "UTF-8") ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/auth.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="https://kit.fontawesome.com/9ce5eb746c.js" crossorigin="anonymous"></script>
</head>
<body data-base-url="<?= htmlspecialchars(app_base_url(), ENT_QUOTES, 'UTF-8') ?>">
    <?= $content ?>

    <div class="auth-loader" data-auth-loader hidden aria-hidden="true">
        <div class="auth-loader__card" role="status" aria-live="polite" aria-atomic="true">
            <span class="auth-loader__mark" aria-hidden="true">
                <img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="">
            </span>
            <p class="auth-loader__eyebrow">SOLEFORM</p>
            <div class="auth-loader__track" aria-hidden="true"><span></span><span></span><span></span></div>
            <p class="auth-loader__title" data-auth-loader-title>Working on it...</p>
            <p class="auth-loader__detail" data-auth-loader-detail>Please keep this window open.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= htmlspecialchars(app_url('src/js/auth.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php if (in_array(($title ?? ''), ['Register', 'Reset Password'], true)): ?>
        <script src="<?= htmlspecialchars(app_url('src/js/password-strength.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
    <?php if (($title ?? '') === 'Login'): ?>
        <script src="https://accounts.google.com/gsi/client" async defer onload="window.initializeGoogleSignIn?.()"></script>
        <script src="<?= htmlspecialchars(app_url('src/js/login.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php elseif (($title ?? '') === 'Register'): ?>
        <script src="<?= htmlspecialchars(app_url('src/js/register.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php elseif (in_array(($title ?? ''), ['Forgot Password', 'Verify Code', 'Reset Password'], true)): ?>
        <script src="<?= htmlspecialchars(app_url('src/js/password-recovery.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
</body>
</html>
