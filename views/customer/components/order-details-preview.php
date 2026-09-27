<?php
/** @var array $order */
$detailsId = 'order-details-' . strtolower($order['id']);
?>
<div class="order-details-preview" id="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" data-order-details hidden>
    <div class="order-details-preview__intro">
        <div><p class="overline">ORDER DETAILS</p><h4>Everything connected to your pair.</h4></div>
        <p>This preview is structured for future live studio, payment, and carrier updates.</p>
    </div>
    <div class="order-details-preview__grid">
        <section><span>01</span><h5>Design preview</h5><p>Interactive 3D view will appear here when the customizer service is connected.</p></section>
        <section><span>02</span><h5>Customization</h5><ul><?php foreach ($order['customization'] as $choice): ?><li><span><?= htmlspecialchars($choice['label'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= htmlspecialchars($choice['value'], ENT_QUOTES, 'UTF-8') ?></strong></li><?php endforeach; ?></ul></section>
        <section><span>03</span><h5>Payment</h5><p><strong><?= htmlspecialchars($order['payment']['status'], ENT_QUOTES, 'UTF-8') ?></strong><br><?= htmlspecialchars($order['payment']['method'], ENT_QUOTES, 'UTF-8') ?><br>&#8369;<?= number_format($order['price']) ?> total</p></section>
        <section><span>04</span><h5>Delivery</h5><p><strong><?= htmlspecialchars($order['delivery']['status'], ENT_QUOTES, 'UTF-8') ?></strong><br><?= htmlspecialchars($order['estimate'], ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($order['delivery']['address'], ENT_QUOTES, 'UTF-8') ?></p></section>
    </div>
</div>
