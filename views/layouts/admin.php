<?php
if(!empty($readyOrder))$title='Manage '.ready_order_number((int)$readyOrder['id']);
elseif(!empty($order))$title='Manage '.request_number((int)$order['id']);
$adminName = trim(($currentUser['firstname'] ?? '') . ' ' . ($currentUser['lastname'] ?? '')) ?: $currentUser['email'];
$adminInitials=mb_strtoupper(mb_substr(trim($currentUser['firstname']??''),0,1).mb_substr(trim($currentUser['lastname']??''),0,1)) ?: 'VA';
$orderMenuView = !empty($readyOrder) ? 'ready' : (!empty($order) ? ($order['shoe_source'] === 'studio' ? 'studio' : 'requests') : $section);
$orderMenuActive = in_array($orderMenuView, ['studio','ready','requests'], true);
$operationsAvailable=AdminOperations::enabled($conn);
$unreadNotifications=$operationsAvailable?(int)(new AdminOperations($conn))->query('SELECT COUNT(*) FROM admin_notifications WHERE user_id=? AND read_at IS NULL',[(int)$currentUser['user_id']])->fetchColumn():0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= request_escape($title) ?> | VELTRA <?= ($currentUser['role']??'')==='staff'?'Staff':'Admin' ?></title>
    <link rel="icon" href="<?= request_escape(app_url('assets/brand/veltra-symbol.png')) ?>">
    <?php foreach (['customer.css', 'custom-request.css', 'admin.css', 'flow.css'] as $style): ?>
        <link rel="stylesheet" href="<?= request_escape(app_url('src/css/' . $style . '?v=staff-accounts-16')) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/admin-polish.css?v=6')) ?>">
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/notifications.css?v=1')) ?>">
    <script src="<?= request_escape(app_url('src/js/admin.js?v=delivery-workflow-1')) ?>" defer></script>
    <script src="<?= request_escape(app_url('src/js/notifications-live.js?v=1')) ?>" defer></script>
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/journey.css?v=1')) ?>">
    <script src="<?= request_escape(app_url('src/js/journey.js?v=2')) ?>" defer></script>

    <link rel="stylesheet" href="<?= request_escape(app_url('src/vendor/sweetalert2/sweetalert2.min.css')) ?>">
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/admin-messages.css?v=2')) ?>">
    <script src="<?= request_escape(app_url('src/vendor/sweetalert2/sweetalert2.min.js')) ?>" defer></script>
    <script src="<?= request_escape(app_url('src/js/admin-messages.js?v=3')) ?>" defer></script>
    <?php if($section==='products'&&!empty($editing)): ?><link rel="stylesheet" href="<?= request_escape(app_url('src/css/admin-product-editor.css?v=9')) ?>"><?php endif; ?>
    <?php if(!empty($order)||!empty($readyOrder)): ?><link rel="stylesheet" href="<?= request_escape(app_url('src/css/admin-order-detail.css?v=6')) ?>"><?php endif; ?>
    <?php require __DIR__ . '/components/icons.php'; ?>
