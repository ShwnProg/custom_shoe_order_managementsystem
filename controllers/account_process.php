<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/custom_requests.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$user = require_authenticated_user($conn);
$addressAction = ($_POST['action'] ?? '') === 'delivery_address' && $user['role'] === 'customer';
$addressPurpose = is_string($_POST['address_for'] ?? null) ? $_POST['address_for'] : '';
$addressReturn = CustomerAddress::returnUrl($addressPurpose);
try {
    if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) throw new DomainException('This form expired. Refresh the page and try again.');
    $accounts = new AccountService($conn);
    if (($_POST['action'] ?? '') === 'password') {
        $attempt = $_SESSION['password_change_attempt'] ?? ['count' => 0, 'start' => time()];
        if ($attempt['start'] < time() - 600) $attempt = ['count' => 0, 'start' => time()];
        if ($attempt['count'] >= 5) throw new DomainException('Too many password attempts. Please try again in ten minutes.');
        $attempt['count']++;
        $_SESSION['password_change_attempt'] = $attempt;
        $_SESSION['session_version'] = $accounts->changePassword((int) $user['user_id'], $_POST);
        unset($_SESSION['password_change_attempt']);
        session_regenerate_id(true);
        request_flash('Password changed. Other signed-in sessions have been signed out.');
    } elseif ($addressAction) {
        (new CustomerAddress($conn))->save((int)$user['user_id'], $_POST);
        unset($_SESSION['delivery_address_input']);
        if (!$addressReturn) request_flash('Your delivery address was saved.');
        header('Location: ' . ($addressReturn ?? CustomerAddress::profileUrl()), true, 303);
        exit;
    } elseif (($_POST['action'] ?? '') === 'personal') {
        $accounts->update((int) $user['user_id'], $_POST);
        unset($_SESSION['profile_input']);
        request_flash('Your account details were saved.');
    } else throw new DomainException('Choose an available account action.');
} catch (DomainException $error) {
    request_flash($error->getMessage(), true);
    if (($_POST['action'] ?? '') === 'personal') $_SESSION['profile_input'] = array_intersect_key($_POST, array_flip(['firstName', 'lastName', 'phone']));
    if ($addressAction) {
        $_SESSION['delivery_address_input'] = ['user' => (int)$user['user_id'], 'fields' => CustomerAddress::fields($_POST)];
    }
} catch (Throwable $error) {
    error_log('Account update failed: ' . $error->getMessage());
    request_flash('Your changes could not be saved. Please try again.', true);
}
if ($addressAction) {
    header('Location: ' . CustomerAddress::profileUrl($addressReturn ? $addressPurpose : ''), true, 303);
    exit;
}
header('Location: ' . app_url(match ($user['role']) {
    'admin' => 'views/admin/customization-requests.php?view=settings',
    'staff' => 'views/staff/workspace.php?view=profile',
    default => 'views/customer/profile.php'
}), true, 303);
