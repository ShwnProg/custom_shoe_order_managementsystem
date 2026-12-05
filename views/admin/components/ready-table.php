<?php
/**
 * View context supplied by the including page/controller.
 * @var array $context
 * @var array $rows
 * @var string $section
 */

require_once __DIR__ . '/order-status-helper.php';
$hasReadyFilters = isset($context['q']) || isset($context['status']);
?>
<?php if (!$rows): ?>
    <div class="ui-table-card-empty" role="status">
        <h2><?= $hasReadyFilters ? 'No matching ready-to-wear orders' : 'No ready-to-wear orders yet' ?></h2>
        <p><?= $hasReadyFilters ? 'Try another search term or clear your active filter.' : 'Submitted ready-to-wear purchases will appear here.' ?></p>
        <?php if ($hasReadyFilters): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['view' => 'ready'])) ?>">Clear filters</a><?php endif; ?>
    </div>
<?php else:
    $readyRowsDisplay = $rows;
    if (($context['status'] ?? '') === '' && count($readyRowsDisplay) > 1) {
        $urgent = [];
        $rest = [];
        foreach ($readyRowsDisplay as $r) {
            $b = admin_order_status_badge(['kind' => 'ready'] + $r);
            if (!empty($b['needs_action'])) {
                $urgent[] = $r;
            } else {
                $rest[] = $r;
            }
        }
        $readyRowsDisplay = array_merge($urgent, $rest);
    }
?>
<section class="admin-queue" aria-label="Ready-to-wear orders">
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table">
            <caption class="sr-only">Ready-to-wear orders</caption>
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
            <?php foreach ($readyRowsDisplay as $row):
                $pair = json_decode($row['product_snapshot'], true) ?: [];
                $number = ready_order_number((int) $row['id']);
                $destination = admin_request_url($section === 'ready' ? $context : ['view' => 'ready'], (int) $row['id']);
                $createdDate = new DateTimeImmutable($row['created_at']);
                $badge = admin_order_status_badge(['kind' => 'ready'] + $row);
                $rowClass = !empty($badge['needs_action']) ? 'ui-row--attention' : (in_array($badge['tone'], ['success', 'danger'], true) ? 'ui-row--muted' : '');
            ?>
                <tr class="<?= $rowClass ?>" data-ready-order="<?= (int) $row['id'] ?>" data-row-href="<?= request_escape($destination) ?>">
                    <td class="ui-col-nowrap"><a class="ui-ref-link" href="<?= request_escape($destination) ?>"><?= request_escape($number) ?></a></td>
                    <td><strong><?= request_escape($pair['name'] ?? 'Submitted product') ?></strong><small><?= (int) $row['item_count'] > 1 ? '+' . ((int) $row['item_count'] - 1) . ' more · ' : '' ?>Qty <?= (int) $row['quantity'] ?></small></td>
                    <td class="ui-col-type">Ready-to-wear</td>
                    <td><?= request_escape(trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email']) ?></td>
                    <td class="ui-col-date"><time datetime="<?= request_escape($createdDate->format('Y-m-d')) ?>"><?= request_escape($createdDate->format('M j, Y')) ?></time></td>
                    <td><?php admin_render_status_badge($badge); ?></td>
                    <td class="ui-num"><?= request_money((int) $row['total_centavos']) ?></td>
                    <td class="ui-num"><a class="ui-row-chevron" href="<?= request_escape($destination) ?>" aria-label="Open order <?= request_escape($number) ?>" title="Open order"><?= customer_icon('chevron') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
