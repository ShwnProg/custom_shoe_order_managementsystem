<?php
/** @var array $template */
$templateCustomizeHref = $customizeHref ?? '#customizer-preview';
$useInlineCollectionActions = $inlineCollectionActions ?? false;
?>
<article class="template-card" data-template-card data-category="<?= htmlspecialchars($template['category'], ENT_QUOTES, 'UTF-8') ?>" data-search="<?= htmlspecialchars(strtolower($template['name'] . ' ' . $template['description'] . ' ' . $template['category']), ENT_QUOTES, 'UTF-8') ?>">
    <div class="template-card__visual template-card__visual--<?= htmlspecialchars($template['tone'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($template['new']): ?><span class="template-card__flag">New</span><?php endif; ?>
        <button class="icon-button template-card__save" type="button" aria-label="Save <?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?>" data-save-design><?= customer_icon('heart') ?></button>
        <img src="<?= htmlspecialchars(app_url($template['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?> shoe" loading="lazy">
    </div>
    <div class="template-card__body">
        <div>
            <p class="template-card__category"><?= htmlspecialchars($template['category'], ENT_QUOTES, 'UTF-8') ?></p>
            <h3><?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <p class="template-card__description"><?= htmlspecialchars($template['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="template-card__footer">
            <p><span>Starting at</span><strong>&#8369;<?= number_format($template['price']) ?></strong></p>
            <div class="template-card__actions">
                <button class="button button--outline button--compact" type="button"
                    data-add-to-cart
                    data-product-id="<?= (int) $template['id'] ?>"
                    data-product-name="<?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?>"
                    data-product-category="<?= htmlspecialchars($template['category'], ENT_QUOTES, 'UTF-8') ?>"
                    data-product-image="<?= htmlspecialchars(app_url($template['image']), ENT_QUOTES, 'UTF-8') ?>"
                    data-product-price="<?= (int) $template['price'] ?>">Order as shown</button>
                <?php if ($useInlineCollectionActions): ?>
                    <button class="button button--dark button--compact" type="button" data-demo-action data-demo-message="<?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?> is selected. The dedicated customizer can be connected here next.">Customize <?= customer_icon('arrow') ?></button>
                <?php else: ?>
                    <a class="button button--dark button--compact" href="<?= htmlspecialchars($templateCustomizeHref, ENT_QUOTES, 'UTF-8') ?>" data-customize-template="<?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?>">Customize <?= customer_icon('arrow') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>
