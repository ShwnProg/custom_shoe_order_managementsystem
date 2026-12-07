<?php
// Render through the stable root entry point, not this implementation URL.
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}

// Public mock storefront; existing customer routes retain their authentication.
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../../config/public_customer.php';
redirect_signed_in_storefront('customize');
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Customize | VELTRA</title>
        <link rel="icon" href="assets/brand/veltra-symbol.png" />
        <link rel="stylesheet" href="src/css/storefront.css?v=10" />
        <link rel="stylesheet" href="src/css/studio.css?v=stock-1" /><link rel="stylesheet" href="src/css/workspace.css?v=roboto-1" />
        <script type="module" src="src/js/studio/ui.js?v=profile-address-1"></script>
        <?php require __DIR__ . '/../layouts/components/icons.php'; ?>
</head>
    <body data-request-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <a class="skip-link" href="#main-content">Skip to content</a>
        <header class="site-header">
            <div class="container site-header__inner">
                <a class="site-logo" href="index.php" aria-label="VELTRA customer home">
                    <span class="site-logo__mark"
                        ><img src="assets/brand/veltra-logo.png" alt="VELTRA" width="2026" height="327"
                    /></span>
                </a>

                <nav class="desktop-nav" aria-label="Customer navigation">
                    <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Customize &amp; Shop</a>
                    <a href="views/customer/orders.php">My Orders</a>
                    <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>">Saved Designs</a>
                    <a href="views/customer/profile.php">Profile</a>
                </nav>

                <div class="site-header__actions">
                    <button class="icon-button" type="button" aria-label="Notifications">
                        <?= customer_icon('bell') ?>
                    </button>
                    <a class="icon-button" href="<?= htmlspecialchars(storefront_url('cart'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Shopping cart">
                        <?= customer_icon('cart') ?><span class="detail-cart-count" data-cart-count="" hidden>0</span>
                    </a>
                    <?php require __DIR__ . '/guest-account.php'; ?>
                </div>
            </div>
        </header>
        <main id="main-content" class="studio-page" data-studio-page="customize">
            <div id="studio-root" class="container">
                <p class="studio-loading" role="status">Loading customize...</p>
            </div>
        </main>
        <nav class="mobile-nav" aria-label="Mobile customer navigation">
            <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page"
                ><?= customer_icon('customize') ?><span>Customize</span></a
            >
            <a href="views/customer/orders.php"
                ><?= customer_icon('bag') ?><span>My Orders</span></a
            >
            <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= customer_icon('heart') ?><span>Saved</span></a
            >
            <a href="<?= htmlspecialchars(storefront_url('cart'), ENT_QUOTES, 'UTF-8') ?>"
                ><?= customer_icon('cart') ?><span>Cart <b data-cart-count="" hidden>0</b></span></a
            >
            <a href="views/customer/profile.php"
                ><?= customer_icon('user') ?><span>Profile</span></a
            >
        </nav>
        <noscript
            ><p class="container">Enable JavaScript to use the VELTRA design studio.</p></noscript
        >
    </body>
</html>
