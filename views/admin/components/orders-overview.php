<?php
/**
 * View context supplied by the including page/controller.
 * @var string $base
 * @var array $filtered
 * @var int $listPage
 * @var Closure $listUrl
 * @var int $orderTotal
 * @var bool $paged
 * @var int $pages
 * @var string $search
 * @var string $stageFilter
 * @var string $typeFilter
 */
require_once __DIR__ . '/order-status-helper.php';

$stageCounts = $paged ? ($orderPage['counts'] ?? null) : null;
$quickStages = [
    ['key' => 'all', 'label' => 'All', 'count' => $stageCounts['all_count'] ?? null, 'attention' => false],
    ['key' => 'admin', 'label' => 'Needs your action', 'count' => $stageCounts['admin_count'] ?? null, 'attention' => true],
    ['key' => 'staff', 'label' => 'Staff working', 'count' => $stageCounts['staff_count'] ?? null, 'attention' => false],
    ['key' => 'action', 'label' => 'Waiting', 'title' => 'Waiting for customer', 'count' => $stageCounts['action_count'] ?? null, 'attention' => false],
    ['key' => 'completed', 'label' => 'Completed', 'count' => $stageCounts['completed_count'] ?? null, 'attention' => false],
    ['key' => 'closed', 'label' => 'Closed', 'count' => $stageCounts['closed_count'] ?? null, 'attention' => false],
];
if ($stageFilter === 'progress') {
    array_splice($quickStages, 3, 0, [['key' => 'progress', 'label' => 'Active', 'count' => $stageCounts['progress_all'] ?? null, 'attention' => false]]);
}
$displayRows = $paged ? $filtered : array_slice($filtered, ($listPage - 1) * $pageSize, $pageSize);

if ($stageFilter === 'all' && count($displayRows) > 1) {
    $urgentRows = [];
    $otherRows = [];
    foreach ($displayRows as $row) {
        if (!empty($row['flow_admin'])) {
            $urgentRows[] = $row;
        } else {
            $otherRows[] = $row;
        }
    }
    $displayRows = array_merge($urgentRows, $otherRows);
}

