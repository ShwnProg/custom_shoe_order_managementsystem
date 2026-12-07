<?php
/**
 * View context supplied by the including page/controller.
 * @var string $actionUrl
 * @var Closure $buttonForm
 * @var bool $catalog
 * @var PDO $conn
 * @var array $currentUser
 * @var Closure $fields
 * @var int $id
 * @var array $order
 * @var bool $own
 * @var array $shoe
 * @var string $status
 * @var bool $studio
 */

if(DeliveryWorkflow::managed($order??[])&&($order['status']??'')!=='under_review')return;

if(AdminOperations::enabled($conn)){
 $permissionOps=new AdminOperations($conn);$permissionActor=(int)$currentUser['user_id'];
 if($status==='under_review'&&!$permissionOps->can($permissionActor,'review'))return;
 if(in_array($status,['in_production','quality_check','shipped','ready_for_pickup'],true)&&!$permissionOps->can($permissionActor,'production'))return;
}
$requestWork=AdminOperations::enabled($conn)?(new AdminOperations($conn))->work('request',$order):['qc_state'=>'pass'];
$requestRules=OrderManagement::rules('request',$order,$requestWork);
$usesShopShippingAddress = $own && $status === 'under_review' && DeliveryWorkflow::managed($order) && (new CustomerAddress($conn))->installed();
$quoteShopAddress = $usesShopShippingAddress ? AdminSettings::shippingAddress($conn) : '';
if ($status === 'under_review'): ?>
<section class="request-panel" id="order-review">
    <h2><?= $studio?'3D checkout':'Review the request' ?></h2>
    <?php if($studio): ?><p>3D designs use calculated catalog prices. The customer must confirm fulfillment and place this order through checkout. No manual quote is needed.</p><?php endif; ?>
    <?php if(!$studio): ?>
    <details class="request-admin-form" open>
        <summary>Send a quote</summary>
        <form action="<?= request_escape($actionUrl) ?>" method="post" data-quote-form>
            <?php $fields(); ?>
            <?php $quoteRecovery=$_SESSION['operation_form']??null;if(($quoteRecovery['action']??'')==='quote'&&(int)($quoteRecovery['id']??0)===$id&&!empty($quoteRecovery['error'])): ?><p class="request-notice" role="alert"><?= request_escape($quoteRecovery['error']) ?> Your quote has not been sent. Check the details and try again.</p><?php endif; ?>
            <?php if ($catalog): ?><p>The quote includes the selected shoe’s current catalog price.</p><?php endif; ?>
            <?php if ($studio): ?><p>The amount below includes the shoes and customization for all <?= (int) $shoe['quantity'] ?> pair(s).</p><?php endif; ?>
            <div class="request-two-columns">
                <div class="request-field"><label for="customization-cost"><?= $studio ? 'Total shoe and customization cost for all pairs (PHP)' : 'Customization cost (PHP)' ?></label><input id="customization-cost" name="customization_cost" type="number" min="0" max="9999999.99" step=".01" value="<?= $studio ? request_escape(number_format(($shoe['pricing']['lineCentavos']??0)/100,2,'.','')) : '' ?>" required></div>
                <div class="request-field"><label for="delivery-cost">Delivery charges (PHP)</label><input id="delivery-cost" name="delivery_cost" type="number" min="0" max="9999999.99" step=".01" value="0" <?= ($shoe['request_details']['fulfillment']??null)==='pickup'?'readonly aria-describedby="quote-pickup-note"':'' ?> required><?php if(($shoe['request_details']['fulfillment']??null)==='pickup'): ?><small id="quote-pickup-note">The customer selected pickup. No delivery fee applies.</small><?php endif; ?></div>
            </div>
            <p class="request-notice">After accepting the quote, the customer pays securely by card through Stripe in My Orders. Payment is confirmed automatically.</p>
            <?php if ($usesShopShippingAddress): ?>
                <div class="quote-note-box quote-note-box--shipping">
                    <strong>Send customer’s shoes to VELTRA</strong>
                    <?php if ($quoteShopAddress !== ''): ?><p><?= nl2br(request_escape($quoteShopAddress)) ?></p>
                    <?php else: ?><p>Add the shop shipping address before sending this quote.</p><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'settings']).'#shop-shipping-address') ?>">Open shop settings</a><?php endif; ?>
                </div>
                <div class="request-field"><label for="shoe-instructions">Shipping notes (optional)</label><textarea id="shoe-instructions" name="shoe_instructions" rows="2" maxlength="1050" placeholder="e.g. Include your order number inside the parcel"></textarea></div>
            <?php elseif ($own): ?><div class="request-field"><label for="shoe-instructions">Shipping or drop-off instructions</label><textarea id="shoe-instructions" name="shoe_instructions" rows="3" maxlength="1500" required></textarea></div><?php endif; ?>
            <div class="request-field"><label for="quote-message">Message to customer <small>(required if the quote changes the design estimate)</small></label><textarea id="quote-message" name="message" rows="3" maxlength="1500"></textarea></div>
            <?php if (!$usesShopShippingAddress || $quoteShopAddress !== ''): ?><button class="request-primary" name="action" value="quote" data-admin-confirm disabled>Send Quote</button><?php endif; ?>
        </form>
    </details>
    <?php endif; ?>
    <details class="request-admin-form">
        <summary>Request changes</summary>
        <form action="<?= request_escape($actionUrl) ?>" method="post">
            <?php $fields(); ?>
            <div class="request-field"><label for="change-message">What should the customer change?</label><textarea id="change-message" name="message" rows="3" maxlength="1500" required></textarea></div>
            <button class="request-primary" name="action" value="request_changes" data-admin-confirm disabled>Request Changes</button>
        </form>
    </details>
