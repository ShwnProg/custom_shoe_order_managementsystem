<?php
/**
 * View context supplied by the including page/controller.
 * @var array $orders
 */
?>
<section class="my-orders-listing" aria-labelledby="my-orders-list-heading">
    <header class="my-orders-toolbar">
        <h2 id="my-orders-list-heading">Design requests <span><?= count($orders) ?></span></h2>
        <a class="request-primary my-orders-new" href="<?= request_escape(request_form_url()) ?>"><?= customer_icon('plus') ?>Customize Your Pair</a>
    </header>
    <?php

 if ($isRequestAdmin): ?>
        <p class="my-orders-admin"><a class="request-link" href="<?= request_escape(request_order_url(0, true)) ?>">Open admin request queue</a></p>
    <?php endif; ?>
    <?php if ($orders): ?>
        <ul class="my-orders-list">
            <?php foreach ($orders as $row): ?>
                <?php
                $shoe = json_decode($row['shoe_snapshot'] ?? 'null', true);
                $number = request_number((int) $row['id']);
                $submittedOn = new DateTimeImmutable($row['created_at']);
                ?>
                <li>
                    <a class="my-orders-row" href="<?= request_escape(request_order_url((int) $row['id'])) ?>">
                        <span class="my-orders-thumbnail">
                            <?php if (!empty($shoe['image'])): ?>
                                <img src="<?= request_escape(app_url($shoe['image'])) ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <?= customer_icon('bag') ?>
                            <?php endif; ?>
                        </span>
                        <span class="my-orders-identity">
                            <strong><?= request_escape($shoe['name'] ?? 'Customer-owned shoes') ?></strong>
                            <span><?= request_escape($number) ?><?php if (isset($shoe['eu_size'])): ?> <span aria-hidden="true">·</span> Size <?= (int) $shoe['eu_size'] ?><?php endif; ?></span>
                        </span>
                        <span class="my-orders-date"><span>Submitted</span><time datetime="<?= request_escape($submittedOn->format('Y-m-d')) ?>"><?= request_escape($submittedOn->format('M j, Y')) ?></time></span>
                        <span class="request-status" data-status="<?= request_escape($row['status']) ?>"><?= request_escape(CustomDesignRequests::STATUSES[$row['status']]) ?></span>
                        <?= customer_icon('chevron', 'my-orders-chevron') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="my-orders-empty">
            <span class="my-orders-thumbnail"><?= customer_icon('bag') ?></span>
            <h3>No design requests yet</h3>
            <p>Your quotes and order updates will appear here after you submit a design request.</p>
        </div>
    <?php endif; ?>
</section>
