<?php
/** @var array $order */
$detailsId = 'order-details-' . strtolower($order['id']);
?>
<article class="order-card" data-order-status="<?= $order['status'] === 'Completed' ? 'Completed' : 'Active' ?>">
    <div class="order-card__main">
        <div class="order-card__image">
            <span><?= htmlspecialchars($order['collection'], ENT_QUOTES, 'UTF-8') ?></span>
            <img src="<?= htmlspecialchars(app_url($order['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($order['template'], ENT_QUOTES, 'UTF-8') ?> customized shoe" loading="lazy">
            <button type="button" data-demo-action>View design</button>
        </div>
        <div class="order-card__content">
            <div class="order-card__eyebrow">
                <p><span>Order number</span><strong><?= htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                <?php render_status_badge($order['status']); ?>
            </div>
            <div class="order-card__title">
                <p class="overline">YOUR CUSTOM CREATION</p>
                <h3><?= htmlspecialchars($order['template'], ENT_QUOTES, 'UTF-8') ?></h3>
            </div>
            <div class="order-card__choices">
                <p class="overline">CUSTOMIZATION</p>
                <ul>
                    <?php foreach ($order['customization'] as $choice): ?>
                        <li><span><?= htmlspecialchars($choice['label'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($choice['value'], ENT_QUOTES, 'UTF-8') ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <dl class="order-card__facts">
                <div><dt>Payment</dt><dd><span class="payment-indicator" aria-hidden="true"></span><?= htmlspecialchars($order['payment']['status'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                <div><dt>Placed</dt><dd><?= htmlspecialchars($order['placed'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                <div><dt><?= $order['status'] === 'Completed' ? 'Delivery' : 'Estimated delivery' ?></dt><dd><?= htmlspecialchars($order['estimate'], ENT_QUOTES, 'UTF-8') ?></dd></div>
            </dl>
        </div>
    </div>

    <?php require __DIR__ . '/order-status-timeline.php'; ?>

    <div class="order-card__actions">
        <p><span>Total</span><strong>&#8369;<?= number_format($order['price']) ?></strong></p>
        <div>
            <button class="button button--text button--compact" type="button" data-demo-action>View design</button>
            <button class="button button--outline button--compact" type="button" aria-expanded="false" aria-controls="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" data-order-details-toggle>View details <?= customer_icon('chevron') ?></button>
        </div>
    </div>

    <?php require __DIR__ . '/order-details-preview.php'; ?>
</article>
