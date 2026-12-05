<?php
/**
 * View context supplied by the including page/controller.
 * @var array $readyOrders
 */
?>
<section class="my-orders-listing ready-orders-listing" aria-labelledby="ready-orders-heading">
    <header class="my-orders-toolbar"><h2 id="ready-orders-heading">Ready-to-wear shoes <span><?= count($readyOrders) ?></span></h2></header>
    <ul class="my-orders-list">
        <?php

 foreach ($readyOrders as $row):
            $pair = json_decode($row['product_snapshot'], true, flags: JSON_THROW_ON_ERROR);
            $date = new DateTimeImmutable($row['created_at']);
        ?>
            <li>
                <a class="my-orders-row" href="<?= request_escape(ready_order_url((int) $row['id'])) ?>">
                    <span class="my-orders-thumbnail"><?= customer_icon('bag') ?></span>
                    <span class="my-orders-identity"><strong><?= request_escape($pair['name']) ?><?= $row['item_count'] > 1 ? ' + ' . ($row['item_count'] - 1) . ' more' : '' ?></strong><span><?= request_escape(ready_order_number((int) $row['id'])) ?> &middot; <?= request_money((int) $row['total_centavos']) ?></span></span>
                    <span class="my-orders-date"><span>Placed</span><time datetime="<?= request_escape($date->format('Y-m-d')) ?>"><?= request_escape($date->format('M j, Y')) ?></time></span>
                    <span class="request-status" data-status="<?= ReadyPairOrders::canCancel($row['status']) ? 'quoted' : ($row['status'] === 'paid' ? 'completed' : 'declined') ?>"><?= request_escape(ReadyPairOrders::STATUSES[$row['status']]) ?></span>
                    <?= customer_icon('chevron', 'my-orders-chevron') ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

