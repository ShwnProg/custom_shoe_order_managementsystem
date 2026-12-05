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
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table">
            <caption class="sr-only"><?= request_escape($sectionTitle) ?></caption>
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
                <?php foreach ($tableRows as $row):
                    $requestId = (int) $row['id'];
                    $requestNumber = request_number($requestId);
                    $rowContext = $section === 'dashboard' ? ['view' => $row['shoe_source'] === 'studio' ? 'studio' : 'requests'] : $context;
                    $requestUrl = admin_request_url($rowContext, $requestId);
                    $name = trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email'];
                    $shoe = json_decode($row['shoe_snapshot'] ?? 'null', true) ?: [];
                    $dateValue = $row['created_at'] ?? $row['updated_at'];
                    $dateObj = new DateTimeImmutable($dateValue);
                    $typeLabel = $row['shoe_source'] === 'studio' ? '3D design' : ($row['shoe_source'] === 'own' ? 'Own shoe' : 'Reference');
                    $shoeTitle = !empty($shoe['name']) ? (string) $shoe['name'] : ($row['shoe_source'] === 'own' ? 'Customer-owned shoes' : 'Custom shoe design');
                    $quoteTotal = isset($row['quote_total']) && $row['quote_total'] !== null ? (int) $row['quote_total'] : null;
                    $estimate = isset($shoe['pricing']['lineCentavos']) ? (int) $shoe['pricing']['lineCentavos'] : null;
                    $badge = $section === 'payments'
                        ? ['label' => !empty($row['payment_verified']) ? 'Completed' : 'Verify payment', 'tone' => !empty($row['payment_verified']) ? 'success' : 'warning', 'needs_action' => empty($row['payment_verified'])]
                        : admin_order_status_badge(['kind' => 'request'] + $row);
                    $rowClass = !empty($badge['needs_action']) ? 'ui-row--attention' : (in_array($badge['tone'], ['success', 'danger'], true) ? 'ui-row--muted' : '');
                ?>
                <tr class="admin-queue-row <?= $rowClass ?>" data-row-href="<?= request_escape($requestUrl) ?>">
                    <td class="ui-col-nowrap"><a class="ui-ref-link" href="<?= request_escape($requestUrl) ?>"><?= request_escape($requestNumber) ?></a></td>
                    <td>
                        <div class="ui-item-cell">
                            <?php if ($row['shoe_source'] === 'studio'): ?><img class="ui-item-thumb" src="<?= request_escape(request_image_url('reference', $requestId)) ?>" alt="" loading="lazy"><?php endif; ?>
                            <div class="ui-item-copy">
                                <strong><?= request_escape($shoeTitle) ?></strong>
                                <?php if (!empty($shoe['template_name']) && $shoe['template_name'] !== $shoeTitle): ?><small><?= request_escape($shoe['template_name']) ?></small><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td class="ui-col-type"><?= request_escape($typeLabel) ?></td>
                    <td><?= request_escape($name) ?></td>
                    <td class="ui-col-date"><time datetime="<?= request_escape($dateObj->format('Y-m-d')) ?>"><?= request_escape($dateObj->format('M j, Y')) ?></time></td>
                    <td><?php admin_render_status_badge($badge); ?></td>
                    <td class="ui-num">
                        <?php if ($quoteTotal !== null): ?>
                            <?= request_money($quoteTotal) ?>
                        <?php elseif ($estimate !== null): ?>
                            <?= request_money($estimate) ?><small>Estimate</small>
                        <?php else: ?>
                            <span class="ui-col-date">Pending quote</span>
                        <?php endif; ?>
                    </td>
                    <td class="ui-num"><a class="ui-row-chevron" href="<?= request_escape($requestUrl) ?>" aria-label="Open order <?= request_escape($requestNumber) ?>" title="Open order"><?= customer_icon('chevron') ?></a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
