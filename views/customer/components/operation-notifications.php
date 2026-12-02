<?php
$notificationRows=[];$notificationUnread=0;
$notificationIsAdmin = ($notificationAudience ?? 'customer') === 'admin';
$notificationLimit = min(100, max(1, (int)($notificationLimit ?? 10)));
$notificationHeadingId = $notificationHeadingId ?? 'notification-panel-title';
if(($conn??null) instanceof PDO&&AdminOperations::enabled($conn)){
    $notificationOps=new AdminOperations($conn);
    $notificationRows=$notificationOps->query('SELECT id,order_kind,order_id,message,read_at,created_at FROM admin_notifications WHERE user_id=? ORDER BY id DESC LIMIT '.$notificationLimit,[(int)$currentUser['user_id']])->fetchAll(PDO::FETCH_ASSOC);
    $notificationUnread=(int)$notificationOps->query('SELECT COUNT(*) FROM admin_notifications WHERE user_id=? AND read_at IS NULL',[(int)$currentUser['user_id']])->fetchColumn();
}
if(($currentUser['role']??'')==='staff')$notificationIsAdmin=false;
$notificationEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="notification-panel__heading"><div><strong id="<?= $notificationEscape($notificationHeadingId) ?>" <?= !empty($notificationEmbeddedPage)?'class="sr-only"':'' ?>>Notifications</strong><p>Your latest order updates</p></div><span class="notification-unread-count"><?= $notificationUnread ?> unread</span></div>
<div class="notification-panel__list">
<?php foreach($notificationRows as $notification):
    $notificationLink=app_url('views/customer/orders.php?'.($notification['order_kind']==='ready'?'ready=':'request=').(int)$notification['order_id']);
    if ($notificationIsAdmin) $notificationLink=admin_request_url($notification['order_kind']==='ready'?['view'=>'ready']:[],(int)$notification['order_id']);
    if(($currentUser['role']??'')==='staff')$notificationLink=app_url('views/staff/workspace.php?kind='.$notification['order_kind'].'&order='.(int)$notification['order_id']);
    $notificationMessage = str_ireplace(['ready-made', 'ready-pair'], 'ready-to-wear', $notification['message']);
    $notificationParts = explode(' / ', $notificationMessage, 2);
    $notificationDate = new DateTimeImmutable($notification['created_at']);
    $isUnread = !$notification['read_at'];
?>
<article class="ops-notification<?= $isUnread ? ' is-unread' : '' ?>">
    <span class="notification-item-icon" aria-hidden="true"><?= customer_icon('bag') ?></span>
    <div class="notification-item-body">
        <a href="<?= $notificationEscape($notificationLink) ?>"><strong><?= $notificationEscape(ucfirst($notificationParts[0])) ?></strong><span class="notification-order-label"><?= $notificationEscape($notificationParts[1] ?? ('Order #' . $notification['order_id'])) ?></span></a>
        <div class="notification-item-meta"><time datetime="<?= $notificationEscape($notificationDate->format('Y-m-d\TH:i:s')) ?>" title="<?= $notificationEscape($notificationDate->format('F j, Y · g:i A')) ?>"><?= $notificationEscape($notificationDate->format('M j · g:i A')) ?></time><?php if($isUnread): ?><span class="notification-item-unread">Unread</span><?php endif; ?></div>
        <?php if($isUnread): ?><form action="<?= $notificationEscape(app_url('controllers/admin_operations.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= $notificationEscape(csrf_token()) ?>"><input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>"><button name="action" value="mark_read" aria-label="<?= $notificationEscape('Mark as read: ' . $notificationParts[0]) ?>">Mark as read <span aria-hidden="true">✓</span></button></form><?php endif; ?>
    </div>
</article>
<?php endforeach;if(!$notificationRows): ?><div class="notification-empty"><span aria-hidden="true"><?= customer_icon('bell') ?></span><strong>You’re all caught up</strong><p>Updates about your orders will appear here.</p></div><?php endif; ?>
</div>
<a class="notification-panel__footer" href="<?= $notificationEscape(($currentUser['role']??'')==='staff'?app_url('views/staff/workspace.php?view=tasks'):($notificationIsAdmin ? admin_request_url(['view'=> $notificationLimit > 10 ? 'orders' : 'notifications']) : app_url('views/customer/orders.php'))) ?>"><?= $notificationIsAdmin ? ($notificationLimit > 10 ? 'View orders' : 'View all notifications') : 'View my orders' ?> <?= customer_icon('arrow') ?></a>
