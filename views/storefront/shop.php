<?php
// Render through the stable root entry point, not this implementation URL.
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/custom_requests.php';
$catalog = new Catalog($conn);
$products = $catalog->products();
$publicCatalog = true;
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$shopCategory = is_string($_GET['category'] ?? null) ? $_GET['category'] : 'all';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Customize a shoe template or your own pair, with optional ready-made shoe shopping.">
    <title>Customize &amp; Shop | VELTRA</title>
    <link rel="icon" type="image/png" href="assets/brand/veltra-symbol.png">
    <!-- Font Awesome can be self-hosted with the application assets later. -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="src/css/storefront.css?v=8">
<link rel="stylesheet" href="src/css/product.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="site-logo" href="index.php" aria-label="VELTRA customer home">
                <span class="site-logo__mark"><img src="assets/brand/veltra-logo.png" alt="VELTRA" width="2026" height="327"></span>
            </a>

            <nav class="desktop-nav" aria-label="Customer navigation">
                <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page">Customize &amp; Shop</a>
                <a href="views/customer/orders.php">My Orders</a>
                <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>">Saved Designs</a>
                <a href="views/customer/profile.php">Profile</a>
            </nav>

            <div class="site-header__actions">
                <button class="icon-button" type="button" aria-label="Notifications">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                </button>
                <a class="icon-button" href="#cart" data-open-cart aria-label="Shopping cart"><span class="detail-cart-count" data-cart-count hidden>0</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 8H6"/></svg>
                </a>
                <button class="account-chip" type="button" aria-label="Open account menu">
                    <span class="account-chip__avatar">AM</span>
                    <span><strong>Alex</strong><small>Customer</small></span>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content" class="shop-page">
        <header class="shop-header">
            <div class="container">
                <p class="shop-caption">VELTRA / CUSTOMIZE &amp; SHOP</p>
                <h1>Customize &amp; Shop</h1>
                <p class="shop-header__subtitle">Customize a template or your own shoes. You can also shop ready-made pairs.</p>
            </div>
        </header>

        <div class="shop-layout container">
            <aside class="shop-options" aria-labelledby="shop-options-title">
                <div class="shop-options__header">
                    <p>Create with VELTRA</p>
                    <h2 id="shop-options-title">Make it yours.</h2>
                    <p class="shop-options__description">Start from a shoe template or request customization for shoes you already own.</p>
                </div>
                <ul class="shop-options__grid">
                    <li>
                        <a class="option-card option-card--primary" href="<?= htmlspecialchars(storefront_url('templates'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="option-card__icon"><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i></span>
                            <span class="option-card__content">
                                <span class="option-card__title">Design it yourself</span>
                                <span class="option-card__description">Choose a template and personalize the materials and colors.</span>
                            </span>
                            <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                    <li>
                        <a class="option-card" href="<?= htmlspecialchars(storefront_url('design-request'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="option-card__icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                            <span class="option-card__content">
                                <span class="option-card__title">Customize your pair</span>
                                <span class="option-card__description">Upload a design for your own shoes or a VELTRA pair.</span>
                            </span>
                            <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                </ul>
            </aside>

            <section class="ready-pairs" id="ready-pairs" aria-labelledby="ready-pairs-title">
                <header class="ready-pairs__header">
                    <div>
                        <h2 id="ready-pairs-title">Ready pairs</h2>
                        <p>Prefer a ready-made pair? Shop these styles as shown or request customization.</p>
                    </div>
                    <p class="ready-pairs__count" aria-live="polite"><?= count($products) ?> pairs</p>
                </header>

                <div class="shop-toolbar">
                    <nav class="category-tabs" aria-label="Shop categories">
                        <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop', ['category' => 'all', 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="all" aria-current="page">All</a>
                        <a href="<?= htmlspecialchars(storefront_url('shop', ['category' => 'low-top', 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="low-top">Low top</a>
                        <a href="<?= htmlspecialchars(storefront_url('shop', ['category' => 'high-top', 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="high-top">High top</a>
                        <a href="<?= htmlspecialchars(storefront_url('shop', ['category' => 'slip-on', 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="slip-on">Slip on</a>
                    </nav>
                    <form class="shop-search" method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" role="search"><input type="hidden" name="page" value="shop"><input type="hidden" name="category" value="<?= htmlspecialchars($shopCategory, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <label class="visually-hidden" for="shop-search-input">Search shoes</label>
                        <input id="shop-search-input" type="search" name="q" placeholder="Search shoes" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>">
                    </form>
                </div>

                <?php if (!$products): ?><p>No pairs are available right now.</p><?php endif; ?>
                <ul class="product-grid">
                    <?php foreach ($products as $product) { require __DIR__ . '/../customer/components/catalog-card.php'; } ?>
                </ul>
            </section>
        </div>
    </main>

    <nav class="mobile-nav" aria-label="Mobile customer navigation">
        <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Customize</span></a>
        <a href="views/customer/orders.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg><span>My Orders</span></a>
        <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg><span>Saved</span></a>
        <a href="#cart" data-open-cart><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 8H6"/></svg><span>Cart <b data-cart-count hidden>0</b></span></a>
        <a href="views/customer/profile.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profile</span></a>
    </nav>

    <script src="src/js/shop.js?v=2" defer></script>

<dialog id="static-cart" aria-labelledby="cart-title"><div class="dialog-heading"><h2 id="cart-title">Your cart</h2><button type="button" data-close aria-label="Close cart">&times;</button></div><div id="static-cart-content"></div><p>Prototype cart &middot; No payment or order processing.</p></dialog>
<?php require __DIR__ . '/../customer/components/catalog-data.php'; ?>
<script src="src/js/product-data.js" defer></script>
<script src="src/js/product.js" defer></script>
</body>
</html>
