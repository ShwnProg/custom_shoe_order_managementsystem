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

$email = (string) ($_SESSION['password_reset_email'] ?? '');
$otp = preg_replace('/\D/', '', (string) ($_POST['otp'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(false, 'Start a new password reset request.', [
        'redirect' => app_url('views/auth/forgot-password.php'),
    ], 400);
}
if (!preg_match('/^\d{6}$/', $otp)) {
    json_response(false, 'Enter the complete 6-digit code.', ['reason' => 'incorrect'], 422);
}

try {
    $service = new PasswordResetService($conn);
    $result = $service->verifyCode($email, $otp);
    if (!$result['success']) {
        $message = $result['reason'] === 'expired' ? 'Code expired.' : 'Incorrect code.';
        json_response(false, $message, ['reason' => $result['reason']], 422);
    }

    $_SESSION['password_reset_token'] = $result['token'];
    json_response(true, 'Code verified.', [
        'redirect' => app_url('views/auth/reset-password.php'),
    ]);
} catch (Throwable $error) {
    error_log('[Soleform OTP verification] ' . $error->getMessage());
    json_response(false, 'We could not verify the code right now. Please try again.', [], 500);
}

