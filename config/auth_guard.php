<?php

require_once __DIR__ . '/security.php';

function authenticated_user(PDO $conn): ?array
{
    auth_session_start();
    if (empty($_SESSION['loggedin']) || empty($_SESSION['user_id']) || !isset($_SESSION['session_version'])) {
        return null;
    }

    $statement = $conn->prepare(
        'SELECT user_id, firstname, lastname, email, contact, session_version FROM users WHERE user_id = :user_id LIMIT 1'
    );
    $statement->execute([':user_id' => $_SESSION['user_id']]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user || (int) $user['session_version'] !== (int) $_SESSION['session_version']) {
        session_unset();
        session_destroy();
        return null;
    }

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

