<?php /** @var array $order */ ?>
<dl class="order-detail-list">
    <?php foreach ($order['customization'] as $choice): ?>
        <div><dt><?= htmlspecialchars($choice['label'], ENT_QUOTES, 'UTF-8') ?></dt><dd><?= htmlspecialchars($choice['value'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <?php endforeach; ?>
    <div><dt>Payment</dt><dd><?= htmlspecialchars($order['payment']['status'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt>Placed</dt><dd><?= htmlspecialchars($order['placed'], ENT_QUOTES, 'UTF-8') ?></dd></div>
    <div><dt>Est. delivery</dt><dd><?= htmlspecialchars($order['estimate'], ENT_QUOTES, 'UTF-8') ?></dd></div>
</dl>
