<?php

require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/admin_requests.php';
require_once __DIR__ . '/../customer/components/icon.php';

header('Cache-Control: private, no-store');
if (!$conn instanceof PDO) {
    http_response_code(503);
    exit('The admin workspace is temporarily unavailable.');
}

$context = admin_request_context($_GET);
$id = max(0, filter_var($_GET['request'] ?? 0, FILTER_VALIDATE_INT) ?: 0);
$currentUser = authenticated_user($conn);
if (!$currentUser) {
    auth_session_start();
    $_SESSION['admin_login_return'] = ['context' => $context, 'id' => $id];
    header('Location: ' . app_url('views/auth/login.php'));
    exit;
}

$adminArea = true;
$requests = new CustomDesignRequests($conn);
$section = $context['view'] ?? 'requests';
$sections = admin_request_sections();
$sectionTitle = $sections[$section][0];
$title = $sectionTitle;
$flash = request_take_flash();
$error = null;
$order = null;
$readyOrder = null;
$readyOrders = new ReadyPairOrders($conn);
$readyRows = [];
$rows = [];
$page = $context['p'] ?? 1;
$pageSize = 25;
$hasNext = false;

try {
    if (!$requests->isAdmin((int) $currentUser['user_id'])) {
        http_response_code(403);
        exit('You do not have access to customization administration.');
    }
    if (($_GET['view']??'')==='staff') {http_response_code(410);exit('This old Staff permissions page has been retired. Use Settings → Staff accounts to manage Staff logins.');}
    if (($_GET['view']??'')==='security') {header('Location: '.admin_request_url(['view'=>'settings']),true,303);exit;}
    if (isset($_GET['view']) && (!is_string($_GET['view']) || !isset($sections[$_GET['view']]))) {
        http_response_code(400); exit('Choose an available admin view.');
    }
    if(!admin_section_allowed($conn,(int)$currentUser['user_id'],$section)){
        http_response_code(403);$title='Access restricted';$section='dashboard';
        ob_start(); ?>
        <section class="request-panel"><h2>Administrator access required</h2><p>Sign in with an Admin account to manage the store.</p><a class="request-primary" href="<?= request_escape(admin_request_url(['view'=>'dashboard'])) ?>">Back to dashboard</a></section>
        <?php $content=ob_get_clean();require __DIR__.'/../layouts/admin.php';exit;
    }
    if (isset($_GET['status']) && $_GET['status'] !== '' && (!is_string($_GET['status']) || !isset(admin_request_filters($section)[$_GET['status']]))) {
        http_response_code(400); exit('Choose an available status for this view.');
    }

    if ($section === 'orders') {
        $orderPage=OrderFlow::page($conn,null,$_GET,20);$orderCards=$orderPage['rows'];
    } elseif ($section==='payments' && !$id && ($context['status']??'')!=='entries') {
        $paymentPage=OrderFlow::paymentPage($conn,$_GET);$orderCards=$paymentPage['rows'];
    } elseif(in_array($section,['templates','reports','notifications','audit','settings','accounts','returns'],true)) {
        // Shared operations pages authorize before querying their records.
    } elseif (in_array($section, ['inventory', 'template_inventory'], true)) {
        $title = ($section === 'template_inventory' || ($_GET['source'] ?? '') === 'templates') ? '3D Templates Inventory' : 'Ready-to-wear Inventory';
        require __DIR__.'/components/inventory-controller.php';
    } elseif ($section === 'products') {
        require __DIR__ . '/components/catalog-controller.php';
    } elseif ($id > 0 && $section === 'ready') {
        $readyOrder = $readyOrders->findForAdmin($id);
        if ($readyOrder) { $title = 'Ready-to-wear order details'; $readyItems = $readyOrders->orderItems($readyOrder); }
        else { http_response_code(404); $error = 'Order not found'; }
    } elseif ($id > 0) {
        $order = $requests->find($id, null);
        if ($order && !in_array($order['shoe_source'],['own','catalog','studio'],true)) {
            http_response_code(409); exit('This historical record has an unclassified order source. Review its stored source before processing.');
        }
        if ($order && in_array($section,['requests','studio'],true)) {
            $actualSection = $order['shoe_source'] === 'studio' ? 'studio' : 'requests';
            if (!isset($_GET['view'])) {
                $section = $actualSection;
                $context = admin_request_context(['view'=>$section] + $_GET);
                $sectionTitle = $sections[$section][0];
            } elseif ($section !== $actualSection) $order = null;
        }
        if ($order) {
            $title = $order['shoe_source'] === 'studio' ? '3D design order details' : 'Request details';
            $events = $requests->history($id);
            $images = $requests->imageKinds($id);
            $quote = $requests->quote($id);
        } else {
            http_response_code(404);
            $error = 'Request not found';
        }
    } elseif ($section === 'dashboard') {
        $dashboard=new AdminDashboard($conn,(int)$currentUser['user_id']);
        $summaries=$dashboard->summaries();$attention=$dashboard->attention();$recent=$dashboard->recent();
    } elseif ($section==='payments'&&($context['status']??'')==='entries') {
        $rows=(new AdminDashboard($conn,(int)$currentUser['user_id']))->paymentEntries($context['q']??'',$pageSize+1,($page-1)*$pageSize);
        $hasNext=count($rows)>$pageSize&&$page<10000;$rows=array_slice($rows,0,$pageSize);
    } elseif ($section === 'ready') {
        $rows = $readyOrders->adminQueue($context['status'] ?? '',$context['q'] ?? '',$pageSize+1,($page-1)*$pageSize);
        $hasNext=count($rows)>$pageSize && $page<10000;
        $rows=array_slice($rows,0,$pageSize);
    } else {
        $source = $section === 'studio' ? 'studio' : ($section === 'requests' ? 'reference' : 'all');
        $rows = $requests->adminQueue($section === 'studio' ? 'requests' : $section, $context['status'] ?? '', $context['q'] ?? '', $pageSize + 1, ($page - 1) * $pageSize, $source);
        $hasNext = count($rows) > $pageSize && $page < 10000;
        $rows = array_slice($rows, 0, $pageSize);
        if (in_array($section,['production','fulfillment'],true)) {
            $status=$context['status']??'';
            $readyStatus=$section==='fulfillment'?(['dispatch'=>'stage_dispatch','shipped'=>'stage_shipped','pickup'=>'stage_pickup','completed'=>'stage_completed','quality'=>'stage_packing'][$status]??''):'';
            if($status===''||$section==='fulfillment')$readyRows=$readyOrders->adminQueue($readyStatus,$context['q']??'',26,0,$section==='production'?'preparation':'fulfillment');
        }
    }
} catch (PDOException $errorDetail) {
    error_log('Admin requests unavailable: ' . $errorDetail->getMessage());
    http_response_code(503);
    $error = 'The admin workspace is temporarily unavailable';
}

