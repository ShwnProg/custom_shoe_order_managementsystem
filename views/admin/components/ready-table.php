<?php if (!$rows): ?>
    <div class="admin-empty"><h2>No matching ready-made orders</h2><p>Submitted purchases matching this search and status will appear here.</p></div>
<?php else: ?>
<section class="admin-queue" aria-label="Ready-made order results">
    <div class="admin-queue-head admin-queue-grid" aria-hidden="true"><span>Order / date</span><span>Customer</span><span>Products / quantity</span><span>Payment status</span><span class="admin-number">Order total</span><span></span></div>
    <ul class="admin-queue-list">
    <?php foreach($rows as $row): $pair=json_decode($row['product_snapshot'],true); $number=ready_order_number((int)$row['id']);
        $destination=admin_request_url($section==='ready'?$context:['view'=>'ready'],(int)$row['id']); ?>
        <li class="admin-queue-row admin-queue-grid" data-ready-order="<?= (int)$row['id'] ?>">
            <div class="admin-queue-id"><a href="<?= request_escape($destination) ?>"><?= request_escape($number) ?></a><small><?= request_escape((new DateTimeImmutable($row['created_at']))->format('M j, Y')) ?></small></div>
            <div class="admin-queue-customer"><?= request_escape(trim($row['firstname'].' '.$row['lastname']) ?: $row['email']) ?></div>
            <div class="admin-queue-shoe"><?= request_escape($pair['name'] ?? 'Submitted product') ?><?php if((int)$row['item_count']>1): ?><small>+ <?= (int)$row['item_count']-1 ?> other style(s)</small><?php endif; ?><small>Qty <?= (int)$row['quantity'] ?></small></div>
            <div class="admin-queue-status"><span class="request-status"><?= request_escape(ReadyPairOrders::STATUSES[$row['status']]) ?></span><?php if(!empty($row['fulfillment_status'])): ?><small>Fulfillment: <?= request_escape($row['fulfillment_status']) ?></small><?php endif; ?></div>
            <div class="admin-queue-date admin-number"><?= request_money((int)$row['total_centavos']) ?></div>
            <a class="admin-row-link" href="<?= request_escape($destination) ?>" aria-label="View order <?= request_escape($number) ?>">View Order <?= customer_icon('chevron') ?></a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
