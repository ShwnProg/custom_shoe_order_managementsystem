<?php

require_once __DIR__ . '/security.php';

function authenticated_user(PDO $conn,bool $touchActivity=true): ?array
{
    auth_session_start();
    if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id']) || !isset($_SESSION['session_version'])) {
        return null;
    }

    $statement = $conn->prepare(
        'SELECT user_id, firstname, lastname, email, contact, session_version, role FROM users WHERE user_id = :user_id LIMIT 1'
    );
    $statement->execute([':user_id' => $_SESSION['user_id']]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    $now=time();$idle=$user&&$user['role']==='admin'?1800:7200;
    $timedOut=isset($_SESSION['auth_last_seen'])&&$now-(int)$_SESSION['auth_last_seen']>$idle;
    $timedOut=$timedOut||(isset($_SESSION['auth_started'])&&$now-(int)$_SESSION['auth_started']>28800);
    $expired=$timedOut;
    if ($user&&DeliveryWorkflow::installed($conn)&&!(new AdminOperations($conn))->query('SELECT active FROM users WHERE user_id=?',[$user['user_id']])->fetchColumn())$expired=true;
    if (!$user || $expired || (int) $user['session_version'] !== (int) $_SESSION['session_version'] || ($user['role']==='admin'&&!AdminAccess::allowed($conn,(int)$user['user_id']))) {
        if ($user && $timedOut) {
            AuthSecurity::recordSession($conn, (int) $user['user_id'], (string) $user['role'], 'Session expired', ['sign_out_reason' => 'inactivity_timeout']);
        }
        session_unset();
        session_destroy();
        return null;
    }
    $_SESSION['auth_started']??=$now;
    if($touchActivity)$_SESSION['auth_last_seen']=$now;
    else $_SESSION['auth_last_seen']??=$now;
    return $user;
}

function require_authenticated_user(PDO $conn): array
{
    $user = authenticated_user($conn);
    if ($user === null) {
        header('Location: ' . app_url('views/auth/login.php'));
        exit;
    }
    return $user;
}

/** Shared account/profile pages remain available to all roles; shopping does not. */
function enforce_customer_role(?array $user, bool $json = false): void
{
    if ($user === null || ($user['role'] ?? '') === 'customer') return;
    if ($json) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success'=>false,'error'=>'Customer access required. Use a separate Customer account to shop.','message'=>'Customer access required. Use a separate Customer account to shop.']);
        exit;
    }
    header('Location: '.app_url(($user['role']??'')==='admin'?'views/admin/customization-requests.php?view=dashboard':'views/staff/workspace.php'),true,303);
    exit;
}

function require_customer_user(PDO $conn): array
{
    $user = require_authenticated_user($conn);
    enforce_customer_role($user);
    return $user;
}

