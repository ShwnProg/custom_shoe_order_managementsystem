<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/admin_requests.php';
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}
$user = authenticated_user($conn);
if (!$user) {
    http_response_code(401);
    exit('Sign in again.');
}
if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    http_response_code(403);
    exit('This form expired. Reload and try again.');
}
$actor = (int)$user['user_id'];
$role = $user['role'];
$admin = AdminAccess::allowed($conn, $actor);
$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$kind = is_string($_POST['order_kind'] ?? null) ? $_POST['order_kind'] : '';
$orderId = (int)($_POST['order_id'] ?? 0);
$requestId = (int)($_POST['refund_id'] ?? 0);
$url = $admin ? admin_request_url(['view' => 'returns']) : ($role === 'staff' ? app_url('views/staff/workspace.php?view=returns') : request_order_url());
try {
    if (!RefundRequests::installed($conn)) throw new DomainException('Returns & refunds are temporarily unavailable. Contact VELTRA.');
    $refunds = new RefundRequests($conn);
    if ($action === 'submit') {
        if ($role !== 'customer') throw new DomainException('Customer access required.');
        $url = app_url('views/customer/orders.php?' . ($kind === 'ready' ? 'ready' : 'request') . '=' . $orderId) . '#order-refunds';
        $order = (new AdminOperations($conn))->order($kind, $orderId, $actor);
        $required = $refunds->eligibility($kind, $order)['type'] === 'return';
        $requestId = $refunds->submit($kind, $orderId, $actor, $_POST, RefundRequests::photos($_FILES['photos'] ?? null, $required));
    } else {
        $r = $refunds->access($requestId, $actor);
        if ($role === 'customer') throw new DomainException('Customers can submit and track requests; only Staff or Admin can update them.');
        $url .= '&refund=' . $requestId;
        $refunds->act($requestId, $actor, $action, $_POST, RefundRequests::photos($_FILES['photos'] ?? null, $action === 'inspect'));
    }
    unset($_SESSION['refund_form']);
    request_flash(match ($action) {
        'submit' => 'Request submitted. VELTRA will review it.',
        'approve_return' => 'Return approved. Wait for the shoes to arrive before recording receipt.',
        'receive' => 'Return received. Inspect the shoes next.',
        'inspect' => 'Inspection saved. You can now record the refund decision.',
        'approve_refund' => 'Refund approved. Complete the payout step to finish.',
        'reject' => 'Request declined. The customer can see your decision.',
        'cod_paid' => 'Refund payout recorded.',
        default => 'Return/refund updated.',
    });
} catch (DomainException $error) {
    $_SESSION['refund_form'] = ['actor' => $actor, 'request' => $requestId, 'order' => $orderId, 'kind' => $kind, 'values' => array_intersect_key($_POST, array_flip(['action', 'reason', 'description', 'decision', 'return_instructions', 'inspection', 'amount', 'assignee', 'method', 'reference', 'payment_date', 'return_details']))];
    request_flash($error->getMessage(), true);
} catch (Throwable $error) {
    error_log('Return/refund operation: ' . get_class($error));
    request_flash('The request could not be updated. Reload and retry safely.', true);
}
header('Location: ' . $url, true, 303);
