<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
$currentUser = require_authenticated_user($conn);
$activePage = 'templates';
$title = 'Choose Your VELTRA';
$additionalStyles = ['src/css/shop.css?v=8','src/css/studio.css'];
ob_start();
?><main id="main-content" class="studio-page" data-studio-page="templates"><div id="studio-root" class="container"><p role="status">Loading...</p></div></main>
<script type="module" src="<?= htmlspecialchars(app_url('src/js/studio/ui.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
