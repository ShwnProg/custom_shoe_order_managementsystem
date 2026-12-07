<?php
if (isset($_GET['draft'])) { require __DIR__ . '/customize-legacy.php'; exit; }
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
$currentUser = require_customer_user($conn);
$activePage = 'templates';
$title = 'Customize';
$additionalStyles = ['src/css/shop.css?v=9','src/css/studio.css?v=stock-1','src/css/workspace.css?v=roboto-1'];
ob_start();
?><main id="main-content" class="studio-page" data-studio-page="customize"><div id="studio-root" class="container"><p role="status">Loading...</p></div></main>
<script type="module" src="<?= htmlspecialchars(app_url('src/js/studio/ui.js?v=profile-address-1'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