$hasActiveFilters = $search !== '' || $stageFilter !== 'all' || $typeFilter !== 'all';
?>
<section class="ui-table-card" aria-label="All orders">
    <div class="ui-table-card-head">
        <?php if ($stageCounts): ?>
        <nav class="ui-stage-tabs" aria-label="Filter orders by status">
            <?php foreach ($quickStages as $tab): $isCurrent = $stageFilter === $tab['key']; $hasAttention = !empty($tab['attention']) && ($tab['count'] ?? 0) > 0; ?>
            <a class="ui-stage-tab" href="<?= request_escape($listUrl(['stage' => $tab['key'], 'type' => 'all', 'p' => 1])) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= $hasAttention ? ' data-attention="true"' : '' ?><?= !empty($tab['title']) ? ' title="' . request_escape($tab['title']) . '"' : '' ?>>
                <span><?= request_escape($tab['label']) ?></span>
                <?php if ($tab['count'] !== null): ?><span class="ui-stage-count"><?= (int) $tab['count'] ?></span><?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <div class="ui-table-card-tools">
            <form class="ui-auto-search" method="get" data-auto-search role="search" aria-label="Search orders">
                <input type="hidden" name="view" value="orders">
                <?php if ($stageFilter !== 'all'): ?><input type="hidden" name="stage" value="<?= request_escape($stageFilter) ?>"><?php endif; ?>
                <?php if ($typeFilter !== 'all'): ?><input type="hidden" name="type" value="<?= request_escape($typeFilter) ?>"><?php endif; ?>
                <label class="sr-only" for="order-search">Search orders</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="order-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Search orders..." maxlength="100" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $search === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                </div>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <?php if ($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape($base) ?>">Clear</a><?php endif; ?>
        </div>
    </div>

    <?php if (!$displayRows): ?>
    <div class="ui-table-card-empty" role="status">
        <h2><?= $hasActiveFilters ? 'No matching orders' : 'No orders yet' ?></h2>
        <p><?= $hasActiveFilters ? 'Try another search term or clear your active filter.' : 'New ready-to-wear purchases, 3D designs, and custom requests will appear here.' ?></p>
        <?php if ($hasActiveFilters): ?><a class="ui-btn--secondary" href="<?= request_escape($base) ?>">Clear filters</a><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="admin-queue">
        <div class="ui-table-wrap ops-table-wrap">
            <table class="ui-table ops-table">
                <caption class="sr-only">All orders</caption>
                <thead>
                    <tr>
                        <th scope="col">Order #</th>
                        <th scope="col">Product</th>
                        <th scope="col">Type</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Date</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="ui-num">Total</th>
                        <th scope="col" class="ui-num"><span class="sr-only">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($displayRows as $card):
                    $target = admin_request_url(['view' => $card['kind'] === 'ready' ? 'ready' : ($card['source'] === 'studio' ? 'studio' : 'requests'), 'from' => 'orders'], (int) $card['id']);
                    $estimate = $card['shoe']['pricing']['lineCentavos'] ?? null;
                    $badge = admin_order_status_badge($card);
                    $needsAction = !empty($card['flow_admin']) || !empty($badge['needs_action']);
                    $isMuted = in_array($badge['tone'], ['success', 'danger'], true);
                    $rowClass = $needsAction ? 'ui-row--attention' : ($isMuted ? 'ui-row--muted' : '');
                    $itemName = $card['shoe']['name'] ?? ($card['source'] === 'own' ? 'Customer-owned shoes' : 'Custom shoe design');
                    $typeShort = $card['kind'] === 'ready' ? 'Ready-to-wear' : ($card['source'] === 'studio' ? '3D design' : 'Reference');
                ?>
                    <tr class="<?= $rowClass ?>" data-order-number="<?= request_escape($card['number']) ?>" data-row-href="<?= request_escape($target) ?>">
                        <td class="ui-col-nowrap"><a class="ui-ref-link admin-order-reference" href="<?= request_escape($target) ?>"><?= request_escape($card['number']) ?></a></td>
                        <td><strong><?= request_escape($itemName) ?></strong></td>
                        <td class="ui-col-type"><?= request_escape($typeShort) ?></td>
                        <td><?= request_escape($card['customer_name']) ?></td>
                        <td class="ui-col-date"><time datetime="<?= request_escape(date('Y-m-d', strtotime($card['created_at']))) ?>"><?= request_escape(date('M j, Y', strtotime($card['created_at']))) ?></time></td>
                        <td><?php admin_render_status_badge($badge); ?></td>
                        <td class="ui-num">
                            <?php if ($card['total_centavos'] !== null): ?>
                                <?= request_money((int) $card['total_centavos']) ?>
                            <?php elseif ($estimate !== null): ?>
                                <?= request_money((int) $estimate) ?><small>Estimate</small>
                            <?php else: ?>
                                <span class="ui-col-date">Pending quote</span>
                            <?php endif; ?>
                        </td>
                        <td class="ui-num"><a class="ui-row-chevron" href="<?= request_escape($target) ?>" aria-label="Open order <?= request_escape($card['number']) ?>" title="Open order"><?= customer_icon('chevron') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
    <div class="ui-table-card-footer">
        <span>Showing page <?= $listPage ?> of <?= $pages ?> · <?= $orderTotal ?> total</span>
        <nav class="admin-pagination" aria-label="Order pages">
            <?php if ($listPage > 1): ?><a class="ui-btn--secondary" href="<?= request_escape($listUrl(['p' => $listPage - 1])) ?>">Previous</a><?php endif; ?>
            <?php if ($listPage < $pages): ?><a class="ui-btn--secondary" href="<?= request_escape($listUrl(['p' => $listPage + 1])) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
