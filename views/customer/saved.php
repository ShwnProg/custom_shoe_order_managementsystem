<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_authenticated_user($conn);
$designs = require __DIR__ . '/data/designs.php';
$activePage = 'saved';
$title = 'Saved Designs';
$additionalStyles = ['src/css/shop.css?v=8', 'src/css/studio.css'];
ob_start();
?>
<main id="main-content" class="inner-page saved-page">
    <?php render_customer_page_header(
        'SOLEFORM / SAVED DESIGNS',
        'Saved Designs',
        'Return to your saved shoes and continue the designs you started.'
    ); ?>
    <section class="studio-page" data-studio-page="saved"><div class="container" id="studio-root"><p role="status">Loading saved designs...</p></div></section>
    <section class="saved-items-section" data-saved-items data-saved-storage-key="soleform-removed-saved-items-<?= htmlspecialchars(substr(hash('sha256', (string) $currentUser['user_id']), 0, 12), ENT_QUOTES, 'UTF-8') ?>"><div class="customer-container">
        <header class="saved-items-toolbar">
            <div><p>Saved items</p><span data-saved-items-count><?= count($designs) ?> items</span></div>
            <a class="button button--dark button--compact" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Choose a shoe <?= customer_icon('plus') ?></a>
        </header>
        <div class="saved-items-grid" data-saved-items-grid>
            <?php foreach ($designs as $savedItem) { require __DIR__ . '/components/saved-item-card.php'; } ?>
        </div>
        <div class="saved-items-empty" data-saved-items-empty hidden>
            <h2>No saved items yet.</h2>
            <p>Save a shoe you like or start customizing a pair and it will appear here.</p>
            <a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Browse shoes <?= customer_icon('arrow') ?></a>
        </div>
    </div></section>
</main>
<script type="module" src="<?= htmlspecialchars(app_url('src/js/studio/ui.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
