<?php
/**
 * View context supplied by the including page/controller.
 * @var array $context
 * @var array $paymentPage
 */

$paymentState = static function (array $row): string {
    if ($row['kind'] === 'ready' && $row['status'] === 'cod_pending') return 'cod';
    if ($row['kind'] === 'ready' ? $row['status'] === 'paid' : (bool) $row['payment_verified']) return 'verified';
    return 'awaiting';
};
$search = $context['q'] ?? '';
$selected = $context['status'] ?? '';
$matches = $paymentPage['rows'];
$counts = $paymentPage['counts'];
$pages = $paymentPage['pages'];
$page = $paymentPage['page'];
$hasActiveFilters = $search !== '' || $selected !== '';
$paymentLabels = ['awaiting' => 'Awaiting payment', 'verified' => 'Paid', 'cod' => 'Cash on delivery'];
$paymentTabs = [
    ['key' => '', 'label' => 'All payments', 'count' => $counts['all'] ?? 0, 'attention' => false],
    ['key' => 'awaiting', 'label' => 'Awaiting payment', 'count' => $counts['awaiting'] ?? 0, 'attention' => true],
    ['key' => 'verified', 'label' => 'Paid', 'count' => $counts['verified'] ?? 0, 'attention' => false],
    ['key' => 'cod', 'label' => 'Cash on delivery', 'count' => $counts['cod'] ?? 0, 'attention' => false],
];
?>
<?php ob_start(); ?><a class="ui-btn--secondary admin-page-action" aria-label="Review submitted entries" href="<?= request_escape(admin_request_url(['view' => 'payments', 'status' => 'entries'])) ?>"><?= customer_icon('eye') ?><span class="admin-page-action-label">Review entries</span></a><?php $pageHeaderActions = ob_get_clean(); ?>
<section class="ui-table-card" aria-label="Order payments">
    <div class="ui-table-card-head">
        <nav class="ui-stage-tabs" aria-label="Payment categories">
            <?php foreach ($paymentTabs as $tab): $isCurrent = $selected === $tab['key']; ?>
            <a class="ui-stage-tab" href="<?= request_escape(admin_request_url(['view' => 'payments', 'status' => $tab['key'], 'q' => $search])) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= !empty($tab['attention']) && $tab['count'] > 0 ? ' data-attention="true"' : '' ?>>
                <span><?= request_escape($tab['label']) ?></span>
                <span class="ui-stage-count"><?= (int) $tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="ui-table-card-tools">
            <form class="ui-auto-search" method="get" data-auto-search role="search" aria-label="Search payments">
                <input type="hidden" name="view" value="payments">
                <?php if ($selected !== ''): ?><input type="hidden" name="status" value="<?= request_escape($selected) ?>"><?php endif; ?>
                <label class="sr-only" for="payment-search">Search payments</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input type="search" id="payment-search" name="q" maxlength="100" value="<?= request_escape($search) ?>" placeholder="Search order # or customer..." autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $search === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                </div>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <?php if ($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape(admin_request_url(['view' => 'payments'])) ?>">Clear</a><?php endif; ?>
        </div>
    </div>

    <?php if (!$matches): ?>
    <div class="ui-table-card-empty" role="status">
        <h2><?= $hasActiveFilters ? 'No matching payments' : 'No payment records yet' ?></h2>
        <p><?= $hasActiveFilters ? 'Try another search term or clear your active filter.' : 'Payment orders appear after checkout or quote acceptance.' ?></p>
        <?php if ($hasActiveFilters): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['view' => 'payments'])) ?>">Clear filters</a><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="ui-table-wrap ops-table-wrap" tabindex="0" aria-label="Payment orders">
        <table class="ui-table ops-table">
            <thead>
                <tr>
                    <th scope="col">Order #</th>
                    <th scope="col">Type</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Payment status</th>
                    <th scope="col" class="ui-num">Order total</th>
                    <th scope="col">Updated</th>
                    <th scope="col" class="ui-num"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($matches as $row):
                $state = $paymentState($row);
                $closed = in_array($row['status'], ['cancelled', 'rejected', 'declined'], true);
                $url = admin_request_url(['view' => $row['kind'] === 'ready' ? 'ready' : ($row['source'] === 'studio' ? 'studio' : 'requests')], (int) $row['id']);
                $needsReview = !$closed && ($row['pending_payments'] > 0 && $state === 'awaiting');
                $badgeTone = $closed ? 'danger' : ($state === 'verified' ? 'success' : ($needsReview || $state === 'cod' ? 'warning' : 'neutral'));
                $badgeLabel = $closed ? 'Cancelled' : ($needsReview ? 'Verify payment' : $paymentLabels[$state]);
                $rowClass = $needsReview ? 'ui-row--attention' : ($closed || $state === 'verified' ? 'ui-row--muted' : '');
            ?>
                <tr class="<?= $rowClass ?>" data-payment-order="<?= request_escape($row['number']) ?>" data-row-href="<?= request_escape($url) ?>">
                    <td class="ui-col-nowrap"><a class="ui-ref-link admin-order-reference" href="<?= request_escape($url) ?>"><?= request_escape($row['number']) ?></a></td>
                    <td class="ui-col-type"><?= request_escape($row['type']) ?></td>
                    <td><?= request_escape($row['customer_name']) ?></td>
                    <td><span class="ui-badge ui-badge--<?= $badgeTone ?>"><?= request_escape($badgeLabel) ?></span></td>
                    <td class="ui-num"><?= $row['total_centavos'] === null ? '<span class="ui-col-date">Awaiting quote</span>' : request_money((int) $row['total_centavos']) ?></td>
                    <td class="ui-col-date"><?= date('M j, Y', strtotime($row['updated_at'])) ?></td>
                    <td class="ui-num"><a class="ui-row-chevron" href="<?= request_escape($url) ?>" aria-label="View payment for <?= request_escape($row['number']) ?>" title="Open order"><?= customer_icon('chevron') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
    <div class="ui-table-card-footer">
        <span>Showing page <?= $page ?> of <?= $pages ?> · <?= $paymentPage['total'] ?> total</span>
        <nav class="admin-pagination" aria-label="Payment pages">
            <?php if ($page > 1): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page - 1] + $context)) ?>">Previous</a><?php endif; ?>
            <?php if ($page < $pages): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['p' => $page + 1] + $context)) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
