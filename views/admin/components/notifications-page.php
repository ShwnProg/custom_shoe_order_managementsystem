<?php $notes=$ops->query('SELECT * FROM admin_notifications WHERE user_id=? ORDER BY id DESC LIMIT 100',[$actor])->fetchAll(PDO::FETCH_ASSOC); ?>
<section class="request-panel">
    <header class="admin-section-heading"><h2>Recent updates</h2><p>Latest 100 notifications. Open an order to review its details.</p></header>
    <?php foreach ($notes as $note):
        $dest=admin_request_url($note['order_kind']==='ready'?['view'=>'ready']:[],(int)$note['order_id']); ?>
        <article class="admin-notification">
            <div><?php if (!$note['read_at']): ?><span class="request-status">Unread</span><?php endif; ?>
                <p><a class="request-link" href="<?= request_escape($dest) ?>"><?= request_escape($note['message']) ?></a></p>
                <time datetime="<?= request_escape($note['created_at']) ?>"><?= request_escape(date('M j, Y, g:i a',strtotime($note['created_at']))) ?></time>
            </div>
            <?php if (!$note['read_at']): ?><form method="post" action="<?= request_escape($actionUrl) ?>"><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="notification_id" value="<?= (int)$note['id'] ?>"><button class="request-secondary" name="action" value="mark_read">Mark as read</button></form><?php endif; ?>
        </article>
    <?php endforeach; ?>
    <?php if (!$notes): ?><div class="admin-empty"><h2>No notifications yet</h2><p>Order updates will appear here when there is activity.</p></div><?php endif; ?>
</section>
