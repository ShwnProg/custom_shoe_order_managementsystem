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
    $expired=isset($_SESSION['auth_last_seen'])&&$now-(int)$_SESSION['auth_last_seen']>$idle;
    $expired=$expired||(isset($_SESSION['auth_started'])&&$now-(int)$_SESSION['auth_started']>28800);
    if ($user&&DeliveryWorkflow::installed($conn)&&!(new AdminOperations($conn))->query('SELECT active FROM users WHERE user_id=?',[$user['user_id']])->fetchColumn())$expired=true;
    if (!$user || $expired || (int) $user['session_version'] !== (int) $_SESSION['session_version'] || ($user['role']==='admin'&&!AdminAccess::allowed($conn,(int)$user['user_id']))) {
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