</section>
<?php elseif ($status === 'accepted'): ?>
<section class="request-panel" id="order-review">
    <h2><?= $studio?'3D order · Production':'Prepare for production' ?></h2>
    <?php if($studio): ?><p>The order price is confirmed. Production can start once payment is verified.</p><?php endif; ?>
    <ul>
        <li><?= $order['payment_verified'] ? 'Payment verified' : 'Payment verification pending' ?></li>
        <?php if ($own): ?>
            <li><?= $order['shoes_received'] ? 'Shoes received' : 'Waiting for shoes' ?></li>
            <li><?= $order['shoes_inspected'] ? 'Shoes inspected' : 'Inspection pending' ?></li>
        <?php elseif ($catalog): ?><li>VELTRA pair reserved</li><?php endif; ?>
    </ul>
    <div class="request-actions">
        <?php
        if (!$order['payment_verified']&&!AdminOperations::enabled($conn)) $buttonForm('verify_payment', 'Verify Payment');
        if ($own && !$order['shoes_received']) $buttonForm('receive', 'Mark Shoes Received');
        if ($own && $order['shoes_received'] && !$order['shoes_inspected']) $buttonForm('inspect', 'Confirm Inspection');
        if ($order['payment_verified'] && (!$own || ($order['shoes_received'] && $order['shoes_inspected']))) $buttonForm('produce', 'Start Production', true);
        ?>
    </div>
</section>
<?php elseif (in_array($status, ['in_production', 'quality_check', 'shipped', 'ready_for_pickup'], true)): ?>
<section class="request-panel" id="order-review">
    <h2>Update production</h2>
    <?php if ($status === 'in_production'): $buttonForm('quality_check', 'Move to Quality Check', true); ?>
    <?php elseif ($status === 'quality_check'): ?>
        <?php if($requestRules['dispatch']): ?>
        <form action="<?= request_escape($actionUrl) ?>" method="post">
            <?php $fields(); ?>
            <div class="request-field"><label for="fulfillment-message">Tracking or pickup details <small>(optional)</small></label><textarea id="fulfillment-message" name="message" rows="3" maxlength="1500"></textarea></div>
            <div class="request-actions"><?php if($requestRules['method']!=='delivery'): ?><button class="request-secondary" name="action" value="ready_for_pickup" data-admin-confirm disabled>Ready for Pickup</button><?php endif; ?><?php if($requestRules['method']!=='pickup'): ?><button class="request-primary" name="action" value="shipped" data-admin-confirm disabled>Mark Shipped</button><?php endif; ?></div>
        </form>
        <?php else: ?><p>Complete and pass the quality-control checklist below before dispatching this order.</p><?php endif; ?>
    <?php else: $buttonForm('complete', 'Mark Completed', true); endif; ?>
</section>
<?php endif; ?>

