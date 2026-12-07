<?php
/**
 * View context supplied by the including page/controller.
 * @var array $context
 * @var int $page
 */

$readyFilters = admin_request_filters('ready');
$activeStatus = (string) ($context['status'] ?? '');
$searchQuery = (string) ($context['q'] ?? '');
$hasActiveFilters = $searchQuery !== '' || $activeStatus !== '';

$readyTabs = [
    ['key' => '', 'label' => 'All', 'attention' => false],
    ['key' => isset($readyFilters['stage_unconfirmed']) ? 'stage_unconfirmed' : 'cod_pending', 'label' => 'Needs action', 'attention' => true],
    ['key' => 'awaiting_payment', 'label' => 'Awaiting payment', 'attention' => false],
    ['key' => isset($readyFilters['stage_packing']) ? 'stage_packing' : 'paid', 'label' => 'Preparing', 'attention' => false],
    ['key' => 'stage_shipped', 'label' => 'Shipped', 'attention' => false],
    ['key' => 'stage_completed', 'label' => 'Completed', 'attention' => false],
    ['key' => 'cancelled', 'label' => 'Cancelled', 'attention' => false],
];
$readyTabs = array_values(array_filter($readyTabs, static fn(array $tab): bool => $tab['key'] === '' || isset($readyFilters[$tab['key']])));
?>
<section class="ui-table-card order-directory" aria-label="Ready-to-wear orders">
    <div class="ui-table-card-head">
        <nav class="ui-stage-tabs" aria-label="Filter ready-to-wear orders by status">
            <?php foreach ($readyTabs as $tab): $isCurrent = $activeStatus === $tab['key']; $tabCtx = ['view' => 'ready']; if ($tab['key'] !== '') $tabCtx['status'] = $tab['key']; if ($searchQuery !== '') $tabCtx['q'] = $searchQuery; ?>
            <a class="ui-stage-tab" href="<?= request_escape(admin_request_url($tabCtx)) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= !empty($tab['attention']) ? ' data-attention="true"' : '' ?>>
                <span><?= request_escape($tab['label']) ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="ui-table-card-tools">
            <form class="ui-auto-search" action="<?= request_escape(admin_request_url()) ?>" method="get" data-auto-search role="search" aria-label="Search ready-to-wear orders">
                <input type="hidden" name="view" value="ready">
                <?php if ($activeStatus !== ''): ?><input type="hidden" name="status" value="<?= request_escape($activeStatus) ?>"><?php endif; ?>
                <label class="sr-only" for="admin-search">Search orders</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="admin-search" type="search" name="q" maxlength="100" value="<?= request_escape($searchQuery) ?>" placeholder="Order number or customer" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $searchQuery === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                </div>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <div class="order-tools-right">
                <?php if ($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape(admin_request_url(['view' => 'ready'])) ?>">Reset</a><?php endif; ?>
                <span class="order-tools-summary"><?= count($rows) ?> <?= count($rows) === 1 ? 'order' : 'orders' ?> on page</span>
            </div>
        </div>
    </div>

    <?php require __DIR__ . '/ready-table.php'; ?>

    <?php if ($page > 1 || $hasNext): ?>
    <div class="ui-table-card-footer">
        <span>Page <?= (int) $page ?></span>
        <nav class="admin-pagination" aria-label="Ready-to-wear order pages">
            <?php if ($page > 1): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page > 2 ? $page - 1 : null] + $context)) ?>">Previous</a><?php endif; ?>
            <?php if ($hasNext): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page + 1] + $context)) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
