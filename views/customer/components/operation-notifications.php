<?php
$notificationRows=[];$notificationUnread=0;
if(($conn??null) instanceof PDO&&AdminOperations::enabled($conn)){
    $notificationOps=new AdminOperations($conn);
    $notificationRows=$notificationOps->query('SELECT id,order_kind,order_id,message,read_at,created_at FROM admin_notifications WHERE user_id=? ORDER BY id DESC LIMIT 10',[(int)$currentUser['user_id']])->fetchAll(PDO::FETCH_ASSOC);
    $notificationUnread=(int)$notificationOps->query('SELECT COUNT(*) FROM admin_notifications WHERE user_id=? AND read_at IS NULL',[(int)$currentUser['user_id']])->fetchColumn();
}
$notificationEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="notification-panel__heading"><strong>Notifications</strong><span><?= $notificationUnread ?> unread</span></div>
<?php foreach($notificationRows as $notification): $notificationLink=app_url('views/customer/orders.php?'.($notification['order_kind']==='ready'?'ready=':'request=').(int)$notification['order_id']); ?>
<article class="ops-notification"><a href="<?= $notificationEscape($notificationLink) ?>"><?= !$notification['read_at']?'<strong>Unread &middot; </strong>':'' ?><?= $notificationEscape(ucfirst($notification['message'])) ?></a><small><?= $notificationEscape($notification['created_at']) ?></small>
<?php if(!$notification['read_at']): ?><form action="<?= $notificationEscape(app_url('controllers/admin_operations.php')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= $notificationEscape(csrf_token()) ?>"><input type="hidden" name="notification_id" value="<?= (int)$notification['id'] ?>"><button name="action" value="mark_read">Mark as read</button></form><?php endif; ?></article>
<?php endforeach;if(!$notificationRows): ?><div class="ops-notification">No order updates yet.</div><?php endif; ?>
