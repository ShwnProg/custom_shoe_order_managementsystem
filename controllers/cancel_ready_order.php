<?php

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
require_once __DIR__ . '/../config/ready_orders.php';

header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use My Orders to cancel an order.');
}

$customer = require_customer_user($conn);
$csrf = $_POST['csrf_token'] ?? null;
if (!csrf_is_valid(is_string($csrf) ? $csrf : null)) {
    http_response_code(403);
    exit('Your session could not be verified. Return to My Orders and try again.');
}
$id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(404);
    exit('Order not found.');
}

try {
    if (!(new ReadyPairOrders($conn))->cancel((int) $customer['user_id'], $id, is_string($_POST['reason'] ?? null) ? $_POST['reason'] : null)) {
        http_response_code(404);
        exit('Order not found.');
    }
    request_flash('Order cancelled.');
} catch (DomainException $error) {
    request_flash($error->getMessage(), true);
} catch (PDOException $error) {
    error_log('Ready-to-wear cancellation failed: ' . $error->getMessage());
    request_flash('Cancellation is temporarily unavailable. Please try again.', true);
}
header('Location: ' . ready_order_url($id), true, 303);
exit;
