<?php

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
require_once __DIR__ . '/../config/admin_requests.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

function finish_request(string $url, ?string $error = null, int $status = 422): never
{
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        json_response($error === null, $error ?? 'Request saved.', $error === null ? ['redirect' => $url] : [], $error === null ? 200 : $status);
    }
    if ($error !== null) {
        request_flash($error, true);
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function remember_quote_form(int $id, string $error): void
{
    $values = [];
    foreach (['customization_cost', 'delivery_cost', 'shoe_instructions', 'message'] as $field) if (is_string($_POST[$field] ?? null)) $values[$field] = mb_substr($_POST[$field], 0, 1500);
    $_SESSION['operation_form'] = ['action' => 'quote', 'id' => $id, 'values' => $values, 'error' => $error];
}

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$id = filter_var($_POST['request'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$version = filter_var($_POST['version'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$admin = ($_POST['area'] ?? '') === 'admin';
$key = is_string($_POST['submission_key'] ?? null) ? $_POST['submission_key'] : '';
$formUrl = request_form_url();
$detailUrl = $admin ? admin_request_url(admin_request_context($_POST), $id) : request_order_url($id);
$return = $action === 'submit' ? $formUrl : $detailUrl;
if ($action === 'revise' && $id > 0) {
    $return = request_form_url(['revise' => $id]);
} elseif ($action === 'submit' && request_draft($key)) {
    $return = request_form_url(['draft' => $key]);
}

try {
    if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        finish_request($return, 'This form expired. Refresh the page and try again.', 403);
    }
    $user = authenticated_user($conn);
    if (!$admin || $action === 'submit') enforce_customer_role($user, true);
    $owner = $user ? (int) $user['user_id'] : null;
    $requests = new CustomDesignRequests($conn);
    if ($action === 'submit') {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new DomainException('Open a new request and try again.');
        }
        if ($owner !== null && ($submitted = $requests->submitted($owner, $key))) {
            finish_request(request_form_url(['submitted' => $submitted]));
        }
        $existing = request_draft($key)['design']['images'] ?? [];
        $design = $requests->validateDesign($_POST, $_FILES, $existing);
        // Keep validated uploads recoverable if contact validation fails.
        $_SESSION['custom_request_draft'] = ['key' => $key, 'design' => $design, 'expires' => time() + 3600, 'owner' => $owner];
        $return = request_form_url(['draft' => $key]);
        $details = RequestDetails::validate($_POST, $user);
        $design['shoe'] = ($design['shoe'] ?? []) + ['request_details' => $details];
        $_SESSION['custom_request_draft']['design'] = $design;
        if ($owner === null) {
            $_SESSION['custom_request_draft'] = ['key' => $key, 'design' => $design, 'expires' => time() + 3600, 'owner' => null];
            finish_request(app_url('views/auth/login.php') . '?request_draft=' . $key);
        }
        $submitted = $requests->submit($owner, $key, $design);
        unset($_SESSION['custom_request_draft']);
        finish_request(request_form_url(['submitted' => $submitted]));
    }

    if ($owner === null) {
        finish_request(app_url('views/auth/login.php'), 'Your session expired. Sign in again before sending changes.', 401);
    }
    if ($admin && !$requests->isAdmin($owner)) {
        http_response_code(403);
        exit('You do not have access to customization administration.');
    }
    $request = $requests->find($id, $admin ? null : $owner);
    if (!$request) {
        http_response_code(404);
        exit('Request not found.');
    }

    $design = null;
    if ($action === 'revise') {
        if ($admin || $request['status'] !== 'changes_requested') {
            throw new DomainException('This request is not open for revisions.');
        }
        $existing = array_fill_keys($requests->imageKinds($id), null);
        $design = $requests->validateDesign($_POST, $_FILES, $existing);
        $design['shoe'] = ($design['shoe'] ?? []) + ['request_details' => RequestDetails::validate($_POST, $user)];
    }
    $requests->change($id, $owner, $admin, $version, $action, $_POST, $design);
    if ($action === 'quote') unset($_SESSION['operation_form']);
    request_flash($action === 'quote' ? 'Quote sent. The customer can review and accept it in My Orders.' : ($action === 'revise' ? 'Your revised design was submitted.' : 'Request updated.'));
    finish_request($detailUrl);
} catch (DomainException $error) {
    if ($action === 'quote' && $admin && isset($request) && $request) remember_quote_form($id, $error->getMessage());
    finish_request($return, $error->getMessage());
} catch (Throwable $error) {
    if ($action === 'quote' && $admin && isset($request) && $request) remember_quote_form($id, 'The quote could not be saved. Your entered details are preserved.');
    error_log('Custom design request failed: ' . get_class($error));
    finish_request($return, 'We couldn’t save the request. Please try again.', 503);
}
