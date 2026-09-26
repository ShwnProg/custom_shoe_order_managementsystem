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
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/auth.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script src="https://kit.fontawesome.com/9ce5eb746c.js" crossorigin="anonymous"></script>
</head>
<body data-base-url="<?= htmlspecialchars(app_base_url(), ENT_QUOTES, 'UTF-8') ?>">
    <?= $content ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= htmlspecialchars(app_url('src/js/auth.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php if (($title ?? '') === 'Login'): ?>
        <script src="<?= htmlspecialchars(app_url('src/js/login.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php elseif (($title ?? '') === 'Register'): ?>
        <script src="<?= htmlspecialchars(app_url('src/js/register.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
</body>
</html>
