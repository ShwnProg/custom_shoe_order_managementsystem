<?php
require_once __DIR__ . '/../autoload.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
if (!StripePayments::available($conn) || !getenv('STRIPE_WEBHOOK_SECRET')) {
    http_response_code(503);
    exit('{"error":"Webhook not configured"}');
}
try {
    $body = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($body) > 1048576) throw new DomainException('Payload too large.');
    $event = StripePayments::webhookEvent($body, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', (string)getenv('STRIPE_WEBHOOK_SECRET'));
} catch (Throwable $e) {
    http_response_code(400);
    exit('{"error":"Invalid event"}');
}
try {
    (new StripePayments($conn))->handleEvent($event);
    if (StripeCardPayments::installed($conn)) (new StripeCardPayments($conn))->handleEvent($event);
    if (RefundRequests::installed($conn)) (new RefundRequests($conn))->handleEvent($event);
    echo '{"received":true}';
} catch (Throwable $e) {
    error_log('Stripe webhook processing failed: ' . get_class($e));
    http_response_code(500);
    echo '{"error":"Retry delivery"}';
}
