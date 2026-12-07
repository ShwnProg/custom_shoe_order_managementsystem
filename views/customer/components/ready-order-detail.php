<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $readyItems
 * @var array $readyOrder
 */

$status = $readyOrder['status'];
if(empty($adminArea)&&AdminOperations::enabled($conn)){require __DIR__.'/customer-ready-order.php';return;}
if (!empty($adminArea)):
    require_once __DIR__ . '/../../admin/components/order-status-helper.php';
    ob_start();
    $opDeferWorkspace = true;
    $opDeferSecondary = true;
    require __DIR__ . '/order-operations.php';
    $adminActionPanel = ob_get_clean();
    $readyBadge = admin_order_status_badge([
        'kind' => 'ready',
        'source' => 'ready',
        'status' => $status,
        'fulfillment_status' => $opWork['fulfillment'] ?? 'unconfirmed',
        'payment_method' => $readyOrder['payment_method'] ?? 'card',
        'workflow_version' => $readyOrder['workflow_version'] ?? 0,
        'pending_payments' => $opPending ?? 0,
    ]);
?>
<div class="order-workspace-grid">
    <div class="order-workspace-main">
        <section class="request-panel order-items-card">
            <?php $readyTotalPairs = array_sum(array_map(static fn ($row): int => (int) $row['quantity'], $readyItems)); ?>
            <div class="request-summary">
                <h2>Ordered items</h2>
                <span class="order-source-chip"><?= $readyTotalPairs ?> <?= $readyTotalPairs === 1 ? 'pair' : 'pairs' ?></span>
            </div>
            <ul class="order-line-list">
                <?php foreach ($readyItems as $item):
                    $pair = json_decode($item['product_snapshot'], true, flags: JSON_THROW_ON_ERROR);
                    $qty = (int) $item['quantity'];
                    $unitCentavos = (int) ($item['unit_centavos'] ?? $readyOrder['unit_centavos'] ?? 0);
                    $lineCentavos = $unitCentavos * $qty;
                ?>
                <li class="order-line-item">
                    <div class="order-line-copy">
                        <strong><?= request_escape($pair['name']) ?></strong>
                        <span><?= request_escape($pair['color']) ?> &middot; Size <?= (int) $pair['eu_size'] ?> &middot; Qty <?= $qty ?></span>
                    </div>
                    <?php if ($unitCentavos > 0): ?>
                    <div class="order-line-price">
                        <strong><?= request_money($lineCentavos) ?></strong>
                        <?php if ($qty > 1): ?><span><?= request_money($unitCentavos) ?> each</span><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <dl class="order-items-totals">
                <div><dt>Subtotal</dt><dd><?= request_money((int) $readyOrder['subtotal_centavos']) ?></dd></div>
                <div><dt>Delivery</dt><dd><?= request_money((int) $readyOrder['delivery_centavos']) ?></dd></div>
                <div class="is-total"><dt>Total</dt><dd><?= request_money((int) $readyOrder['total_centavos']) ?></dd></div>
            </dl>
        </section>

        <section class="request-panel order-customer-card">
            <div class="request-summary">
                <h2>Customer &amp; delivery</h2>
                <span class="order-source-chip"><?= $readyOrder['fulfillment'] === 'pickup' ? 'Store pickup' : 'Delivery' ?></span>
            </div>
            <?php
                $readyCustomerName = trim($readyOrder['firstname'] . ' ' . $readyOrder['lastname']);
                $readySameRecipient = strcasecmp(trim((string) ($readyOrder['contact_name'] ?? '')), $readyCustomerName) === 0;
            ?>
            <div class="order-customer-grid">
                <div class="order-customer-col">
                    <h3>Customer</h3>
                    <p class="order-rail-person">
                        <strong><?= request_escape($readyCustomerName) ?></strong>
                        <span><?= request_escape($readyOrder['email']) ?></span>
                        <?php if ($readySameRecipient && !empty($readyOrder['contact_phone'])): ?>
                            <span><?= request_escape($readyOrder['contact_phone']) ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if (!$readySameRecipient): ?>
                    <dl class="order-rail-meta">
                        <div><dt>Recipient</dt><dd><?= request_escape($readyOrder['contact_name']) ?><br><?= request_escape($readyOrder['contact_phone']) ?></dd></div>
                    </dl>
                    <?php endif; ?>
                </div>
                <div class="order-customer-col">
                    <h3><?= $readyOrder['fulfillment'] === 'pickup' ? 'Fulfillment' : 'Delivery address' ?></h3>
                    <p class="order-customer-address"><?= $readyOrder['delivery_address'] ? nl2br(request_escape($readyOrder['delivery_address'])) : 'Store pickup' ?></p>
                </div>
            </div>
        </section>

        <?php if (isset($opRules)): ?>
            <?php require __DIR__ . '/order-payment-records.php'; ?>
            <?php require __DIR__ . '/order-workspace.php'; ?>
            <?php require __DIR__ . '/delivery-cancellation.php'; ?>
        <?php endif; ?>
    </div>
    <aside class="order-workspace-rail" aria-label="Order actions">
        <?= $adminActionPanel ?>
    </aside>
