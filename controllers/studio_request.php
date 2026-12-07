<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
header('Cache-Control: private, no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_response(false, 'Use the design review to submit.', [], 405);
}
try {
    $raw = file_get_contents('php://input', false, null, 0, 2_000_001);
    if (strlen($raw) > 2_000_000) throw new DomainException('This design preview is too large.');
    $input = json_decode($raw, true);
    if (!is_array($input) || !csrf_is_valid(is_string($input['csrf_token'] ?? null) ? $input['csrf_token'] : null)) json_response(false, 'Your session expired. Refresh the page; your design draft is kept.', [], 403);
    $key = $input['submission_key'] ?? null;
    if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)) throw new DomainException('Reopen the design review and try again.');
    $user = $conn instanceof PDO ? authenticated_user($conn) : null;
    enforce_customer_role($user, true);
    $details = RequestDetails::validate($input, $user, true);
    $config = $input['config'] ?? null;
    $draft = CartCheckout::draft(json_encode([['key' => $key, 'type' => 'custom_design', 'quantity' => $config['quantity'] ?? null, 'configuration' => $config, 'preview' => $input['preview'] ?? null]]));
    $design = $draft['designs'][$key];
    $notes = $input['notes'] ?? '';
    if (!is_string($notes) || mb_strlen($notes) > 1500) throw new DomainException('Use up to 1,500 characters for design notes.');
    $design['notes'] = trim($notes);
    $design['shoe']['request_details'] = $details;
    if (!$user) {
        $_SESSION['studio_submission'] = ['key' => $key, 'design' => $design, 'expires' => time() + 3600, 'owner' => null];
        $_SESSION['studio_login_return'] = $key;
        json_response(true, 'Sign in to confirm your request.', ['redirect' => app_url('views/auth/login.php')]);
    }
    // The browser's design key identifies the line, not a purchase attempt.
    $draft['designs'] = [$key => $design];
    $_SESSION['cart_checkout_draft'] = StudioOrders::prepare($conn, (int)$user['user_id'], $draft);
    json_response(true, 'Continue to checkout.', ['redirect' => app_url('views/customer/checkout.php?cart=1')]);
} catch (DomainException $error) {
    json_response(false, $error->getMessage(), [], 422);
} catch (Throwable $error) {
    error_log('Studio request failed: ' . $error->getMessage());
    json_response(false, 'We could not submit this design. Your draft is kept; please retry.', [], 503);
}
