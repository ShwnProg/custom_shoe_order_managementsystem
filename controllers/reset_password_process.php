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

$token = (string) ($_SESSION['password_reset_token'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$confirmation = (string) ($_POST['confirm-password'] ?? '');

if ($token === '') {
    json_response(false, 'This reset link is no longer valid. Request a new code.', [
        'redirect' => app_url('views/auth/forgot-password.php'),
    ], 403);
}
if ($password !== $confirmation) {
    json_response(false, 'Passwords do not match.', [], 422);
}

$hasUppercase = preg_match('/[A-Z]/', $password);
$hasNumber = preg_match('/\d/', $password);
$hasSpecialCharacter = preg_match('/[^A-Za-z0-9\s]/', $password);
if (strlen($password) < 8 || !$hasUppercase || !$hasNumber || !$hasSpecialCharacter) {
    json_response(false, 'Use at least 8 characters, including an uppercase letter, a number, and a special character.', [], 422);
}

try {
    $service = new PasswordResetService($conn);
    if (!$service->resetPassword($token, $password)) {
        unset($_SESSION['password_reset_token']);
        json_response(false, 'This reset session has expired or was already used. Request a new code.', [
            'redirect' => app_url('views/auth/forgot-password.php'),
        ], 403);
    }

    unset(
        $_SESSION['password_reset_email'],
        $_SESSION['password_reset_expires_at'],
        $_SESSION['password_reset_token'],
        $_SESSION['loggedin'],
        $_SESSION['user_id'],
        $_SESSION['session_version'],
        $_SESSION['email'],
        $_SESSION['contact'],
        $_SESSION['username']
    );
    session_regenerate_id(true);

    json_response(true, 'Your password has been updated. You can now sign in.', [
        'redirect' => app_url('views/auth/login.php'),
    ]);
} catch (Throwable $error) {
    error_log('[Soleform password reset] ' . $error->getMessage());
    json_response(false, 'We could not update your password right now. Please try again.', [], 500);
}

