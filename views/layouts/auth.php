<?php
if (!isset($content)) {
    header("Location: /views/auth/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? "Soleform", ENT_QUOTES, "UTF-8") ?></title>
    <link rel="stylesheet" href="/assets/style.css">
    <script src="https://kit.fontawesome.com/9ce5eb746c.js" crossorigin="anonymous"></script>
</head>
<body>
    <?= $content ?>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/assets/script.js"></script>
    <?php if (($title ?? '') === 'Login'): ?>
        <script src="/assets/login.js"></script>
    <?php elseif (($title ?? '') === 'Register'): ?>
        <script src="/assets/register.js"></script>
    <?php endif; ?>
</body>
</html>
