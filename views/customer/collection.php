<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';

$currentUser = require_authenticated_user($conn);
$activePage = 'templates';
$title = 'Shop';
$additionalStyles = ['src/css/shop.css?v=8'];
$additionalExternalStyles = ['https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css'];
$placeholderImage = 'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 1200 900%22%3E%3Crect width=%221200%22 height=%22900%22 fill=%22%23E9E4DA%22/%3E%3Cpath d=%22M300 535c72-8 135-44 183-109l68 67c61 60 135 91 224 94l122 4c35 1 63 30 63 65 0 30-24 54-54 54H323c-46 0-83-37-83-83 0-44 24-82 60-92Z%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22/%3E%3Cpath d=%22m494 439 73-52M544 493l76-55M612 535l70-51M270 650h670%22 fill=%22none%22 stroke=%22%238A857C%22 stroke-width=%2212%22 stroke-linecap=%22round%22/%3E%3C/svg%3E';

$products = [
    ['id' => 1, 'slug' => 'form-one-low', 'name' => 'Form One Low', 'category' => 'low-top', 'categoryLabel' => 'Low top', 'price' => 8200, 'image' => 'src/images/customer/form-one-low.png', 'badge' => 'New', 'stockStatus' => 'in_stock', 'stockLabel' => 'In stock'],
    ['id' => 2, 'slug' => 'studio-high', 'name' => 'Studio High', 'category' => 'high-top', 'categoryLabel' => 'High top', 'price' => 9800, 'image' => 'src/images/customer/studio-high.png', 'badge' => null, 'stockStatus' => 'in_stock', 'stockLabel' => 'In stock'],
    ['id' => 3, 'slug' => 'ease-slip', 'name' => 'Ease Slip', 'category' => 'slip-on', 'categoryLabel' => 'Slip on', 'price' => 6700, 'image' => 'src/images/customer/ease-slip.png', 'badge' => null, 'stockStatus' => 'low_stock', 'stockLabel' => 'Few left'],
    ['id' => 4, 'slug' => 'placeholder-name-4', 'name' => 'Placeholder name 4', 'category' => 'high-top', 'categoryLabel' => 'High top', 'price' => 8900, 'image' => $placeholderImage, 'badge' => null, 'stockStatus' => 'in_stock', 'stockLabel' => 'In stock'],
    ['id' => 5, 'slug' => 'placeholder-name-5', 'name' => 'Placeholder name 5', 'category' => 'low-top', 'categoryLabel' => 'Low top', 'price' => 7400, 'image' => $placeholderImage, 'badge' => null, 'stockStatus' => 'in_stock', 'stockLabel' => 'In stock'],
    ['id' => 6, 'slug' => 'placeholder-name-6', 'name' => 'Placeholder name 6', 'category' => 'slip-on', 'categoryLabel' => 'Slip on', 'price' => 6200, 'image' => $placeholderImage, 'badge' => null, 'stockStatus' => 'sold_out', 'stockLabel' => 'Sold out'],
];

ob_start();
?>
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
                    <a class="option-card option-card--primary" href="<?= htmlspecialchars(app_url('studio'), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="option-card__icon"><i class="fa-solid fa-pen-ruler" aria-hidden="true"></i></span>
                        <span class="option-card__content">
                            <span class="option-card__title">Design it yourself</span>
                            <span class="option-card__description">Choose a template and personalize the materials and colors.</span>
                        </span>
                        <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </li>
                <li>
                    <a class="option-card" href="<?= htmlspecialchars(app_url('custom-request'), ENT_QUOTES, 'UTF-8') ?>">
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
                <div><h2 id="ready-pairs-title">Ready pairs</h2><p>Order as shown. These styles are not customizable.</p></div>
                <p class="ready-pairs__count" aria-live="polite"><!-- COUNT(products) --><?= count($products) ?> pairs</p>
            </header>

            <div class="shop-toolbar">
                <nav class="category-tabs" aria-label="Shop categories">
                    <a class="is-active" href="?category=all" data-category-filter="all" aria-current="page">All</a>
                    <a href="?category=low-top" data-category-filter="low-top">Low top</a>
                    <a href="?category=high-top" data-category-filter="high-top">High top</a>
                    <a href="?category=slip-on" data-category-filter="slip-on">Slip on</a>
                </nav>
                <form class="shop-search" method="get" action="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>" role="search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="shop-search-input">Search shoes</label>
                    <input id="shop-search-input" type="search" name="q" placeholder="Search shoes">
                </form>
            </div>

            <ul class="product-grid">
                <!-- LOOP START: foreach $products as $product -->
                <?php foreach ($products as $product):
                    $productUrl = app_url('shop/' . $product['slug']);
                    $imageSrc = str_starts_with($product['image'], 'data:') ? $product['image'] : app_url($product['image']);
                    $stateClass = $product['stockStatus'] === 'sold_out' ? ' is-sold-out' : ($product['stockStatus'] === 'low_stock' ? ' is-low-stock' : '');
                ?>
                    <li class="product-card<?= $stateClass ?>" data-product-id="<?= (int) $product['id'] ?>" data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>">
                        <a class="product-card__media" href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>" tabindex="-1" aria-hidden="true">
                            <?php if ($product['badge'] !== null): ?><span class="badge"><?= htmlspecialchars($product['badge'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            <img src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'] . ', ' . strtolower($product['categoryLabel']) . ' sneaker', ENT_QUOTES, 'UTF-8') ?>" width="1200" height="900" loading="lazy">
                        </a>
                        <div class="product-card__body">
                            <div class="product-card__meta"><span><?= htmlspecialchars($product['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span><span class="stock stock--<?= $product['stockStatus'] === 'in_stock' ? 'in' : ($product['stockStatus'] === 'low_stock' ? 'low' : 'out') ?>"><i aria-hidden="true"></i><?= htmlspecialchars($product['stockLabel'], ENT_QUOTES, 'UTF-8') ?></span></div>
                            <div class="product-card__title-row"><h3 class="product-card__name"><a href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></a></h3><p class="product-card__price">&#8369;<?= number_format($product['price']) ?></p></div>
                            <div class="product-card__actions">
                                <?php if ($product['stockStatus'] === 'sold_out'): ?>
                                    <button type="button" class="btn-primary btn-primary--disabled" aria-disabled="true" disabled>Sold out</button>
                                <?php else: ?>
                                    <a class="btn-primary" href="<?= htmlspecialchars($productUrl, ENT_QUOTES, 'UTF-8') ?>">Order now</a>
                                <?php endif; ?>
                                <form method="post" action="<?= htmlspecialchars(app_url('cart/add'), ENT_QUOTES, 'UTF-8') ?>" class="product-card__cart">
                                    <!-- CSRF token goes here when backend is connected -->
                                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn-icon" aria-label="Add <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> to cart" title="Add <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> to cart" <?= $product['stockStatus'] === 'sold_out' ? 'disabled' : '' ?>><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
                <!-- LOOP END -->
            </ul>
        </section>
    </div>
</main>
<script src="<?= htmlspecialchars(app_url('src/js/shop.js?v=1'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';
?>
