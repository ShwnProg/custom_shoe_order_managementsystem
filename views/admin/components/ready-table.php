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
    <div class="ui-table-wrap ops-table-wrap order-table-wrap">
        <table class="ui-table ops-table order-table" role="table">
            <caption class="sr-only">Ready-to-wear orders</caption>
            <?php require __DIR__ . '/order-table-head.php'; ?>
            <tbody role="rowgroup">
            <?php foreach ($readyRowsDisplay as $row):
                $pair = json_decode($row['product_snapshot'], true) ?: [];
                $number = ready_order_number((int) $row['id']);
                $destination = admin_request_url($section === 'ready' ? $context : ['view' => 'ready'], (int) $row['id']);
                $createdDate = new DateTimeImmutable($row['created_at']);
                $badge = admin_order_status_badge(['kind' => 'ready'] + $row);
                $rowClass = !empty($badge['needs_action']) ? 'ui-row--attention' : (in_array($badge['tone'], ['success', 'danger'], true) ? 'ui-row--muted' : '');
            ?>
                <tr role="row" class="<?= $rowClass ?>" data-ready-order="<?= (int) $row['id'] ?>" data-row-href="<?= request_escape($destination) ?>">
                    <th scope="row" role="rowheader" class="order-table-id"><?= request_escape($number) ?></th>
                    <td role="cell" class="order-table-product"><strong><?= request_escape($pair['name'] ?? 'Submitted product') ?></strong><small>Ready-to-wear · <?= (int) $row['item_count'] > 1 ? '+' . ((int) $row['item_count'] - 1) . ' more · ' : '' ?>Qty <?= (int) $row['quantity'] ?></small></td>
                    <td role="cell" class="order-table-customer"><span class="order-table-label" aria-hidden="true">Customer</span><?= request_escape(trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email']) ?></td>
                    <td role="cell" class="ui-col-date order-table-date"><span class="order-table-label" aria-hidden="true">Placed</span><time datetime="<?= request_escape($createdDate->format('Y-m-d')) ?>"><?= request_escape($createdDate->format('M j, Y')) ?></time></td>
                    <td role="cell" class="order-table-status"><?php admin_render_status_badge($badge); ?></td>
                    <td role="cell" class="ui-num order-table-total"><span class="order-table-label" aria-hidden="true">Total</span><?= request_money((int) $row['total_centavos']) ?></td>
                    <td role="cell" class="ui-num order-table-action"><a class="order-table-open" href="<?= request_escape($destination) ?>" aria-label="View order <?= request_escape($number) ?>">View order <?= customer_icon('chevron') ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
