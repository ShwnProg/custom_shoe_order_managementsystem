<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var string $opKind
 * @var AdminOperations $ops
 * @var string $opAction
 * @var bool $opAdmin
 * @var Closure $opFields
 * @var array $opOrder
 * @var array $opWork
 */

require_once __DIR__.'/icon.php';
if(RefundRequests::blocked($conn,$opKind,(int)$opOrder['id']))return;
if(!$opAdmin&&RefundRequests::installed($conn)&&$ops->totals($opKind,(int)$opOrder['id'])['received']>0)return;
if(!DeliveryWorkflow::managed($opOrder)||in_array($opOrder['status'],['cancelled','rejected','completed'],true)||(in_array($opWork['fulfillment'],['shipped','delivered','completed','cancelled'],true)&&!($opAdmin&&($opWork['exception_status']??'')==='returned'&&!empty($opWork['return_received_at']))))return;
if(!$opAdmin&&$opWork['confirmed_at']){ ?><p class="order-muted">This order is confirmed. Contact VELTRA to request cancellation.</p><?php return; }
?>
<section id="order-cancellation" class="request-panel workflow-cancel-panel <?= $opAdmin?'admin-danger':'' ?>" aria-label="Order cancellation">
<details class="workflow-disclosure">
    <summary><span>Cancel this order</span><?= customer_icon('chevron','workflow-disclosure-chevron') ?></summary>
    <div class="workflow-disclosure-body">
        <p class="workflow-cancel-note">Cancellation preserves the order history. Any collected payment is refunded separately after review by the assigned Staff member.</p>
        <form method="post" action="<?= request_escape($opAction) ?>"><?php $opFields(); ?>
            <div class="request-field"><label for="cancellation-reason">Cancellation reason</label><textarea id="cancellation-reason" name="reason" maxlength="1500" rows="3" required></textarea></div>
            <?php if(($opOrder['shoe_source']??'')==='own'&&!empty($opOrder['shoes_received'])): ?><div class="request-field"><label for="return-details">Return arrangements for customer shoes</label><textarea id="return-details" name="return_details" maxlength="1500" rows="3" required></textarea></div><?php endif; ?>
            <button class="request-secondary" name="action" value="cancel" <?= $opAdmin?'data-admin-confirm disabled':'' ?>>Cancel order</button>
        </form>
    </div>
</details>
</section>
