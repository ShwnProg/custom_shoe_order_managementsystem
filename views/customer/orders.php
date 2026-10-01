<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/status-badge.php';
$currentUser = require_authenticated_user($conn);
$orders = require __DIR__ . '/data/orders.php';
$activePage = 'orders';
$title = 'My Orders';
ob_start();
?>
<main id="main-content" class="inner-page orders-page">
    <header class="orders-page-header">
        <div class="customer-container">
            <p class="orders-page-header__eyebrow">SOLEFORM / ORDERS</p>
            <h1>My Orders</h1>
            <p class="orders-page-header__subtitle">View your orders, check their progress, and access your designs.</p>
            <p class="orders-page-header__count" data-order-result-count aria-live="polite"><?= count($orders) ?> orders</p>
        </div>
    </header>
    <section class="orders-workspace">
        <div class="customer-container orders-shell">
            <div class="orders-toolbar">
                <?php require __DIR__ . '/components/order-filter-tabs.php'; ?>
                <label class="orders-search"><?= customer_icon('search') ?><span class="sr-only">Search orders</span><input type="search" placeholder="Search orders" autocomplete="off" data-order-search></label>
            </div>
            <div class="orders-list" data-orders-list>
                <?php foreach ($orders as $order) { require __DIR__ . '/components/order-card.php'; } ?>
            </div>
            <div class="orders-state" data-orders-empty hidden>
                <h2>No orders match your search</h2><p>Try another status or search term.</p><button type="button" data-clear-order-filters>Clear filters</button>
            </div>
            <div class="orders-state" data-orders-first-empty hidden><h2>No orders yet</h2><p>Your custom pairs will appear here once you place an order.</p><a href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Browse collection</a></div>
            <div class="orders-state orders-state--error" data-orders-error hidden><h2>We couldn’t load your orders</h2><p>Please check your connection and try again.</p><button type="button" data-orders-retry>Retry</button></div>
            <template data-orders-skeleton><div class="orders-skeleton" aria-label="Loading orders"><span></span><span></span><span></span></div></template>
        </div>
    </section>
</main>
<?php
$content = ob_get_clean();
$content = str_replace(
    ["\u{00C2}\u{00B7}", "\u{00E2}\u{20AC}\u{2122}"],
    ["\u{00B7}", "\u{2019}"],
    $content
);
require __DIR__ . '/../layouts/customer.php';
?>
