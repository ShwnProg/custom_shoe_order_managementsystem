<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
$currentUser = require_authenticated_user($conn);
$activePage = 'templates';
$title = 'Product';
$additionalStyles = ['src/css/shop.css?v=8', 'src/css/product.css?v=variant-selection-2'];
ob_start();
$catalog = new Catalog($conn);
$productShopUrl = app_url('views/customer/collection.php');
require __DIR__ . '/components/product-content.php';
?>
<?php require __DIR__ . '/components/catalog-data.php'; ?>
<script src="<?= htmlspecialchars(app_url('src/js/product-data.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= htmlspecialchars(app_url('src/js/product.js?v=variant-selection-2'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