ob_start();
?>
<?php if ($flash): ?>
    <p class="request-notice" role="<?= $flash['error'] ? 'alert' : 'status' ?>" hidden data-admin-message="<?= $flash['error'] ? 'error' : 'success' ?>"><?= request_escape($flash['message']) ?></p>
<?php endif; ?>
<?php if($flash): ?><noscript><p class="request-notice"><?= request_escape($flash['message']) ?></p></noscript><?php endif; ?>
<?php if ($error): ?>
    <section class="admin-empty"><h2><?= request_escape($error) ?></h2><p><a class="request-link" href="<?= request_escape(admin_request_url($context)) ?>">Back to <?= request_escape($sectionTitle) ?></a></p></section>
<?php elseif ($readyOrder): ?>
    <a class="admin-back" href="<?= request_escape(admin_request_url(($context['from']??'')==='orders'?['view'=>'orders']:$context)) ?>"><?= customer_icon('arrow') ?><?= ($context['from']??'')==='orders'?'Back to Orders':'Back to Ready-to-Wear Orders' ?></a>
    <?php require __DIR__.'/components/order-management-header.php'; ?>
    <?php require __DIR__ . '/components/ready-order-detail.php'; ?>
<?php elseif ($order): ?>
    <a class="admin-back" href="<?= request_escape(admin_request_url(($context['from']??'')==='orders'?['view'=>'orders']:$context)) ?>"><?= customer_icon('arrow') ?>Back to <?= request_escape(($context['from']??'')==='orders'?'Orders':$sectionTitle) ?></a>
    <?php require __DIR__.'/components/order-management-header.php'; ?>
    <?php require __DIR__ . '/../customer/components/request-order-detail.php'; ?>
<?php elseif ($section === 'returns'): ?>
    <?php require __DIR__.'/../shared/refund-workspace.php'; ?>
<?php elseif ($section === 'orders'): ?>
    <?php $adminList=true; require __DIR__ . '/../customer/components/unified-orders-list.php'; ?>
<?php elseif ($section === 'payments' && ($context['status']??'')!=='entries'): ?>
    <?php require __DIR__ . '/components/payments-page.php'; ?>
<?php elseif (in_array($section, ['inventory', 'template_inventory'], true)): $renderInventory = require __DIR__.'/components/inventory-page.php'; $renderInventory(...$inventoryViewModel); ?>
<?php elseif ($section === 'products'): ?>
    <?php require __DIR__ . '/components/catalog-page.php'; ?>
<?php elseif (in_array($section,['templates','reports','notifications','audit','settings','accounts'],true)): ?>
    <?php require __DIR__ . '/components/operations-page.php'; ?>
<?php elseif ($section === 'dashboard'): ?>
    <?php require __DIR__ . '/components/dashboard.php'; ?>
<?php elseif ($section === 'ready'): ?>
    <?php require __DIR__ . '/components/ready-queue.php'; ?>
<?php else: ?>
    <?php if(in_array($section,['production','fulfillment'],true)): ?><nav class="admin-filter-tabs" aria-label="Production and fulfillment"><a href="<?= request_escape(admin_request_url(['view'=>'production'])) ?>" <?= $section==='production'?'aria-current="page"':'' ?>>Production</a><a href="<?= request_escape(admin_request_url(['view'=>'fulfillment'])) ?>" <?= $section==='fulfillment'?'aria-current="page"':'' ?>>Fulfillment</a></nav><?php endif; ?>
    <?php require __DIR__ . '/components/request-queue.php'; ?>
    <?php if (in_array($section,['production','fulfillment'],true) && ($readyRows || empty($context['status']))): ?>
        <section class="admin-activity" aria-label="Related ready-to-wear orders">
            <div class="admin-section-heading"><h2>Ready-to-wear fulfillment</h2><p>Confirm paid and cash-on-delivery purchases, then prepare them for dispatch or pickup.</p></div>
            <p><a class="request-secondary" href="<?= request_escape(admin_request_url(['view'=>'ready'])) ?>">View all ready-to-wear orders</a></p>
            <?php if (count($readyRows)>25): ?><p>Showing the 25 most recently updated matching ready-to-wear orders. Open the full ready-to-wear list for pagination.</p><?php endif; ?>
            <?php $mainRows=$rows; $rows=array_slice($readyRows,0,25); require __DIR__ . '/components/ready-table.php'; $rows=$mainRows; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin.php';

