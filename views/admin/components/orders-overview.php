<?php
/**
 * View context supplied by the including page/controller.
 * @var string $base
 * @var array $filtered
 * @var int $listPage
 * @var Closure $listUrl
 * @var array|null $orderPage
 * @var int $orderTotal
 * @var bool $paged
 * @var int $pages
 * @var int $pageSize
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
    ['key' => 'action', 'label' => 'Waiting for customer', 'count' => $stageCounts['action_count'] ?? null, 'attention' => false],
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
<section class="ui-table-card order-directory" aria-label="All orders">
    <div class="ui-table-card-head">
        <?php if ($stageCounts): ?>
        <nav class="ui-stage-tabs" aria-label="Filter orders by status">
            <?php foreach ($quickStages as $tab): $isCurrent = $stageFilter === $tab['key']; $hasAttention = !empty($tab['attention']) && ($tab['count'] ?? 0) > 0; ?>
            <a class="ui-stage-tab" href="<?= request_escape($listUrl(['stage' => $tab['key'], 'p' => 1])) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= $hasAttention ? ' data-attention="true"' : '' ?>>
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
                <label class="sr-only" for="order-search">Search orders</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="order-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Search order # or customer..." maxlength="100" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $search === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                </div>
                <label class="sr-only" for="order-type-filter">Order type</label>
                <select id="order-type-filter" name="type" class="order-type-select" aria-label="Filter by order type" onchange="this.form.submit()">
                    <?php foreach (($typeChoices ?? ['all' => 'All types', 'ready' => 'Ready-to-wear', 'studio' => '3D Design', 'reference' => 'Reference Design']) as $tKey => $tLabel): ?>
                        <option value="<?= request_escape($tKey) ?>" <?= $typeFilter === $tKey ? 'selected' : '' ?>><?= request_escape($tLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <div class="order-tools-right">
                <?php if ($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape($base) ?>">Reset</a><?php endif; ?>
                <span class="order-tools-summary"><?= number_format((int) $orderTotal) ?> <?= (int) $orderTotal === 1 ? 'order' : 'orders' ?></span>
            </div>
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
        <div class="ui-table-wrap ops-table-wrap order-table-wrap">
            <table class="ui-table ops-table order-table" role="table">
                <caption class="sr-only">All orders</caption>
                <?php require __DIR__ . '/order-table-head.php'; ?>
                <tbody role="rowgroup">
                <?php foreach ($displayRows as $card):
                    $target = admin_request_url(['view' => $card['kind'] === 'ready' ? 'ready' : ($card['source'] === 'studio' ? 'studio' : 'requests'), 'from' => 'orders'], (int) $card['id']);
                    $estimate = $card['shoe']['pricing']['lineCentavos'] ?? null;
                    $badge = admin_order_status_badge($card);
                    $needsAction = !empty($card['flow_admin']) || !empty($badge['needs_action']);
                    $isMuted = in_array($badge['tone'], ['success', 'danger'], true);
                    $rowClass = $needsAction ? 'ui-row--attention' : ($isMuted ? 'ui-row--muted' : '');
                    $itemName = $card['shoe']['name'] ?? ($card['source'] === 'own' ? 'Customer-owned shoes' : 'Custom shoe design');
                    $typeShort = $card['kind'] === 'ready' ? 'Ready-to-wear' : ($card['source'] === 'studio' ? '3D design' : ($card['source'] === 'own' ? 'Own shoes' : 'Reference'));
                ?>
                    <tr role="row" class="<?= $rowClass ?>" data-order-number="<?= request_escape($card['number']) ?>" data-row-href="<?= request_escape($target) ?>">
                        <th scope="row" role="rowheader" class="order-table-id"><?= request_escape($card['number']) ?></th>
                        <td role="cell" class="order-table-product"><strong><?= request_escape($itemName) ?></strong><small><?= request_escape($typeShort) ?></small></td>
                        <td role="cell" class="order-table-customer"><span class="order-table-label" aria-hidden="true">Customer</span><?= request_escape($card['customer_name']) ?></td>
                        <td role="cell" class="ui-col-date order-table-date"><span class="order-table-label" aria-hidden="true">Placed</span><time datetime="<?= request_escape(date('Y-m-d', strtotime($card['created_at']))) ?>"><?= request_escape(date('M j, Y', strtotime($card['created_at']))) ?></time></td>
                        <td role="cell" class="order-table-status"><?php admin_render_status_badge($badge); ?></td>
                        <td role="cell" class="ui-num order-table-total"><span class="order-table-label" aria-hidden="true">Total</span>
                            <?php if ($card['total_centavos'] !== null): ?>
                                <?= request_money((int) $card['total_centavos']) ?>
                            <?php elseif ($estimate !== null): ?>
                                <?= request_money((int) $estimate) ?><small>Estimate</small>
                            <?php else: ?>
                                <span class="order-table-unpriced"><?= $card['stage']['group'] === 'closed' ? 'No quote' : 'Pending quote' ?></span>
                            <?php endif; ?>
                        </td>
                        <td role="cell" class="ui-num order-table-action"><a class="order-table-open" href="<?= request_escape($target) ?>" aria-label="View order <?= request_escape($card['number']) ?>">View order <?= customer_icon('chevron') ?></a></td>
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
