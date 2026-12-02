<?php
if(!DeliveryWorkflow::managed($opOrder)||in_array($opOrder['status'],['cancelled','rejected','completed'],true)||in_array($opWork['fulfillment'],['shipped','delivered','completed','cancelled'],true))return;
if(!$opAdmin&&$opWork['confirmed_at']){ ?><p class="order-muted">This order is confirmed. Contact VELTRA to request cancellation.</p><?php return; }
?>
<details class="request-panel"><summary>Cancel this order</summary><p>Cancellation preserves the order history. Any collected payment is refunded separately after Admin review.</p>
<form method="post" action="<?= request_escape($opAction) ?>"><?php $opFields(); ?><div class="request-field"><label for="cancellation-reason">Cancellation reason</label><textarea id="cancellation-reason" name="reason" maxlength="1500" required></textarea></div>
<?php if(($opOrder['shoe_source']??'')==='own'&&!empty($opOrder['shoes_received'])): ?><div class="request-field"><label for="return-details">Return arrangements for customer shoes</label><textarea id="return-details" name="return_details" maxlength="1500" required></textarea></div><?php endif; ?>
<button class="request-secondary" name="action" value="cancel" <?= $opAdmin?'data-admin-confirm disabled':'' ?>>Cancel order</button></form></details>
