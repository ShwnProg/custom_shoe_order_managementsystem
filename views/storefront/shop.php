<?php
// Render through the stable root entry point, not this implementation URL.
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}

// Public mock storefront; existing customer routes retain their authentication.
require_once __DIR__ . '/../../config/paths.php';
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$shopCategory = is_string($_GET['category'] ?? null) ? $_GET['category'] : 'all';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Choose how to create or order a pair from Soleform.">
    <title>Shop | SOLEFORM</title>
    <link rel="icon" type="image/png" href="src/images/soleform-mark.png">
    <!-- Font Awesome can be self-hosted with the application assets later. -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="src/css/storefront.css?v=8">
<link rel="stylesheet" href="src/css/product.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="site-logo" href="index.php" aria-label="Soleform customer home">
                <span class="site-logo__mark"><img src="src/images/soleform-mark.png" alt="" width="36" height="36"></span>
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
                <p class="shop-caption">SOLEFORM / SHOP</p>
                <h1>Shop</h1>
                <p class="shop-header__subtitle">Create your own pair, customize shoes you already own, or shop ready&#8209;made styles.</p>
            </div>
        </header>

        <div class="shop-layout container">
            <aside class="shop-options" aria-labelledby="shop-options-title">
                <div class="shop-options__header">
                    <p>Create with Soleform</p>
                    <h2 id="shop-options-title">Make it yours.</h2>
                    <p class="shop-options__description">Start from a SOLEFORM template or send us your own pair to customize.</p>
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
                        <a class="option-card" href="/custom-request">
                            <span class="option-card__icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                            <span class="option-card__content">
                                <span class="option-card__title">Customize your pair</span>
                                <span class="option-card__description">Send photos of your shoes and the design you want.</span>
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
                        <p>Order as shown. These styles are not customizable.</p>
                    </div>
                    <p class="ready-pairs__count" aria-live="polite"><!-- COUNT(products) -->6 pairs</p>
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

                <ul class="product-grid">
                    <!-- LOOP START: foreach $products as $product -->
                    <!-- Sample dynamic card. Remove the five static examples after connecting the loop. -->
                    <li class="product-card" data-product-id="1" data-category="low-top"><!-- products.id, products.category -->
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'form-one-low']), ENT_QUOTES, 'UTF-8') ?>" ><!-- /shop/{products.slug} -->
                            <!-- Render only when products.badge is not empty. -->
                            <span class="badge"><!-- products.badge -->New</span>
                            <img src="src/images/customer/form-one-low.png" alt="Form One Low, low top sneaker" width="1200" height="900" loading="lazy"><!-- products.image_url, alt from products.name + category label -->
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta">
                                <span><!-- products.category, display label -->Low top</span>
                                <span class="stock stock--in"><i aria-hidden="true"></i><!-- products.stock_status, display label -->In stock</span>
                            </div>
                            <div class="product-card__title-row">
                                <h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'form-one-low']), ENT_QUOTES, 'UTF-8') ?>"><!-- /shop/{products.slug}; products.name -->Form One Low</a></h3>
                                <p class="product-card__price">&#8369;8,200</p>
                            </div>
                            <div class="product-card__actions">
                                <a class="btn-primary" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'form-one-low']), ENT_QUOTES, 'UTF-8') ?>"><!-- /shop/{products.slug} -->Order now</a>
                                <form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product">
                                    <!-- CSRF token goes here when backend is connected -->
                                    <input type="hidden" name="slug" value="form-one-low"><input type="hidden" name="product_id" value="1"><!-- products.id -->
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn-icon" aria-label="Add Form One Low to cart" title="Add Form One Low to cart"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button><!-- aria-label from products.name -->
                                </form>
                            </div>
                        </div>
                    </li>

                    <li class="product-card" data-product-id="2" data-category="high-top">
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'studio-high']), ENT_QUOTES, 'UTF-8') ?>" >
                            <img src="src/images/customer/studio-high.png" alt="Studio High, high top sneaker" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span>High top</span><span class="stock stock--in"><i aria-hidden="true"></i>In stock</span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'studio-high']), ENT_QUOTES, 'UTF-8') ?>">Studio High</a></h3><p class="product-card__price">&#8369;9,800</p></div>
                            <div class="product-card__actions"><a class="btn-primary" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'studio-high']), ENT_QUOTES, 'UTF-8') ?>">Order now</a><form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product"><!-- CSRF token goes here when backend is connected --><input type="hidden" name="slug" value="studio-high"><input type="hidden" name="product_id" value="2"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn-icon" aria-label="Add Studio High to cart" title="Add Studio High to cart"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button></form></div>
                        </div>
                    </li>

                    <!-- Add .is-low-stock when products.stock_status = 'low_stock'. -->
                    <li class="product-card is-low-stock" data-product-id="3" data-category="slip-on">
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'ease-slip']), ENT_QUOTES, 'UTF-8') ?>" >
                            <img src="src/images/customer/ease-slip.png" alt="Ease Slip, slip on sneaker" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span>Slip on</span><span class="stock stock--low"><i aria-hidden="true"></i>Few left</span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'ease-slip']), ENT_QUOTES, 'UTF-8') ?>">Ease Slip</a></h3><p class="product-card__price">&#8369;6,700</p></div>
                            <div class="product-card__actions"><a class="btn-primary" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'ease-slip']), ENT_QUOTES, 'UTF-8') ?>">Order now</a><form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product"><!-- CSRF token goes here when backend is connected --><input type="hidden" name="slug" value="ease-slip"><input type="hidden" name="product_id" value="3"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn-icon" aria-label="Add Ease Slip to cart" title="Add Ease Slip to cart"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button></form></div>
                        </div>
                    </li>

                    <li class="product-card" data-product-id="4" data-category="high-top">
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-4']), ENT_QUOTES, 'UTF-8') ?>" >
                            <img src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1200 900%22%3E%3Crect width=%221200%22 height=%22900%22 fill=%22%23E9E4DA%22/%3E%3Cpath d=%22M300 535c72-8 135-44 183-109l68 67c61 60 135 91 224 94l122 4c35 1 63 30 63 65 0 30-24 54-54 54H323c-46 0-83-37-83-83 0-44 24-82 60-92Z%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3Cpath d=%22m494 439 73-52M544 493l76-55M612 535l70-51M270 650h670%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22/%3E%3C/svg%3E" alt="Placeholder name 4, high top sneaker" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span>High top</span><span class="stock stock--in"><i aria-hidden="true"></i>In stock</span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-4']), ENT_QUOTES, 'UTF-8') ?>">Placeholder name 4</a></h3><p class="product-card__price">&#8369;8,900</p></div>
                            <div class="product-card__actions"><a class="btn-primary" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-4']), ENT_QUOTES, 'UTF-8') ?>">Order now</a><form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product"><!-- CSRF token goes here when backend is connected --><input type="hidden" name="slug" value="placeholder-name-4"><input type="hidden" name="product_id" value="4"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn-icon" aria-label="Add Placeholder name 4 to cart" title="Add Placeholder name 4 to cart"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button></form></div>
                        </div>
                    </li>

                    <li class="product-card" data-product-id="5" data-category="low-top">
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-5']), ENT_QUOTES, 'UTF-8') ?>" >
                            <img src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1200 900%22%3E%3Crect width=%221200%22 height=%22900%22 fill=%22%23E9E4DA%22/%3E%3Cpath d=%22M300 535c72-8 135-44 183-109l68 67c61 60 135 91 224 94l122 4c35 1 63 30 63 65 0 30-24 54-54 54H323c-46 0-83-37-83-83 0-44 24-82 60-92Z%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3Cpath d=%22m494 439 73-52M544 493l76-55M612 535l70-51M270 650h670%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22/%3E%3C/svg%3E" alt="Placeholder name 5, low top sneaker" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span>Low top</span><span class="stock stock--in"><i aria-hidden="true"></i>In stock</span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-5']), ENT_QUOTES, 'UTF-8') ?>">Placeholder name 5</a></h3><p class="product-card__price">&#8369;7,400</p></div>
                            <div class="product-card__actions"><a class="btn-primary" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-5']), ENT_QUOTES, 'UTF-8') ?>">Order now</a><form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product"><!-- CSRF token goes here when backend is connected --><input type="hidden" name="slug" value="placeholder-name-5"><input type="hidden" name="product_id" value="5"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn-icon" aria-label="Add Placeholder name 5 to cart" title="Add Placeholder name 5 to cart"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button></form></div>
                        </div>
                    </li>

                    <!-- Add .is-sold-out when products.stock_status = 'sold_out'. -->
                    <li class="product-card is-sold-out" data-product-id="6" data-category="slip-on">
                        <a class="product-card__media" href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-6']), ENT_QUOTES, 'UTF-8') ?>" >
                            <img src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1200 900%22%3E%3Crect width=%221200%22 height=%22900%22 fill=%22%23E9E4DA%22/%3E%3Cpath d=%22M300 535c72-8 135-44 183-109l68 67c61 60 135 91 224 94l122 4c35 1 63 30 63 65 0 30-24 54-54 54H323c-46 0-83-37-83-83 0-44 24-82 60-92Z%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3Cpath d=%22m494 439 73-52M544 493l76-55M612 535l70-51M270 650h670%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22/%3E%3C/svg%3E" alt="Placeholder name 6, slip on sneaker" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span>Slip on</span><span class="stock stock--out"><i aria-hidden="true"></i>Sold out</span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars(storefront_url('product', ['slug' => 'placeholder-name-6']), ENT_QUOTES, 'UTF-8') ?>">Placeholder name 6</a></h3><p class="product-card__price">&#8369;6,200</p></div>
                            <div class="product-card__actions"><button type="button" class="btn-primary btn-primary--disabled" aria-disabled="true" disabled>Sold out</button><form method="get" action="<?= htmlspecialchars(app_url('index.php'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart"><input type="hidden" name="page" value="product"><!-- CSRF token goes here when backend is connected --><input type="hidden" name="slug" value="placeholder-name-6"><input type="hidden" name="product_id" value="6"><input type="hidden" name="quantity" value="1"><button type="submit" class="btn-icon" aria-label="Add Placeholder name 6 to cart" title="Add Placeholder name 6 to cart" disabled><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button></form></div>
                        </div>
                    </li>
                    <!-- LOOP END -->
                </ul>
            </section>
        </div>
    </main>

    <nav class="mobile-nav" aria-label="Mobile customer navigation">
        <a class="is-active" href="<?= htmlspecialchars(storefront_url('shop'), ENT_QUOTES, 'UTF-8') ?>" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Shop</span></a>
        <a href="views/customer/orders.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg><span>My Orders</span></a>
        <a href="<?= htmlspecialchars(storefront_url('saved-designs'), ENT_QUOTES, 'UTF-8') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg><span>Saved</span></a>
        <a href="#cart" data-open-cart><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h8.7a2 2 0 0 0 2-1.6L21 8H6"/></svg><span>Cart <b data-cart-count hidden>0</b></span></a>
        <a href="views/customer/profile.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profile</span></a>
    </nav>

    <script src="src/js/shop.js?v=2" defer></script>

    <!--
    CREATE TABLE products (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      slug VARCHAR(140) NOT NULL UNIQUE,
      category ENUM('low-top','high-top','slip-on') NOT NULL,
      price DECIMAL(10,2) NOT NULL,
      image_url VARCHAR(255) NOT NULL,
      badge VARCHAR(20) NULL,
      stock_status ENUM('in_stock','low_stock','sold_out') NOT NULL DEFAULT 'in_stock',
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      sort_order INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    -->
<dialog id="static-cart" aria-labelledby="cart-title"><div class="dialog-heading"><h2 id="cart-title">Your cart</h2><button type="button" data-close aria-label="Close cart">&times;</button></div><div id="static-cart-content"></div><p>Prototype cart &middot; No payment or order processing.</p></dialog>
<script src="src/js/product-data.js" defer></script>
<script src="src/js/product.js" defer></script>
</body>
</html>
