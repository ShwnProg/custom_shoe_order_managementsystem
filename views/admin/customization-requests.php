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
$rows = [];
$page = $context['p'] ?? 1;
$pageSize = 25;
$hasNext = false;

try {
    if (!$requests->isAdmin((int) $currentUser['user_id'])) {
        http_response_code(403);
        exit('You do not have access to customization administration.');
    }

    if ($section === 'products') {
        require __DIR__ . '/components/catalog-controller.php';
    } elseif ($id > 0) {
        $order = $requests->find($id, null);
        if ($order) {
            $title = 'Request details';
            $events = $requests->history($id);
            $images = $requests->imageKinds($id);
            $quote = $requests->quote($id);
        } else {
            http_response_code(404);
            $error = 'Request not found';
        }
    } elseif ($section === 'dashboard') {
        $counts = $requests->adminDashboardCounts();
        $rows = $requests->adminQueue('requests', '', '', 5);
    } else {
        $rows = $requests->adminQueue($section, $context['status'] ?? '', $context['q'] ?? '', $pageSize + 1, ($page - 1) * $pageSize);
        $hasNext = count($rows) > $pageSize && $page < 10000;
        $rows = array_slice($rows, 0, $pageSize);
    }
} catch (PDOException $errorDetail) {
    error_log('Admin requests unavailable: ' . $errorDetail->getMessage());
    http_response_code(503);
    $error = 'The admin workspace is temporarily unavailable';
}

ob_start();
?>
<?php if ($flash): ?>
    <p class="request-notice" role="<?= $flash['error'] ? 'alert' : 'status' ?>"><?= request_escape($flash['message']) ?></p>
<?php endif; ?>
<?php if ($error): ?>
    <section class="admin-empty"><h2><?= request_escape($error) ?></h2><p><a class="request-link" href="<?= request_escape(admin_request_url($context)) ?>">Back to <?= request_escape($sectionTitle) ?></a></p></section>
<?php elseif ($order): ?>
    <a class="admin-back" href="<?= request_escape(admin_request_url($context)) ?>"><?= customer_icon('arrow') ?>Back to <?= request_escape($sectionTitle) ?></a>
    <?php require __DIR__ . '/../customer/components/request-order-detail.php'; ?>
<?php elseif ($section === 'products'): ?>
    <?php require __DIR__ . '/components/catalog-page.php'; ?>
<?php elseif ($section === 'dashboard'): ?>
    <?php require __DIR__ . '/components/dashboard.php'; ?>
<?php else: ?>
    <?php require __DIR__ . '/components/request-queue.php'; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin.php';

