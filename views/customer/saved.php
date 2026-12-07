<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_customer_user($conn);

$activePage = 'saved';
$title = 'Saved Designs';
$additionalStyles = ['src/css/shop.css?v=9', 'src/css/studio.css?v=stock-1'];
ob_start();
?>
<main id="main-content" class="inner-page saved-page">
    <?php render_customer_page_header(
        'VELTRA / SAVED DESIGNS',
        'Saved Designs',
        'Return to your saved shoes and continue the designs you started.'
    ); ?>
    <section class="studio-page" data-studio-page="saved"><div class="container" id="studio-root"><p role="status">Loading saved designs...</p></div></section>
</main>
<script type="module" src="<?= htmlspecialchars(app_url('src/js/studio/ui.js?v=stock-1'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
