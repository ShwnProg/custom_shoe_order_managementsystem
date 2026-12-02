<?php
// Old bookmarks cannot complete a pending sign-in.
require __DIR__.'/../../autoload.php';
require_once __DIR__.'/../../config/admin_requests.php';
header('Cache-Control: no-store');
$user=authenticated_user($conn);
unset($_SESSION['pending_admin_auth'],$_SESSION['mfa_setup'],$_SESSION['mfa_recovery_display']);
header('Location: '.($user&&$user['role']==='admin'
    ?admin_request_url(['view'=>'settings'])
    :app_url('views/auth/login.php')),true,303);
exit;
