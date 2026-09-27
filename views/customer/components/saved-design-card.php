<?php
/** @var array $design */
?>
<article class="template-saved-card">
    <div class="template-saved-card__image">
        <span><?= (int) $design['completion'] ?>% complete</span>
        <img src="<?= htmlspecialchars(app_url($design['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($design['name'], ENT_QUOTES, 'UTF-8') ?> saved shoe design">
    </div>
    <div class="template-saved-card__content">
        <p class="overline"><?= htmlspecialchars($design['template'], ENT_QUOTES, 'UTF-8') ?></p>
        <h3><?= htmlspecialchars($design['name'], ENT_QUOTES, 'UTF-8') ?></h3>
        <p><?= htmlspecialchars($design['updated'], ENT_QUOTES, 'UTF-8') ?></p>
        <div class="progress-bar" aria-label="Design <?= (int) $design['completion'] ?> percent complete"><span style="width: <?= (int) $design['completion'] ?>%"></span></div>
        <div class="template-saved-card__footer"><span><?= (int) $design['completion'] ?>% complete</span><button class="button button--dark button--compact" type="button" data-demo-action>Continue editing <?= customer_icon('arrow') ?></button></div>
    </div>
</article>
