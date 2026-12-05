<?php
require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/auth_guard.php';

function redirect_signed_in_storefront(string $destination): void
{
    if ($GLOBALS['conn'] instanceof PDO && ($user=authenticated_user($GLOBALS['conn']))) {
        enforce_customer_role($user);
        $params = $_GET; unset($params['page']);
        header('Location: ' . app_url('views/customer/' . $destination . '.php') . ($params ? '?' . http_build_query($params) : ''), true, 302);
        exit;
    }
}
