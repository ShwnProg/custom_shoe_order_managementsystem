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
$shopCategories = $catalog->categories();
$publicCatalog = true;
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$requestedCategory = is_string($_GET['category'] ?? null) ? $_GET['category'] : 'all';
$validCategorySlugs = array_column($shopCategories, 'slug');
$shopCategory = in_array($requestedCategory, $validCategorySlugs, true) ? $requestedCategory : 'all';
require_once __DIR__ . '/../../config/public_customer.php';
redirect_signed_in_storefront('collection');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Customize a shoe template or your own pair, with optional ready-to-wear shoe shopping.">
    <title>Customize &amp; Shop | VELTRA</title>
    <link rel="icon" type="image/png" href="assets/brand/veltra-symbol.png">
    <link rel="stylesheet" href="src/css/storefront.css?v=10">
    <link rel="stylesheet" href="src/css/product.css">
    <link rel="stylesheet" href="src/css/catalog-collection.css?v=3">
    <?php require __DIR__ . '/../layouts/components/icons.php'; ?>
</head>
<body data-request-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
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
                    <?= customer_icon('bell') ?>
                </button>
                <a class="icon-button" href="#cart" data-open-cart aria-label="Shopping cart"><span class="detail-cart-count" data-cart-count hidden>0</span>
                    <?= customer_icon('cart') ?>
                </a>
                <?php require __DIR__ . '/guest-account.php'; ?>
            </div>
        </div>
    </header>

    <main id="main-content" class="shop-page">
        <header class="shop-header">
            <div class="container">
                <p class="shop-caption">VELTRA / CUSTOMIZE &amp; SHOP</p>
                <h1>Customize &amp; Shop</h1>
                <p class="shop-header__subtitle">Customize a template or your own shoes. You can also shop ready-to-wear pairs.</p>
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
                                <span class="option-card__title">Design in 3D</span>
                                <span class="option-card__description">Choose a template and personalize the materials and colors.</span>
                            </span>
                            <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                    <li>
                        <a class="option-card" href="<?= htmlspecialchars(storefront_url('design-request'), ENT_QUOTES, 'UTF-8') ?>">
                            <span class="option-card__icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                            <span class="option-card__content">
                                <span class="option-card__title">Upload a Design Reference</span>
                                <span class="option-card__description">Upload a design for your own shoes or a VELTRA pair.</span>
                            </span>
                            <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                </ul>
            </aside>

            <section class="ready-pairs" id="ready-pairs" aria-labelledby="ready-pairs-title">
                <header class="ready-pairs__header">
                    <h2 id="ready-pairs-title">Ready-to-wear shoes</h2>
                    <p class="ready-pairs__count" aria-live="polite"><?= count($products) ?> <?= count($products)===1?'style':'styles' ?></p>
                </header>

                <div class="shop-toolbar">
                    <nav class="category-tabs" aria-label="Shop categories">
                        <a<?= $shopCategory === 'all' ? ' class="is-active" aria-current="page"' : '' ?> href="<?= htmlspecialchars(storefront_url('shop', ['category' => 'all', 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="all">All</a>
                        <?php foreach ($shopCategories as $catRow): $isCurrentCategory = $shopCategory === $catRow['slug']; ?>
                            <a<?= $isCurrentCategory ? ' class="is-active" aria-current="page"' : '' ?> href="<?= htmlspecialchars(storefront_url('shop', ['category' => $catRow['slug'], 'q' => $searchQuery]), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="<?= htmlspecialchars($catRow['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($catRow['name'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <form class="shop-search" method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" role="search"><input type="hidden" name="page" value="shop"><input type="hidden" name="category" value="<?= htmlspecialchars($shopCategory, ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <label class="visually-hidden" for="shop-search-input">Search shoes</label>
                        <input id="shop-search-input" type="search" name="q" placeholder="Search shoes" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>">
                    </form>
                </div>

                <?php if (!$products): ?><p class="catalog-empty">No pairs are available right now.</p><?php endif; ?>
                <ul class="product-grid">
                    <?php foreach ($products as $product) { require __DIR__ . '/../customer/components/catalog-card.php'; } ?>
                </ul>
                <div class="catalog-empty" data-catalog-empty hidden>
                    <p>No shoes match your current filter.</p>
                    <button class="catalog-empty__reset" type="button" data-catalog-reset>Show all shoes</button>
                </div>
            </section>
        </div>
    </main>

    <nav class="mobile-nav" aria-label="Mobile customer navigation">
        <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page"><?= customer_icon('customize') ?><span>Customize</span></a>
        <a href="views/customer/orders.php"><?= customer_icon('bag') ?><span>My Orders</span></a>
        <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>"><?= customer_icon('heart') ?><span>Saved</span></a>
        <a href="#cart" data-open-cart><?= customer_icon('cart') ?><span>Cart <b data-cart-count hidden>0</b></span></a>
        <a href="views/customer/profile.php"><?= customer_icon('user') ?><span>Profile</span></a>
    </nav>

    <script src="src/js/shop.js?v=4" defer></script>

<dialog id="static-cart" aria-labelledby="cart-title"><div class="dialog-heading"><h2 id="cart-title">Your cart</h2><button type="button" data-close aria-label="Close cart">&times;</button></div><div id="static-cart-content"></div><p>Prototype cart &middot; No payment or order processing.</p></dialog>
<?php require __DIR__ . '/../customer/components/catalog-data.php'; ?>
<script src="src/js/product-data.js" defer></script>
<script src="src/js/product.js" defer></script>
</body>
</html>
