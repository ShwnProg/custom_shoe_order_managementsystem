<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/status-badge.php';
$currentUser = require_authenticated_user($conn);
$orders = require __DIR__ . '/data/orders.php';
$designs = require __DIR__ . '/data/designs.php';
$activeOrderCount = count(array_filter($orders, fn(array $order): bool => $order['status'] !== 'Completed'));
$completedOrderCount = count($orders) - $activeOrderCount;
$orderSummaries = [
    ['label' => 'Active orders', 'value' => $activeOrderCount, 'description' => 'Currently being crafted'],
    ['label' => 'Completed', 'value' => $completedOrderCount, 'description' => 'Delivered creations'],
    ['label' => 'Saved designs', 'value' => count($designs), 'description' => 'Ideas ready to continue'],
];
$activePage = 'orders';
$title = 'My Orders';
ob_start();
?>
<main id="main-content" class="inner-page orders-page">
    <section class="page-intro orders-intro">
        <div class="customer-container">
            <div><p class="overline">FROM YOUR VISION TO OUR STUDIO</p><h1>Your custom creation<br>is being crafted.</h1><p>See the details you chose and follow each pair through our hands, from material preparation to delivery.</p></div>
            <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Choose another pair <?= customer_icon('arrow') ?></a>
        </div>
    </section>
    <section class="content-section content-section--first">
        <div class="customer-container">
            <div class="orders-overview">
                <div class="orders-overview__heading"><p class="overline">AT A GLANCE</p><h2>Your Soleform collection</h2></div>
                <div class="orders-overview__cards">
                    <?php foreach ($orderSummaries as $summary) { require __DIR__ . '/components/order-summary-card.php'; } ?>
                </div>
            </div>
            <div class="orders-toolbar">
                <?php require __DIR__ . '/components/order-filter-tabs.php'; ?>
                <p data-order-result-count><?= count($orders) ?> orders</p>
            </div>
            <div class="orders-list">
                <?php foreach ($orders as $order) { require __DIR__ . '/components/order-card.php'; } ?>
            </div>
            <div class="orders-empty" data-orders-empty hidden>
                <p class="overline">NO ORDERS HERE</p><h2>Nothing in this view yet.</h2><p>Choose another filter or begin a new custom pair.</p>
                <a class="button button--dark button--compact" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Explore collection <?= customer_icon('arrow') ?></a>
            </div>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
