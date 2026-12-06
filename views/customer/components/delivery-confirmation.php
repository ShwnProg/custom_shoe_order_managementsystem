<?php
/**
 * Delivery uses the existing locked shipment record; courier/tracking are never re-entered.
 * @var PDO $conn
 * @var AdminOperations $wfOps
 * @var array $wfWork
 * @var int $wfId
 * @var string $wfKind
 * @var string $wfRetryKey
 * @var Closure $wfFields
 * @var bool $wfIsCod
 */
$deliveryNow=str_replace(' ','T',(string)$wfOps->query('SELECT NOW()')->fetchColumn());
$deliveryRetry=$_SESSION['delivery_confirmation_retry'][$wfRetryKey]??[];unset($_SESSION['delivery_confirmation_retry'][$wfRetryKey]);
$deliveryDialogId='delivery-confirm-'.$wfKind.'-'.$wfId;
?>
<script src="<?= request_escape(app_url('src/js/delivery-confirmation.js?v=1')) ?>" defer></script>
<button type="button" class="request-primary" data-delivery-open="<?= request_escape($deliveryDialogId) ?>">Mark as delivered</button>
<dialog id="<?= request_escape($deliveryDialogId) ?>" class="delivery-confirm-dialog" aria-labelledby="<?= request_escape($deliveryDialogId) ?>-title" data-delivery-dialog data-server-now="<?= request_escape($deliveryNow) ?>" <?= !empty($deliveryRetry['error'])?'data-delivery-retry':'' ?>>
 <form method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>" class="workflow-action-form">
  <?php $wfFields(); ?>
  <header class="delivery-confirm-heading"><h2 id="<?= request_escape($deliveryDialogId) ?>-title">Confirm delivery</h2><button type="button" class="admin-icon-button" data-delivery-close aria-label="Close delivery confirmation"><?= customer_icon('x') ?></button></header>
  <p>Confirm that the customer has received this order.</p>
  <dl class="delivery-confirm-shipment"><div><dt>Courier</dt><dd><?= request_escape($wfWork['courier']) ?></dd></div><div><dt>Tracking number</dt><dd><?= request_escape($wfWork['tracking']) ?></dd></div></dl>
  <?php if(!empty($deliveryRetry['error'])): ?><p class="workflow-form-error" role="alert"><?= request_escape($deliveryRetry['error']) ?></p><?php endif; ?>
  <div class="request-field"><label for="<?= request_escape($deliveryDialogId) ?>-date">Delivered on</label><input id="<?= request_escape($deliveryDialogId) ?>-date" type="datetime-local" name="delivered_at" value="<?= request_escape($deliveryRetry['delivered_at']??substr($deliveryNow,0,16)) ?>" max="<?= request_escape(substr($deliveryNow,0,16)) ?>" data-delivery-date required><small>Filled automatically. Change it only when recording an earlier delivery.</small></div>
  <div class="request-field"><label for="<?= request_escape($deliveryDialogId) ?>-note">Notes (optional)</label><textarea id="<?= request_escape($deliveryDialogId) ?>-note" name="reason" maxlength="500" rows="2" placeholder="Add details only if needed."><?= request_escape($deliveryRetry['reason']??'') ?></textarea></div>
  <?php if($wfIsCod): ?><p class="workflow-help">This confirms delivery only. Report COD collection separately.</p><?php endif; ?>
  <footer class="request-actions"><button type="button" class="request-secondary" data-delivery-close>Cancel</button><button type="submit" class="request-primary" name="action" value="deliver">Confirm delivery</button></footer>
 </form>
</dialog>
<noscript><p class="workflow-help">Enable JavaScript to open the delivery confirmation.</p></noscript>
