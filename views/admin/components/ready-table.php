<?php if (!$rows): ?>
    <p class="ui-empty"><?= isset($context['q'])||isset($context['status'])?'No matching ready-to-wear orders.':'No ready-to-wear orders yet.' ?></p>
<?php else: ?>
<section class="admin-queue" aria-label="Ready-to-wear order results">
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table">
            <thead>
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Items</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="ui-num">Total</th>
                    <th scope="col" class="ui-num"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($rows as $row): $pair=json_decode($row['product_snapshot'],true); $number=ready_order_number((int)$row['id']);
                $destination=admin_request_url($section==='ready'?$context:['view'=>'ready'],(int)$row['id']);
                $fulfillment=$row['fulfillment_status']??'';
            ?>
                <tr data-ready-order="<?= (int)$row['id'] ?>" data-row-href="<?= request_escape($destination) ?>">
                    <td><a class="ui-ref-link" href="<?= request_escape($destination) ?>"><?= request_escape($number) ?></a><small><?= request_escape((new DateTimeImmutable($row['created_at']))->format('M j, Y')) ?></small></td>
                    <td><?= request_escape(trim($row['firstname'].' '.$row['lastname']) ?: $row['email']) ?></td>
                    <td><strong><?= request_escape($pair['name'] ?? 'Submitted product') ?></strong><small><?= (int)$row['item_count']>1?'+'.((int)$row['item_count']-1).' more style(s) · ':'' ?>Qty <?= (int)$row['quantity'] ?></small></td>
                    <td><span class="request-status" data-status="<?= request_escape($row['status']) ?>"><?= request_escape(ReadyPairOrders::STATUSES[$row['status']]) ?></span><?php if($fulfillment!==''): ?><small>Stage: <?= request_escape(ucfirst(str_replace('_',' ',$fulfillment))) ?></small><?php endif; ?></td>
                    <td class="ui-num"><?= request_money((int)$row['total_centavos']) ?></td>
                    <td class="ui-num"><a class="ui-btn--secondary" href="<?= request_escape($destination) ?>" aria-label="View order <?= request_escape($number) ?>">Manage</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
