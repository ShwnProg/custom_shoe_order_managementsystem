<?php
/**
 * View context supplied by the including page/controller.
 * @var array $context
 * @var int $page
 * @var array $rows
 * @var string $section
 * @var string $sectionTitle
 */

$filters = admin_request_filters($section);
$activeStatus = (string) ($context['status'] ?? '');
$searchQuery = (string) ($context['q'] ?? '');
$hasActiveFilters = $searchQuery !== '' || $activeStatus !== '';

$statusTabs = null;
if ($section === 'requests') {
    $statusTabs = [
        ['key' => '', 'label' => 'All', 'attention' => false],
        ['key' => 'review', 'label' => 'Needs review', 'attention' => true],
        ['key' => 'quoted', 'label' => 'Quote sent', 'attention' => false],
        ['key' => 'accepted', 'label' => 'Accepted', 'attention' => false],
        ['key' => 'in_production', 'label' => 'In production', 'attention' => false],
        ['key' => 'quality_check', 'label' => 'Quality check', 'attention' => false],
        ['key' => 'completed', 'label' => 'Completed', 'attention' => false],
        ['key' => 'cancelled', 'label' => 'Cancelled', 'attention' => false],
    ];
} elseif ($section === 'studio') {
    $statusTabs = [
        ['key' => '', 'label' => 'All', 'attention' => false],
        ['key' => 'review', 'label' => 'Checkout needed', 'attention' => false],
        ['key' => 'accepted', 'label' => 'Order placed', 'attention' => true],
        ['key' => 'in_production', 'label' => 'In production', 'attention' => false],
        ['key' => 'quality_check', 'label' => 'Quality check', 'attention' => false],
        ['key' => 'shipped', 'label' => 'Shipped', 'attention' => false],
        ['key' => 'completed', 'label' => 'Completed', 'attention' => false],
        ['key' => 'cancelled', 'label' => 'Cancelled', 'attention' => false],
    ];
}
if ($statusTabs !== null) {
    $statusTabs = array_values(array_filter($statusTabs, static fn(array $tab): bool => $tab['key'] === '' || isset($filters[$tab['key']])));
}
?>
<?php if ($section === 'payments'): ob_start(); ?><a class="ui-btn--secondary admin-page-action" aria-label="All payment orders" href="<?= request_escape(admin_request_url(['view' => 'payments'])) ?>"><?= customer_icon('payments') ?><span class="admin-page-action-label">All payment orders</span></a><?php $pageHeaderActions = ob_get_clean(); endif; ?>
<section class="ui-table-card order-directory" aria-label="<?= request_escape($sectionTitle) ?>">
    <div class="ui-table-card-head">
        <?php if ($statusTabs !== null): ?>
        <nav class="ui-stage-tabs" aria-label="Filter <?= request_escape(strtolower($sectionTitle)) ?> by status">
            <?php foreach ($statusTabs as $tab): $isCurrent = $activeStatus === $tab['key']; $tabCtx = ['view' => $section]; if ($tab['key'] !== '') $tabCtx['status'] = $tab['key']; if ($searchQuery !== '') $tabCtx['q'] = $searchQuery; ?>
            <a class="ui-stage-tab" href="<?= request_escape(admin_request_url($tabCtx)) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= !empty($tab['attention']) ? ' data-attention="true"' : '' ?>>
                <span><?= request_escape($tab['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <div class="ui-table-card-tools">
            <form class="ui-auto-search" action="<?= request_escape(admin_request_url()) ?>" method="get" data-auto-search role="search" aria-label="Search <?= request_escape(strtolower($sectionTitle)) ?>">
                <?php if ($section !== 'requests'): ?><input type="hidden" name="view" value="<?= request_escape($section) ?>"><?php endif; ?>
                <?php if ($statusTabs !== null && $activeStatus !== ''): ?><input type="hidden" name="status" value="<?= request_escape($activeStatus) ?>"><?php endif; ?>
                <label class="sr-only" for="admin-search"><?= $section === 'payments' && $activeStatus === 'entries' ? 'Search entries' : ($section === 'requests' ? 'Search requests' : 'Search orders') ?></label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="admin-search" type="search" name="q" value="<?= request_escape($searchQuery) ?>" placeholder="<?= $section === 'payments' && $activeStatus === 'entries' ? 'Order number or reference' : 'Order number or customer' ?>" maxlength="100" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $searchQuery === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                </div>
                <?php if ($statusTabs === null): ?>
                <label class="sr-only" for="admin-status">Status</label>
                <select name="status" id="admin-status" onchange="this.form.submit()">
                    <?php foreach ($filters as $key => [$label]): ?>
                    <option value="<?= request_escape($key) ?>" <?= $activeStatus === $key ? 'selected' : '' ?>><?= request_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <div class="order-tools-right">
                <?php if ($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape(admin_request_url(['view' => $section])) ?>">Reset</a><?php endif; ?>
                <span class="order-tools-summary"><?= count($rows) ?> <?= count($rows) === 1 ? 'order' : 'orders' ?> on page</span>
            </div>
        </div>
    </div>

    <?php if ($rows): ?>
        <?php require __DIR__ . ($activeStatus === 'entries' && $section === 'payments' ? '/payment-entries.php' : '/request-table.php'); ?>
    <?php else: ?>
        <div class="ui-table-card-empty" role="status">
            <h2><?= $section === 'payments' && $activeStatus === 'entries' ? 'No entries to review' : ($hasActiveFilters ? ($section === 'studio' ? 'No matching 3D design orders' : 'No matching requests') : match ($section) { 'studio' => 'No 3D design orders yet', 'production' => 'No orders awaiting production', 'fulfillment' => 'No orders awaiting fulfillment', 'payments' => 'No payments awaiting review', default => 'No reference requests yet' }) ?></h2>
            <p><?= $hasActiveFilters ? 'Try another search term or clear your active filter.' : 'New orders will appear here when customers submit them.' ?></p>
            <?php if ($hasActiveFilters): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['view' => $section])) ?>">Clear filters</a><?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($page > 1 || $hasNext): ?>
    <div class="ui-table-card-footer">
        <span>Page <?= (int) $page ?></span>
        <nav class="admin-pagination" aria-label="Request pages">
            <?php if ($page > 1): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page > 2 ? $page - 1 : null] + $context)) ?>">Previous</a><?php endif; ?>
            <?php if ($hasNext): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page + 1] + $context)) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
