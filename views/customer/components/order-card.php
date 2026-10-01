<?php
/** @var array $order */
$detailsId = 'order-details-' . strtolower($order['id']);
$customizationSummary = implode(' · ', array_column($order['customization'], 'value'));
$placedShort = date('M j, Y', strtotime($order['placed']));
?>
<article class="order-card order-row" data-order-status="<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>" data-order-keywords="<?= htmlspecialchars(strtolower($order['id'] . ' ' . $order['template']), ENT_QUOTES, 'UTF-8') ?>">
    <div class="order-row__summary">
        <button class="order-row__toggle" type="button" aria-expanded="false" aria-controls="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" aria-label="View details for <?= htmlspecialchars($order['template'], ENT_QUOTES, 'UTF-8') ?>, order <?= htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8') ?>" data-order-details-toggle></button>
        <img class="order-row__image" src="<?= htmlspecialchars(app_url($order['image']), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
        <span class="order-row__identity">
            <strong><?= htmlspecialchars($order['template'], ENT_QUOTES, 'UTF-8') ?></strong>
            <span><?= htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8') ?> · Placed <?= htmlspecialchars($placedShort, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="order-row__customization"><?= htmlspecialchars($customizationSummary, ENT_QUOTES, 'UTF-8') ?></span>
        </span>
        <span class="order-row__status"><?php render_status_badge($order['status']); ?></span>
        <span class="order-row__delivery"><small><?= $order['status'] === 'Delivered' ? 'Delivered' : 'Est. delivery' ?></small><strong><?= htmlspecialchars($order['estimate'], ENT_QUOTES, 'UTF-8') ?></strong></span>
        <?php require __DIR__ . '/order-progress-bar.php'; ?>
        <button class="order-row__design" type="button" data-demo-action data-demo-message="Design preview will open when the customizer service is connected.">View design&nbsp;&rarr;</button>
    </div>
    <div class="order-row__details" id="<?= htmlspecialchars($detailsId, ENT_QUOTES, 'UTF-8') ?>" data-order-details aria-hidden="true">
        <div class="order-row__details-inner">
            <div class="order-row__expanded-grid">
                <section class="order-row__crafting" aria-labelledby="crafting-<?= htmlspecialchars(strtolower($order['id']), ENT_QUOTES, 'UTF-8') ?>">
                    <p class="order-section-label" id="crafting-<?= htmlspecialchars(strtolower($order['id']), ENT_QUOTES, 'UTF-8') ?>">Crafting progress</p>
                    <?php require __DIR__ . '/order-status-timeline.php'; ?>
                </section>
                <section class="order-row__specs" aria-labelledby="details-<?= htmlspecialchars(strtolower($order['id']), ENT_QUOTES, 'UTF-8') ?>">
                    <p class="order-section-label" id="details-<?= htmlspecialchars(strtolower($order['id']), ENT_QUOTES, 'UTF-8') ?>">Order details</p>
                    <?php require __DIR__ . '/order-detail-list.php'; ?>
                </section>
            </div>
        </div>
    </div>
</article>
