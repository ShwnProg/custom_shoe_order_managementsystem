<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/page-header.php';
$currentUser = require_authenticated_user($conn);
$activePage = 'templates';
$title = 'Choose Your VELTRA';
$additionalStyles = ['src/css/shop.css?v=8','src/css/studio.css?v=template-header-1'];
ob_start();
?>
<main id="main-content" class="shop-page template-page" data-studio-page="templates">
    <?php render_customer_page_header(
        'VELTRA / CHOOSE A TEMPLATE',
        'Choose Your VELTRA',
        'Choose a silhouette. Make it yours.'
    ); ?>
    <section class="studio-page" aria-label="Available shoe templates">
        <div id="studio-root" class="customer-container"><p role="status">Loading...</p></div>
    </section>
</main>
<script type="module" src="<?= htmlspecialchars(app_url('src/js/studio/ui.js?v=template-header-1'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
