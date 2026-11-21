<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';

$currentUser = require_authenticated_user($conn);
$activePage = 'templates';
$title = 'Customize & Shop';
$additionalStyles = ['src/css/shop.css?v=8'];
$additionalExternalStyles = ['https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css'];
require_once __DIR__ . '/../../config/custom_requests.php';
$catalog = new Catalog($conn);
$products = $catalog->products();
$publicCatalog = false;

ob_start();
?>
<main id="main-content" class="shop-page">
    <?php render_customer_page_header(
        'VELTRA / CUSTOMIZE & SHOP',
        'Customize & Shop',
        'Customize a template or your own shoes. You can also shop ready-made pairs.'
    ); ?>

    <div class="shop-layout container">
        <aside class="shop-options" aria-labelledby="shop-options-title">
            <div class="shop-options__header">
                <p>Create with VELTRA</p>
                <h2 id="shop-options-title">Make it yours.</h2>
                <p class="shop-options__description">Start from a shoe template or request customization for shoes you already own.</p>
            </div>
            <ul class="shop-options__grid">
                <li>
                    <a class="option-card option-card--primary" href="<?= htmlspecialchars(app_url('views/customer/templates.php'), ENT_QUOTES, 'UTF-8') ?>">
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
                <div><h2 id="ready-pairs-title">Ready pairs</h2><p>Prefer a ready-made pair? Shop these styles as shown or request customization.</p></div>
                <p class="ready-pairs__count" aria-live="polite"><?= count($products) ?> pairs</p>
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

            <?php if (!$products): ?><p>No pairs are available right now.</p><?php endif; ?>
            <ul class="product-grid">
                <?php foreach ($products as $product) { require __DIR__ . '/components/catalog-card.php'; } ?>
            </ul>
        </section>
    </div>
</main>
<script src="<?= htmlspecialchars(app_url('src/js/shop.js?v=1'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';
?>
