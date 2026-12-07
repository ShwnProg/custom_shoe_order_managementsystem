<?php
/**
 * View context supplied by the including page/controller.
 * @var array $context
 * @var array $rows
 * @var string $section
 * @var string $sectionTitle
 */

require_once __DIR__ . '/order-status-helper.php';

// When viewing unfiltered requests/studio lists, surface needs-action rows first on this page.
$tableRows = $rows;
if (($context['status'] ?? '') === '' && count($tableRows) > 1) {
    $urgent = [];
    $rest = [];
    foreach ($tableRows as $r) {
        $b = admin_order_status_badge(['kind' => 'request'] + $r);
        if (!empty($b['needs_action'])) {
            $urgent[] = $r;
        } else {
            $rest[] = $r;
        }
    }
    $tableRows = array_merge($urgent, $rest);
}
?>
<section class="admin-queue" aria-label="<?= request_escape($section === 'studio' ? '3D design orders' : 'Reference requests') ?>">
    <div class="ui-table-wrap ops-table-wrap order-table-wrap">
        <table class="ui-table ops-table order-table" role="table">
            <caption class="sr-only"><?= request_escape($sectionTitle) ?></caption>
            <?php require __DIR__ . '/order-table-head.php'; ?>
            <tbody role="rowgroup">
                <?php foreach ($tableRows as $row):
                    $requestId = (int) $row['id'];
                    $requestNumber = request_number($requestId);
                    $rowContext = $section === 'dashboard' ? ['view' => $row['shoe_source'] === 'studio' ? 'studio' : 'requests'] : $context;
                    $requestUrl = admin_request_url($rowContext, $requestId);
                    $name = trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email'];
                    $shoe = json_decode($row['shoe_snapshot'] ?? 'null', true) ?: [];
                    $dateValue = $row['created_at'] ?? $row['updated_at'];
                    $dateObj = new DateTimeImmutable($dateValue);
                    $typeLabel = $row['shoe_source'] === 'studio' ? '3D design' : ($row['shoe_source'] === 'own' ? 'Own shoes' : 'Reference');
                    $shoeTitle = !empty($shoe['name']) ? (string) $shoe['name'] : ($row['shoe_source'] === 'own' ? 'Customer-owned shoes' : 'Custom shoe design');
                    $quoteTotal = isset($row['quote_total']) && $row['quote_total'] !== null ? (int) $row['quote_total'] : null;
                    $estimate = isset($shoe['pricing']['lineCentavos']) ? (int) $shoe['pricing']['lineCentavos'] : null;
                    $badge = $section === 'payments'
                        ? ['label' => !empty($row['payment_verified']) ? 'Completed' : 'Verify payment', 'tone' => !empty($row['payment_verified']) ? 'success' : 'warning', 'needs_action' => empty($row['payment_verified'])]
                        : admin_order_status_badge(['kind' => 'request'] + $row);
                    $rowClass = !empty($badge['needs_action']) ? 'ui-row--attention' : (in_array($badge['tone'], ['success', 'danger'], true) ? 'ui-row--muted' : '');
                ?>
                <tr role="row" class="admin-queue-row <?= $rowClass ?>" data-row-href="<?= request_escape($requestUrl) ?>">
                    <th scope="row" role="rowheader" class="order-table-id"><?= request_escape($requestNumber) ?></th>
                    <td role="cell" class="order-table-product">
                        <div class="ui-item-cell">
                            <?php if ($row['shoe_source'] === 'studio'): ?><img class="ui-item-thumb" src="<?= request_escape(request_image_url('reference', $requestId)) ?>" alt="" loading="lazy"><?php endif; ?>
                            <div class="ui-item-copy">
                                <strong><?= request_escape($shoeTitle) ?></strong>
                                <small><?= request_escape($typeLabel) ?><?php if (!empty($shoe['template_name']) && $shoe['template_name'] !== $shoeTitle): ?> · <?= request_escape($shoe['template_name']) ?><?php endif; ?></small>
                            </div>
                        </div>
                    </td>
                    <td role="cell" class="order-table-customer"><span class="order-table-label" aria-hidden="true">Customer</span><?= request_escape($name) ?></td>
                    <td role="cell" class="ui-col-date order-table-date"><span class="order-table-label" aria-hidden="true">Placed</span><time datetime="<?= request_escape($dateObj->format('Y-m-d')) ?>"><?= request_escape($dateObj->format('M j, Y')) ?></time></td>
                    <td role="cell" class="order-table-status"><?php admin_render_status_badge($badge); ?></td>
                    <td role="cell" class="ui-num order-table-total"><span class="order-table-label" aria-hidden="true">Total</span>
                        <?php if ($quoteTotal !== null): ?>
                            <?= request_money($quoteTotal) ?>
                        <?php elseif ($estimate !== null): ?>
                            <?= request_money($estimate) ?><small>Estimate</small>
                        <?php else: ?>
                            <span class="order-table-unpriced"><?= in_array($row['status'], ['cancelled', 'rejected', 'declined'], true) ? 'No quote' : 'Pending quote' ?></span>
                        <?php endif; ?>
                    </td>
                    <td role="cell" class="ui-num order-table-action"><a class="order-table-open" href="<?= request_escape($requestUrl) ?>" aria-label="View order <?= request_escape($requestNumber) ?>">View order <?= customer_icon('chevron') ?></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
