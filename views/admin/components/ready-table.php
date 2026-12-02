<?php if (!$rows): ?>
    <div class="admin-empty"><h2><?= isset($context['q'])||isset($context['status'])?'No matching ready-to-wear orders':'No ready-to-wear orders yet' ?></h2><p><?= isset($context['q'])||isset($context['status'])?'Try another search or clear the filters.':'Submitted purchases will appear here when customers place an order.' ?></p></div>
<?php else: ?>
<section class="admin-queue" aria-label="Ready-to-wear order results">
    <div class="admin-queue-head admin-queue-grid" aria-hidden="true"><span>Order &amp; date</span><span>Customer</span><span>Items</span><span>Status</span><span class="admin-number">Total</span><span></span></div>
    <ul class="admin-queue-list">
    <?php foreach($rows as $row): $pair=json_decode($row['product_snapshot'],true); $number=ready_order_number((int)$row['id']);
        $destination=admin_request_url($section==='ready'?$context:['view'=>'ready'],(int)$row['id']);
        $fulfillment=$row['fulfillment_status']??'';
    ?>
        <li class="admin-queue-row admin-queue-grid" data-ready-order="<?= (int)$row['id'] ?>" data-row-href="<?= request_escape($destination) ?>">
            <div class="admin-queue-id"><a href="<?= request_escape($destination) ?>"><?= request_escape($number) ?></a><small><?= request_escape((new DateTimeImmutable($row['created_at']))->format('M j, Y')) ?></small></div>
            <div class="admin-queue-customer"><?= request_escape(trim($row['firstname'].' '.$row['lastname']) ?: $row['email']) ?></div>
            <div class="admin-queue-shoe"><div class="admin-queue-shoe-copy"><strong><?= request_escape($pair['name'] ?? 'Submitted product') ?></strong><small><?= (int)$row['item_count']>1?'+'.((int)$row['item_count']-1).' more style(s) · ':'' ?>Qty <?= (int)$row['quantity'] ?></small></div></div>
            <div class="admin-queue-status"><span class="request-status" data-status="<?= request_escape($row['status']) ?>"><?= request_escape(ReadyPairOrders::STATUSES[$row['status']]) ?></span><?php if($fulfillment!==''): ?><small>Stage: <?= request_escape(ucfirst(str_replace('_',' ',$fulfillment))) ?></small><?php endif; ?></div>
            <div class="admin-queue-date admin-number admin-queue-total"><?= request_money((int)$row['total_centavos']) ?></div>
            <a class="admin-row-link" href="<?= request_escape($destination) ?>" aria-label="View order <?= request_escape($number) ?>">Manage <?= customer_icon('chevron') ?></a>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
