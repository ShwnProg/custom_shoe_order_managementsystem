<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
$currentUser = require_authenticated_user($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <h1>Hello, <?= htmlspecialchars($currentUser['firstname'], ENT_QUOTES, 'UTF-8') ?></h1>
</body>
</html>
