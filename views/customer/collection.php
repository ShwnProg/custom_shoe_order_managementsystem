<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';

$currentUser = require_customer_user($conn);
$activePage = 'templates';
$title = 'Customize';
$additionalStyles = ['src/css/shop.css?v=9', 'src/css/catalog-collection.css?v=3'];
require_once __DIR__ . '/../../config/custom_requests.php';
$catalog = new Catalog($conn);
$products = $catalog->products();
$shopCategories = $catalog->categories();
$publicCatalog = false;
$searchQuery = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
$requestedCategory = is_string($_GET['category'] ?? null) ? $_GET['category'] : 'all';
$validCategorySlugs = array_column($shopCategories, 'slug');
$shopCategory = in_array($requestedCategory, $validCategorySlugs, true) ? $requestedCategory : 'all';
$collectionUrl = static function (string $categorySlug) use ($searchQuery): string {
    $params = ['category' => $categorySlug];
    if ($searchQuery !== '') {
        $params['q'] = $searchQuery;
    }
    return '?' . http_build_query($params);
};

ob_start();
?>
<main id="main-content" class="shop-page customize-home">
    <?php render_customer_page_header(
        'VELTRA / CUSTOMIZE',
        'Customize',
        'Customize a template or your own shoes. You can also shop ready-to-wear pairs.'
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
                            <span class="option-card__title">Design in 3D</span>
                            <span class="option-card__description">Choose a template and personalize the materials and colors.</span>
                        </span>
                        <i class="option-card__arrow fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </li>
                <li>
                    <a class="option-card" href="<?= htmlspecialchars(storefront_url('design-request',['source'=>'catalog']), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="option-card__icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span>
                        <span class="option-card__content">
                            <span class="option-card__title">Customize a VELTRA pair</span>
                            <span class="option-card__description">Choose a VELTRA pair and upload your design reference.</span>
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
                    <a<?= $shopCategory === 'all' ? ' class="is-active" aria-current="page"' : '' ?> href="<?= htmlspecialchars($collectionUrl('all'), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="all">All</a>
                    <?php foreach ($shopCategories as $catRow): $isCurrentCategory = $shopCategory === $catRow['slug']; ?>
                        <a<?= $isCurrentCategory ? ' class="is-active" aria-current="page"' : '' ?> href="<?= htmlspecialchars($collectionUrl($catRow['slug']), ENT_QUOTES, 'UTF-8') ?>" data-category-filter="<?= htmlspecialchars($catRow['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($catRow['name'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php endforeach; ?>
                </nav>
                <form class="shop-search" method="get" action="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>" role="search">
                    <input type="hidden" name="category" value="<?= htmlspecialchars($shopCategory, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <label class="sr-only" for="shop-search-input">Search shoes</label>
                    <input id="shop-search-input" type="search" name="q" placeholder="Search shoes" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>">
                </form>
            </div>

            <?php if (!$products): ?><p class="catalog-empty">No pairs are available right now.</p><?php endif; ?>
            <ul class="product-grid">
                <?php foreach ($products as $product) { require __DIR__ . '/components/catalog-card.php'; } ?>
            </ul>
            <div class="catalog-empty" data-catalog-empty hidden>
                <p>No shoes match your current filter.</p>
                <button class="catalog-empty__reset" type="button" data-catalog-reset>Show all shoes</button>
            </div>
        </section>
    </div>
</main>
<script src="<?= htmlspecialchars(app_url('src/js/shop.js?v=4'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';
?>
