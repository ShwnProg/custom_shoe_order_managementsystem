<?php
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found | SOLEFORM</title>
    <link rel="icon" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/storefront.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header"><div class="container site-header__inner">
        <a class="site-logo" href="<?= htmlspecialchars(storefront_url(), ENT_QUOTES, 'UTF-8') ?>">
            <span class="site-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="" width="36" height="36"></span>
            <span>SOLEFORM</span>
        </a>
    </div></header>
    <main id="main-content" class="shop-page">
        <header class="shop-header"><div class="container">
            <p class="shop-caption">404</p>
            <h1>Page not found.</h1>
            <p class="shop-header__subtitle">Choose a page below to continue.</p>
        </div></header>
        <div class="container">
            <p><a class="btn-primary" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>">Browse the shop</a></p>
            <p><a href="<?= htmlspecialchars(storefront_url(), ENT_QUOTES, 'UTF-8') ?>">Return home</a></p>
        </div>
    </main>
</body>
</html>
