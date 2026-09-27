<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
$currentUser = require_authenticated_user($conn);
$templates = require __DIR__ . '/data/templates.php';
$inlineCollectionActions = true;
$activePage = 'templates';
$title = 'Shoe Collection';
ob_start();
?>
<main id="main-content" class="inner-page templates-page">
    <section class="collection-page-header">
        <div class="customer-container">
            <p class="overline">THE SOLEFORM COLLECTION</p>
            <div><h1>All shoes</h1><p>Choose a pair to order as shown, or customize it to match your own style.</p></div>
        </div>
    </section>

    <section class="content-section template-collection" id="shoe-collection">
        <div class="customer-container">
            <header class="template-collection__heading">
                <div><p class="overline">AVAILABLE STYLES</p><h2>Choose your pair</h2><p>Every shoe below is available to order directly or personalize before checkout.</p></div>
                <p><strong><?= count($templates) ?></strong> styles available</p>
            </header>
            <div class="template-toolbar">
                <label class="search-field"><?= customer_icon('search') ?><span class="sr-only">Search the shoe collection</span><input type="search" placeholder="Search by shoe style or category" data-template-search></label>
                <div class="filter-group" role="group" aria-label="Filter shoe styles"><button class="is-active" type="button" data-template-filter="All">All styles</button><button type="button" data-template-filter="Low top">Low top</button><button type="button" data-template-filter="High top">High top</button><button type="button" data-template-filter="Slip on">Slip on</button></div>
                <button class="filter-menu-button" type="button" data-filter-menu aria-expanded="false"><?= customer_icon('filter') ?> Filters</button>
            </div>
            <p class="results-count" data-results-count><?= count($templates) ?> shoes available</p>
            <?php require __DIR__ . '/components/template-grid.php'; ?>
            <div class="empty-state" data-template-empty hidden><span><?= customer_icon('search') ?></span><h2>No shoes found</h2><p>Try a different search or clear your filters.</p></div>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
