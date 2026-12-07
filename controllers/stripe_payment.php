<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
require_once __DIR__ . '/../config/ready_orders.php';
header('Cache-Control: private, no-store');
$user = authenticated_user($conn);
enforce_customer_role($user);
if (!$user) {
    header('Location: ' . app_url('views/auth/login.php'), true, 303);
    exit;
}
$owner = (int)$user['user_id'];
$gateway = new StripePayments($conn);
$url = request_order_url();
try {
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $action = $post ? ($_POST['action'] ?? '') : ($_GET['action'] ?? '');
    if (!$post && $action !== 'return') {
        http_response_code(405);
        exit;
    }
    if ($post && !csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        http_response_code(403);
        exit('This form expired. Reload before continuing.');
    }
    if (!StripePayments::available($conn)) throw new DomainException('Card payments are unavailable.');
    if ($action === 'start') {
        $kind = (string)($_POST['order_kind'] ?? '');
        $id = (int)($_POST['order_id'] ?? 0);
        (new AdminOperations($conn))->order($kind, $id, $owner);
        $url = $kind === 'ready' ? ready_order_url($id) : request_order_url($id);
        $checkout = $gateway->start($kind, $id, $owner);
        header('Location: ' . $checkout, true, 303);
        exit;
    }
    if (!in_array($action, ['return', 'check', 'close'], true)) throw new DomainException('Unknown payment action.');
    $id = (string)(($post ? $_POST : $_GET)['attempt'] ?? '');
    $attempt = $gateway->attempt($id, $owner);
    $url = $attempt['order_kind'] === 'ready' ? ready_order_url((int)$attempt['order_id']) : request_order_url((int)$attempt['order_id']);
    $state = $action === 'close' ? $gateway->close($id, $owner) : $gateway->refresh($id, $owner);
    request_flash(match ($state) {
        'paid' => 'Payment confirmed by Stripe. Your order has been updated.',
        'expired' => 'Checkout closed. No payment was confirmed; you can choose a payment method again.',
        'attention' => 'Stripe received the payment. Contact the shop to reconcile the order.',
        default => 'No payment confirmed yet. Continue checkout, check again, or close it before choosing another method.',
    });
} catch (DomainException $e) {
    request_flash($e->getMessage(), true);
} catch (Throwable $e) {
    error_log('Stripe demo payment could not be processed: ' . get_class($e));
    request_flash('Payment could not be checked. Your order is saved; please try again.', true);
}
header('Location: ' . $url, true, 303);