<link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/delivery-workflow.css?v=3'),ENT_QUOTES,'UTF-8') ?>">
<?php if($section==='profile'): ?><link rel="stylesheet" href="<?= request_escape(app_url('src/css/profile.css?v=2')) ?>"><script src="<?= request_escape(app_url('src/js/profile.js?v=1')) ?>" defer></script><?php endif; ?>
</head>
<body class="customer-page admin-page" data-admin-id="<?= (int) $currentUser['user_id'] ?>" data-admin-section="<?= request_escape($section) ?>" <?= !empty($order)||!empty($readyOrder)?'data-order-detail':'' ?>>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="admin-brand">
                <a href="<?= request_escape(admin_request_url(['view' => 'dashboard'])) ?>" aria-label="VELTRA dashboard"><img src="<?= request_escape(app_url('assets/brand/veltra-logo.png')) ?>" width="154" height="25" alt="VELTRA"></a>
                <button class="admin-icon-button admin-close" type="button" data-sidebar-close aria-label="Close navigation"><?= customer_icon('x') ?></button>
            </div>
            <nav class="admin-navigation" aria-label="<?= ($currentUser['role']??'')==='staff'?'Staff navigation':'Admin navigation' ?>">
                <?php require __DIR__.'/../admin/components/navigation.php'; ?>
            </nav>
            <div class="admin-sidebar-footer">
                <form class="admin-sidebar-logout-form" method="post" action="<?= request_escape(app_url('controllers/logout.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                    <button type="submit" class="admin-sidebar-logout" data-submitting-label="Logging out…">
                        <span class="admin-sidebar-logout__icon" aria-hidden="true"><?= customer_icon('logout') ?></span>
                        <span class="admin-sidebar-logout__label">Log out</span>
                    </button>
                </form>
            </div>
        </aside>
        <div class="admin-overlay" data-sidebar-close aria-hidden="true"></div>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-heading">
                    <button class="admin-icon-button admin-toggle" type="button" data-sidebar-toggle aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false">
                        <?= customer_icon('menu') ?>
                    </button>
                    <div class="admin-page-identity"><p>VELTRA / <?= ($currentUser['role']??'')==='staff'?'STAFF':'ADMIN' ?></p><h1><?= request_escape($title) ?></h1></div>
                </div>
                <div class="admin-topbar-actions">
                <?= $pageHeaderActions??'' ?>
                <?php if($operationsAvailable): ?><div class="admin-notification-menu"><button class="admin-notifications" type="button" aria-label="Notifications, <?= $unreadNotifications ?> unread" aria-expanded="false" aria-controls="admin-notification-panel" data-admin-notification-toggle><?= customer_icon('bell') ?><?php if($unreadNotifications): ?><span class="admin-unread-count" aria-hidden="true"><?= $unreadNotifications>99?'99+':$unreadNotifications ?></span><?php endif; ?></button><div class="notification-panel" id="admin-notification-panel" role="region" aria-labelledby="admin-notification-title" data-admin-notification-panel data-refresh-url="<?= request_escape(app_url('controllers/notifications.php?audience=admin')) ?>" hidden><?php $notificationAudience='admin'; $notificationLimit=10; $notificationHeadingId='admin-notification-title'; require __DIR__.'/../customer/components/operation-notifications.php'; ?></div></div><?php endif; ?>
                <details class="admin-account">
                    <summary aria-label="Account: <?= request_escape($adminName) ?>"><span class="admin-account-icon" aria-hidden="true"><?= request_escape($adminInitials) ?></span><span class="admin-account-identity"><strong><?= request_escape($adminName) ?></strong><small><?= ($currentUser['role']??'')==='staff'?'Staff account':'Admin account' ?></small></span><?= customer_icon('chevron', 'admin-account-chevron') ?></summary>
                    <div class="admin-account-actions">
                        <div class="admin-account-name"><strong><?= request_escape($adminName) ?></strong><?php if($adminName!==$currentUser['email']): ?><small><?= request_escape($currentUser['email']) ?></small><?php endif; ?></div>
                        <form method="post" action="<?= request_escape(app_url('controllers/logout.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                            <button type="submit" data-submitting-label="Signing out…"><?= customer_icon('logout') ?>Sign Out</button>
                        </form>
                    </div>
                </details>
                </div>
            </header>
            <main id="main-content" class="admin-content" tabindex="-1"><?= $content ?></main>
        </div>
    </div>
    <dialog class="admin-confirm" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-copy">
        <h2 id="admin-confirm-title">Confirm update</h2>
        <p id="admin-confirm-copy"></p>
        <div class="admin-confirm-actions">
            <button class="request-secondary" type="button" data-confirm-cancel autofocus>Cancel</button>
            <button class="request-primary" type="button" data-confirm-apply>Confirm</button>
        </div>
    </dialog>
    <dialog class="admin-image-dialog" aria-labelledby="admin-image-title">
        <div class="admin-image-heading"><h2 id="admin-image-title">Order attachment</h2><button type="button" class="admin-icon-button" aria-label="Close image preview"><?= customer_icon('x') ?></button></div>
        <img alt="Order attachment">
    </dialog>
<?php require_once __DIR__.'/../../config/operation_forms.php';operation_recovery_markup(); ?>
</body>
</html>

