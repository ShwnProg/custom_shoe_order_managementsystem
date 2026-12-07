<?php
require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../config/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Your session could not be verified. Please return and try again.');
}

auth_session_start();
$logoutUserId = (int) ($_SESSION['user_id'] ?? 0);
if ($logoutUserId > 0) {
    try {
        require_once __DIR__ . '/../autoload.php';
        if (isset($conn) && $conn instanceof PDO) {
            AuthSecurity::recordLogout($conn, $logoutUserId, 'manual');
        }
    } catch (Throwable $error) {
        error_log('Logout audit unavailable: ' . get_class($error));
    }
}
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
}

session_destroy();
header('Location: ' . app_url('views/auth/login.php'));
exit;
