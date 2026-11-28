<?php
$status = $readyOrder['status'];
if(empty($adminArea)&&AdminOperations::enabled($conn)){require __DIR__.'/customer-ready-order.php';return;}
?>
<?php if (empty($adminArea)): ?><p class="my-orders-back"><a class="request-link" href="<?= request_escape(request_order_url()) ?>"><?= customer_icon('arrow') ?>Back to My Orders</a></p><?php endif; ?>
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
        <h3 class="my-orders-files-heading"><?= $readyOrder['fulfillment'] === 'pickup' ? 'Store pickup' : 'Delivery' ?></h3>
        <p><?= request_escape($readyOrder['contact_name']) ?><br><?= request_escape($readyOrder['contact_phone']) ?></p>
        <?php if ($readyOrder['delivery_address']): ?><p class="request-text"><?= request_escape($readyOrder['delivery_address']) ?></p><?php endif; ?>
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
        <?php if ($status === 'awaiting_payment'): ?><p>Complete your card payment in Payments below.</p><?php endif; ?>
        <?php if ($status === 'cod_pending'): ?><p>Pay in cash when your order is delivered.</p><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/order-operations.php'; ?>

