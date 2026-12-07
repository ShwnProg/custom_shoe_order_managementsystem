<?php
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../customer/components/icon.php';

if (!isset($content, $currentUser, $activePage)) {
    header('Location: ' . app_url('views/auth/login.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Design, order, and track custom footwear with VELTRA.">
    <title><?= htmlspecialchars($title ?? 'VELTRA', ENT_QUOTES, 'UTF-8') ?> | VELTRA</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_url('assets/brand/veltra-symbol.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_url('assets/brand/veltra-symbol.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/customer.css?v=roboto-1'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/operations.css'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/flow.css?v=1'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/notifications.css?v=2'), ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach (($additionalExternalStyles ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <?php foreach (($additionalStyles ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars(app_url($stylesheet), ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/journey.css?v=1'),ENT_QUOTES,'UTF-8') ?>">
    <?php foreach(($additionalFinalStyles??[]) as $stylesheet): ?><link rel="stylesheet" href="<?= htmlspecialchars(app_url($stylesheet),ENT_QUOTES,'UTF-8') ?>"><?php endforeach; ?>
    <script src="<?= htmlspecialchars(app_url('src/js/journey.js?v=2'),ENT_QUOTES,'UTF-8') ?>" defer></script>
    <?php require __DIR__ . '/components/icons.php'; ?>
    <?php require __DIR__ . '/components/image-preview.php'; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/delivery-workflow.css?v=7'),ENT_QUOTES,'UTF-8') ?>">
<?php if(($activePage??'')==='profile'): ?><script src="<?= htmlspecialchars(app_url('src/js/profile.js?v=1'),ENT_QUOTES,'UTF-8') ?>" defer></script><?php endif; ?>
<?php if(($activePage??'')==='orders'): ?><link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/vendor/sweetalert2/sweetalert2.min.css'),ENT_QUOTES,'UTF-8') ?>"><link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/admin-messages.css?v=4'),ENT_QUOTES,'UTF-8') ?>"><link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/order-tracker.css?v=roboto-1'),ENT_QUOTES,'UTF-8') ?>"><script src="<?= htmlspecialchars(app_url('src/vendor/sweetalert2/sweetalert2.min.js'),ENT_QUOTES,'UTF-8') ?>" defer></script><script src="<?= htmlspecialchars(app_url('src/js/admin-messages.js?v=4'),ENT_QUOTES,'UTF-8') ?>" defer></script><?php endif; ?>
</head>
<body data-contact-name="<?= htmlspecialchars(trim($currentUser['firstname'] . ' ' . $currentUser['lastname']), ENT_QUOTES, 'UTF-8') ?>" data-contact-phone="<?= htmlspecialchars($currentUser['contact'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="customer-page" data-base-url="<?= htmlspecialchars(app_base_url(), ENT_QUOTES, 'UTF-8') ?>" data-studio-customer-id="<?= htmlspecialchars('customer-' . $currentUser['user_id'], ENT_QUOTES, 'UTF-8') ?>" data-studio-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <?php require __DIR__ . '/../customer/components/navigation.php'; ?>
    <?= $content ?>
    <div class="customer-toast" role="status" aria-live="polite" data-customer-toast hidden></div>
    <script src="<?= htmlspecialchars(app_url('src/js/customer.js?v=delivery-workflow-1'), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(app_url('src/js/notifications-live.js?v=3'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php require_once __DIR__.'/../../config/operation_forms.php';operation_recovery_markup(); ?>
</body>
</html>