</div>
<?php return; endif; ?>
<p class="my-orders-back"><a class="request-link" href="<?= request_escape(request_order_url()) ?>"><?= customer_icon('arrow') ?>Back to My Orders</a></p>
<div class="request-details-layout">
    <section class="request-panel request-details-overview">
        <div class="request-summary">
            <h2><?= request_escape(ready_order_number((int) $readyOrder['id'])) ?></h2>
            <span class="request-status" data-status="<?= ReadyPairOrders::canCancel($status) ? 'quoted' : ($status === 'paid' ? 'completed' : 'declined') ?>"><?= request_escape($customerStage['label'] ?? ReadyPairOrders::STATUSES[$status]) ?></span>
        </div>
        <?php if (!empty($adminArea)): ?><p><strong><?= request_escape(trim($readyOrder['firstname'].' '.$readyOrder['lastname'])) ?></strong><br><?= request_escape($readyOrder['email']) ?></p><?php endif; ?>
        <?php foreach ($readyItems as $item): $pair = json_decode($item['product_snapshot'], true, flags: JSON_THROW_ON_ERROR); ?>
            <p><strong><?= request_escape($pair['name']) ?></strong><br><?= request_escape($pair['color']) ?> &middot; Size <?= (int) $pair['eu_size'] ?> &middot; Qty <?= (int) $item['quantity'] ?></p>
        <?php endforeach; ?>
        <?php if (!empty($adminArea)): ?>
        <dl class="order-info-grid">
            <div><dt>Recipient</dt><dd><?= request_escape($readyOrder['contact_name']) ?><br><?= request_escape($readyOrder['contact_phone']) ?></dd></div>
            <div><dt><?= $readyOrder['fulfillment'] === 'pickup' ? 'Store pickup' : 'Delivery address' ?></dt><dd><?= $readyOrder['delivery_address'] ? nl2br(request_escape($readyOrder['delivery_address'])) : 'Store pickup' ?></dd></div>
        </dl>
        <?php else: ?>
        <h3 class="my-orders-files-heading"><?= $readyOrder['fulfillment'] === 'pickup' ? 'Store pickup' : 'Delivery' ?></h3>
        <p><?= request_escape($readyOrder['contact_name']) ?><br><?= request_escape($readyOrder['contact_phone']) ?></p>
        <?php if ($readyOrder['delivery_address']): ?><p class="request-text"><?= request_escape($readyOrder['delivery_address']) ?></p><?php endif; ?>
        <?php endif; ?>
        <?php if (ReadyPairOrders::canCancel($status) && empty($adminArea) && !AdminOperations::enabled($conn)): ?>
            <form method="post" action="<?= request_escape(app_url('controllers/cancel_ready_order.php')) ?>" class="ready-cancel" data-ready-cancel>
                <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                <input type="hidden" name="order_id" value="<?= (int) $readyOrder['id'] ?>">
                <button type="submit" class="request-secondary">Cancel order</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="request-panel">
        <h2>Payment summary</h2>
        <p><?= request_escape(ReadyPairOrders::PAYMENT_METHODS[$readyOrder['payment_method']] ?? 'Payment method unspecified') ?></p>
        <dl class="request-pricing">
            <div><dt>Subtotal</dt><dd><?= request_money((int) $readyOrder['subtotal_centavos']) ?></dd></div>
            <div><dt>Delivery</dt><dd><?= request_money((int) $readyOrder['delivery_centavos']) ?></dd></div>
            <div><dt>Total</dt><dd><?= request_money((int) $readyOrder['total_centavos']) ?></dd></div>
        </dl>
        <?php if (empty($adminArea)): ?>
        <?php if ($status === 'awaiting_payment'): ?><p>Complete your card payment in Payments below.</p><?php endif; ?>
        <?php if ($status === 'cod_pending'): ?><p>Pay in cash when your order is delivered.</p><?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/order-operations.php'; ?>

