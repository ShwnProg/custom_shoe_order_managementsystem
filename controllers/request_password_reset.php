<?php

require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../autoload.php';

auth_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
    json_response(false, 'Your session expired. Refresh the page and try again.', [], 419);
}

$isResend = ($_POST['resend'] ?? '') === '1';
$email = $isResend
    ? (string) ($_SESSION['password_reset_email'] ?? '')
    : strtolower(trim((string) ($_POST['email'] ?? '')));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(false, 'Enter a valid email address.', [], 422);
}

try {
    $service = new PasswordResetService($conn);
    $result = $service->requestCode($email);

    if (!$result['account_exists']) {
        unset(
            $_SESSION['password_reset_email'],
            $_SESSION['password_reset_expires_at'],
            $_SESSION['password_reset_token']
        );
        json_response(false, 'No Soleform account was found with that email address.', [
            'account_exists' => false,
        ], 404);
    }

    if ($result['rate_limited']) {
        json_response(false, 'Too many code requests. Please try again shortly.', [
            'rate_limited' => true,
            'retry_after' => $result['retry_after'],
        ], 429);
    }

    $_SESSION['password_reset_email'] = $email;
    $_SESSION['password_reset_expires_at'] = $result['expires_at'];
    unset($_SESSION['password_reset_token']);

    json_response(true, 'If an account exists with this email, a code has been sent.', [
        'redirect' => app_url('views/auth/verify-otp.php'),
        'expires_at' => $result['expires_at'],
    ]);
} catch (Throwable $error) {
    error_log('[Soleform password reset request] ' . $error->getMessage());
    json_response(false, 'We could not send the verification code. Check the mail configuration and try again.', [], 500);
}

