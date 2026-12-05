<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 */

$notificationRows=[];$notificationUnread=0;$notificationTotal=0;
$notificationIsAdmin = ($notificationAudience ?? 'customer') === 'admin';
$notificationLimit = min(100, max(1, (int)($notificationLimit ?? 10)));
$notificationHeadingId = $notificationHeadingId ?? 'notification-panel-title';
if(($conn??null) instanceof PDO&&AdminOperations::enabled($conn)){
    $notificationOps=new AdminOperations($conn);
    $notificationRows=$notificationOps->query('SELECT id,order_kind,order_id,message,read_at,created_at FROM admin_notifications WHERE user_id=? ORDER BY id DESC LIMIT '.$notificationLimit,[(int)$currentUser['user_id']])->fetchAll(PDO::FETCH_ASSOC);
    $notificationCounts=$notificationOps->query('SELECT COUNT(*) AS total, SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) AS unread FROM admin_notifications WHERE user_id=?',[(int)$currentUser['user_id']])->fetch(PDO::FETCH_ASSOC) ?: [];
    $notificationTotal=(int)($notificationCounts['total']??0);
    $notificationUnread=(int)($notificationCounts['unread']??0);
}
$notificationReadCount=max(0,$notificationTotal-$notificationUnread);
if(($currentUser['role']??'')==='staff')$notificationIsAdmin=false;
$notificationEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$notificationEndpoint=app_url('controllers/admin_operations.php');
$notificationCsrf=csrf_token();
?>
<div class="notification-panel__heading" data-unread-total="<?= $notificationUnread ?>"><div><strong id="<?= $notificationEscape($notificationHeadingId) ?>" <?= !empty($notificationEmbeddedPage)?'class="sr-only"':'' ?>>Notifications</strong><p>Your latest order updates</p></div><span class="notification-unread-count"><?= $notificationUnread ?> unread</span></div>
<?php if($notificationTotal > 0): ?>
<div class="notification-panel__toolbar" role="group" aria-label="Notification bulk actions">
    <?php if($notificationUnread > 0): ?>
    <form action="<?= $notificationEscape($notificationEndpoint) ?>" method="post" data-notification-action-form>
        <input type="hidden" name="csrf_token" value="<?= $notificationEscape($notificationCsrf) ?>">
        <button type="submit" name="action" value="mark_all_read" class="notification-bulk-btn"><?= customer_icon('check-double') ?><span>Mark all read</span></button>
    </form>
    <?php endif; ?>
    <?php if($notificationReadCount > 0): ?>
    <form action="<?= $notificationEscape($notificationEndpoint) ?>" method="post" data-notification-action-form>
        <input type="hidden" name="csrf_token" value="<?= $notificationEscape($notificationCsrf) ?>">
        <button type="submit" name="action" value="mark_all_unread" class="notification-bulk-btn"><span class="notification-bulk-dot" aria-hidden="true"></span><span>Mark all unread</span></button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>
<div class="notification-panel__list">
<?php foreach($notificationRows as $notification):
    $notificationLink=app_url('views/customer/orders.php?'.($notification['order_kind']==='ready'?'ready=':'request=').(int)$notification['order_id']);
    if ($notificationIsAdmin) $notificationLink=admin_request_url($notification['order_kind']==='ready'?['view'=>'ready']:[],(int)$notification['order_id']);
    if(($currentUser['role']??'')==='staff')$notificationLink=app_url('views/staff/workspace.php?kind='.$notification['order_kind'].'&order='.(int)$notification['order_id']);
    if($notificationIsAdmin&&$notification['order_kind']==='product')$notificationLink=admin_request_url(['view'=>'products','product'=>(int)$notification['order_id']]);
    if($notification['order_kind']==='refund')$notificationLink=($currentUser['role']==='staff'?app_url('views/staff/workspace.php?view=returns'):admin_request_url(['view'=>'returns'])).'&refund='.(int)$notification['order_id'];
    elseif(str_starts_with($notification['message'],'Return/refund'))$notificationLink.='#order-refunds';
    $notificationMessage = str_ireplace(['ready-made', 'ready-pair'], 'ready-to-wear', $notification['message']);
    $notificationParts = explode(' / ', $notificationMessage, 2);
    $notificationDate = new DateTimeImmutable($notification['created_at']);
    $isUnread = !$notification['read_at'];
?>
<article class="ops-notification<?= $isUnread ? ' is-unread' : '' ?>" data-notification-id="<?= (int)$notification['id'] ?>">
    <span class="notification-item-icon" aria-hidden="true"><?= customer_icon('bag') ?></span>
    <div class="notification-item-body">
        <a href="<?= $notificationEscape($notificationLink) ?>"><strong><?= $notificationEscape(ucfirst($notificationParts[0])) ?></strong><span class="notification-order-label"><?= $notificationEscape($notificationParts[1] ?? ('Order #' . $notification['order_id'])) ?></span></a>
        <div class="notification-item-meta"><time datetime="<?= $notificationEscape($notificationDate->format('Y-m-d\TH:i:s')) ?>" title="<?= $notificationEscape($notificationDate->format('F j, Y · g:i A')) ?>"><?= $notificationEscape($notificationDate->format('M j · g:i A')) ?></time><?php if($isUnread): ?><span class="notification-item-unread">Unread</span><?php endif; ?></div>
        <div class="notification-item-actions">
            <form action="<?= $notificationEscape($notificationEndpoint) ?>" method="post" data-notification-action-form>
                <input type="hidden" name="csrf_token" value="<?= $notificationEscape($notificationCsrf) ?>">
                <input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>">
                <?php if($isUnread): ?>
                <button type="submit" name="action" value="mark_read" class="notification-item-btn" aria-label="<?= $notificationEscape('Mark as read: ' . $notificationParts[0]) ?>"><?= customer_icon('check') ?><span>Mark as read</span></button>
                <?php else: ?>
                <button type="submit" name="action" value="mark_unread" class="notification-item-btn" aria-label="<?= $notificationEscape('Mark as unread: ' . $notificationParts[0]) ?>"><span class="notification-item-dot" aria-hidden="true"></span><span>Mark as unread</span></button>
                <?php endif; ?>
            </form>
            <form action="<?= $notificationEscape($notificationEndpoint) ?>" method="post" data-notification-action-form>
                <input type="hidden" name="csrf_token" value="<?= $notificationEscape($notificationCsrf) ?>">
                <input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>">
                <button type="submit" name="action" value="delete_notification" class="notification-item-btn is-delete" aria-label="<?= $notificationEscape('Delete notification: ' . $notificationParts[0]) ?>"><?= customer_icon('trash') ?><span>Delete</span></button>
            </form>
        </div>
    </div>
</article>
<?php endforeach;if(!$notificationRows): ?><div class="notification-empty"><span aria-hidden="true"><?= customer_icon('bell') ?></span><strong>You’re all caught up</strong><p>Updates about your orders will appear here.</p></div><?php endif; ?>
</div>
<a class="notification-panel__footer" href="<?= $notificationEscape(($currentUser['role']??'')==='staff'?app_url('views/staff/workspace.php?view=tasks'):($notificationIsAdmin ? admin_request_url(['view'=> $notificationLimit > 10 ? 'orders' : 'notifications']) : app_url('views/customer/orders.php'))) ?>"><?= $notificationIsAdmin ? ($notificationLimit > 10 ? 'View orders' : 'View all notifications') : 'View my orders' ?> <?= customer_icon('arrow') ?></a>
