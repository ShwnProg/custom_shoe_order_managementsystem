<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
require_once __DIR__ . '/../config/ready_orders.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = ($post ? $_POST : $_GET)['action'] ?? '';
$json = $post && $action === 'prepare';
if ($json) header('Content-Type: application/json');
$user = authenticated_user($conn);
enforce_customer_role($user, $json);
if (!$user) {
    if ($json) {
        http_response_code(401);
        echo json_encode(['error' => 'Sign in again to continue.']);
    } else header('Location: ' . app_url('views/auth/login.php'), true, 303);
    exit;
}
$owner = (int)$user['user_id'];
$gateway = new StripeCardPayments($conn);
$url = request_order_url();
try {
    if (!$post && $action !== 'return') {
        http_response_code(405);
        exit;
    }
    if ($post && !csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        if ($json) echo json_encode(['error' => 'This form expired. Reload before continuing.']);
        exit;
    }
    if ($action === 'prepare') {
        echo json_encode($gateway->start((string)($_POST['order_kind'] ?? ''), (int)($_POST['order_id'] ?? 0), $owner));
        exit;
    }
    if (!in_array($action, ['return', 'check', 'close'], true)) throw new DomainException('Unknown payment action.');
    $id = (string)(($post ? $_POST : $_GET)['attempt'] ?? '');
    $attempt = $gateway->attempt($id, $owner);
    $url = $attempt['order_kind'] === 'ready' ? ready_order_url((int)$attempt['order_id']) : request_order_url((int)$attempt['order_id']);
    $state = $action === 'close' ? $gateway->close($id, $owner) : $gateway->refresh($id, $owner);
    request_flash(match ($state) {
        'succeeded' => 'Payment confirmed. Your order has been updated.',
        'canceled' => 'Card payment closed. You can choose a payment method again.',
        'attention' => 'Payment received. Contact VELTRA to reconcile the order.',
        default => 'Payment has not been confirmed yet. Check its status or retry from this order.'
    });
} catch (DomainException $e) {
    if ($json) {
        http_response_code(422);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
    request_flash($e->getMessage(), true);
} catch (Throwable $e) {
    error_log('Card payment processing failed: ' . get_class($e));
    if ($json) {
        http_response_code(503);
        echo json_encode(['error' => 'Card payment is temporarily unavailable. Please retry.']);
        exit;
    }
    request_flash('Card payment could not be checked. Please retry.', true);
}
header('Location: ' . $url, true, 303);
