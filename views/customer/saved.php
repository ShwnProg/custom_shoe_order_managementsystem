<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_authenticated_user($conn);
$designs = require __DIR__ . '/data/designs.php';
$activePage = 'saved';
$title = 'Saved Designs';
ob_start();
?>
<main id="main-content" class="inner-page saved-page">
    <?php render_customer_page_header(
        'SOLEFORM / SAVED DESIGNS',
        'Saved Designs',
        'Return to the designs you saved and continue refining your ideas.'
    ); ?>
    <section class="content-section content-section--first"><div class="customer-container">
        <div class="saved-heading"><p><?= count($designs) ?> saved designs</p><a class="button button--dark button--compact" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Choose a shoe <?= customer_icon('plus') ?></a></div>
        <div class="saved-grid">
            <?php foreach ($designs as $design): ?>
                <article class="saved-card"><div class="saved-card__visual"><span><?= (int) $design['completion'] ?>% complete</span><button class="icon-button" type="button" aria-label="Remove <?= htmlspecialchars($design['name'], ENT_QUOTES, 'UTF-8') ?> from saved designs" data-remove-design><?= customer_icon('heart') ?></button><img src="<?= htmlspecialchars(app_url($design['image']), ENT_QUOTES, 'UTF-8') ?>" alt=""></div><div class="saved-card__body"><p class="overline"><?= htmlspecialchars($design['template'], ENT_QUOTES, 'UTF-8') ?></p><h2><?= htmlspecialchars($design['name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($design['updated'], ENT_QUOTES, 'UTF-8') ?></p><div class="progress-bar"><span style="width: <?= (int) $design['completion'] ?>%"></span></div><button class="button button--outline" type="button" data-demo-action>Continue design <?= customer_icon('arrow') ?></button></div></article>
            <?php endforeach; ?>
            <a class="new-design-card" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>"><span><?= customer_icon('plus') ?></span><strong>Choose another shoe</strong><small>Browse the Soleform collection</small></a>
        </div>
    </div></section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
