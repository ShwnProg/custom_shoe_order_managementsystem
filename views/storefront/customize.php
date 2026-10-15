<?php
// Render through the stable root entry point, not this implementation URL.
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}

// Public mock storefront; existing customer routes retain their authentication.
require_once __DIR__ . '/../../config/paths.php';
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Customize | SOLEFORM</title>
        <link rel="icon" href="src/images/soleform-mark.png" />
        <link rel="stylesheet" href="src/css/storefront.css" />
        <link rel="stylesheet" href="src/css/studio.css" /><link rel="stylesheet" href="src/css/workspace.css" />
        <script type="module" src="src/js/studio/ui.js"></script>
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to content</a>
        <header class="site-header">
            <div class="container site-header__inner">
                <a class="site-logo" href="index.php" aria-label="Soleform customer home">
                    <span class="site-logo__mark"
                        ><img src="src/images/soleform-mark.png" alt="" width="36" height="36"
                    /></span>
                    <span>SOLEFORM</span>
                </a>

                <nav class="desktop-nav" aria-label="Customer navigation">
                    <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Shop</a>
                    <a href="views/customer/orders.php">My Orders</a>
                    <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>">Saved Designs</a>
                    <a href="views/customer/profile.php">Profile</a>
                </nav>

                <div class="site-header__actions">
                    <button class="icon-button" type="button" aria-label="Notifications">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                            <path d="M10 21h4" />
                        </svg>
                    </button>
                    <a class="icon-button" href="<?= htmlspecialchars(storefront_url('cart'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Shopping cart">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="9" cy="20" r="1" />
                            <circle cx="19" cy="20" r="1" />
                            <path
                                d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 8H6"
                            /></svg
                        ><span class="detail-cart-count" data-cart-count="" hidden>0</span>
                    </a>
                    <button class="account-chip" type="button" aria-label="Open account menu">
                        <span class="account-chip__avatar">AM</span>
                        <span><strong>Alex</strong><small>Customer</small></span>
                    </button>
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
                ><svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1" />
                    <rect x="14" y="3" width="7" height="7" rx="1" />
                    <rect x="3" y="14" width="7" height="7" rx="1" />
                    <rect x="14" y="14" width="7" height="7" rx="1" /></svg
                ><span>Shop</span></a
            >
            <a href="views/customer/orders.php"
                ><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 8h12l1 13H5L6 8Z" />
                    <path d="M9 9V6a3 3 0 0 1 6 0v3" /></svg
                ><span>My Orders</span></a
            >
            <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>"
                ><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"
                    /></svg
                ><span>Saved</span></a
            >
            <a href="<?= htmlspecialchars(storefront_url('cart'), ENT_QUOTES, 'UTF-8') ?>"
                ><svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="9" cy="20" r="1" />
                    <circle cx="19" cy="20" r="1" />
                    <path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 8H6" /></svg
                ><span>Cart <b data-cart-count="" hidden>0</b></span></a
            >
            <a href="views/customer/profile.php"
                ><svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" /></svg
                ><span>Profile</span></a
            >
        </nav>
        <noscript
            ><p class="container">Enable JavaScript to use the SOLEFORM design studio.</p></noscript
        >
    </body>
</html>
