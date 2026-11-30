<?php

require_once __DIR__ . '/../../../autoload.php';
require_once __DIR__ . '/../../../config/custom_requests.php';
require_once __DIR__ . '/../../../config/ready_orders.php';
require_once __DIR__ . '/page-header.php';
require_once __DIR__ . '/icon.php';

$currentUser = require_authenticated_user($conn);
header('Cache-Control: private, no-store');
$requests = new CustomDesignRequests($conn);
$userId = (int) $currentUser['user_id'];
$cartReceipt = $_SESSION['cart_checkout_receipt'] ?? null;
unset($_SESSION['cart_checkout_receipt']);
$id = filter_var($_GET['request'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$readyId = filter_var($_GET['ready'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$activePage = 'orders';
$additionalStyles = ['src/css/custom-request.css', 'src/css/my-orders.css', 'src/css/flow.css'];
$title = 'My Orders';
$flash = request_take_flash();
$missing = $unavailable = false;
$order = null;
$orders = [];
$readyOrder = null;
$readyOrders = [];
$isRequestAdmin = false;
try {
    if(!$id&&!$readyId){$orderPage=OrderFlow::page($conn,$userId,$_GET,10);$orderCards=$orderPage['rows'];}
    else $orderCards = OrderFlow::listing($conn, $userId);
    $customerStage = null;
    foreach ($orderCards as $card) if (($readyId > 0 && $card['kind']==='ready' && (int)$card['id']===$readyId) || ($id > 0 && $card['kind']==='request' && (int)$card['id']===$id)) $customerStage=$card['stage'];
    if ($readyId > 0) {
        $readyService = new ReadyPairOrders($conn);
        $readyOrder = $readyService->findForCustomer($userId, $readyId);
        $readyItems = $readyOrder ? $readyService->orderItems($readyOrder) : [];
        if (!$readyOrder) {
            http_response_code(404);
            $missing = true;
        }
    } elseif ($id > 0) {
        $order = $requests->find($id, $userId);
        if ($order) {
            $events = $requests->history($id);
            $images = $requests->imageKinds($id);
            $quote = $requests->quote($id);
        } else {
            http_response_code(404);
            $missing = true;
        }
    } else {
        $orders = $requests->listing($userId);
        $readyOrders = (new ReadyPairOrders($conn))->listForCustomer($userId);
        $isRequestAdmin = $requests->isAdmin($userId);
    }
} catch (Throwable $error) {
    error_log('Customization requests unavailable: ' . $error->getMessage());
    $unavailable = true;
    http_response_code(503);
}

ob_start();
$isOrderDetail=(!$missing&&!$unavailable&&($readyOrder||$order));
if($isOrderDetail){$title='Order '.($readyOrder?ready_order_number((int)$readyOrder['id']):request_number((int)$order['id']));$additionalFinalStyles=['src/css/order-detail.css?v=2'];}
else $additionalStyles[]='src/css/orders-overview.css?v=1';
?>
<main id="main-content" class="inner-page orders-page my-orders<?= $isOrderDetail?' order-detail-page':' orders-overview' ?>">
    <?php if (($cartReceipt['user'] ?? null) === $userId): ?>
        <span hidden data-checked-out-cart="<?= request_escape(json_encode((object)$cartReceipt['items'])) ?>"></span>
    <?php endif; ?>
    <?php if($isOrderDetail):require __DIR__.'/customer-order-header.php';else:render_customer_page_header('VELTRA / ORDERS', $title, 'Track your purchases, custom design requests, and quotes.');endif; ?>
    <div class="customer-container request-shell">
        <?php if ($flash): ?><p class="request-notice<?= $isOrderDetail?' order-feedback'.($flash['error']?' order-feedback--error':''):'' ?>" role="<?= $flash['error'] ? 'alert' : 'status' ?>"><?php if($isOrderDetail)echo customer_icon($flash['error']?'x':'check'); ?><?= request_escape($flash['message']) ?></p><?php endif; ?>
        <?php if ($customerStage&&$isOrderDetail):require __DIR__.'/customer-order-status.php';endif; ?>
        <?php if ($unavailable): ?>
            <section class="request-panel"><h2>Requests are temporarily unavailable</h2><p>Please try again shortly.</p></section>
        <?php elseif ($missing): ?>
            <section class="request-panel"><h2><?= $readyId > 0 ? 'Order not found' : 'Request not found' ?></h2><a class="request-link" href="<?= request_escape(request_order_url()) ?>">Back to My Orders</a></section>
        <?php elseif ($readyOrder): ?>
            <?php require __DIR__ . '/ready-order-detail.php'; ?>
        <?php elseif ($order): ?>
            <?php require __DIR__ . '/request-order-detail.php'; ?>
        <?php else: ?>
            <?php $adminList=false; require __DIR__ . '/unified-orders-list.php'; ?>
        <?php endif; ?>
    </div>
</main>
<?php
$content = ob_get_clean();
require __DIR__ . '/../../layouts/customer.php';

