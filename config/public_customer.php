<?php
require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/auth_guard.php';

function redirect_signed_in_storefront(string $destination): void
{
    if ($GLOBALS['conn'] instanceof PDO && authenticated_user($GLOBALS['conn'])) {
        $params = $_GET; unset($params['page']);
        header('Location: ' . app_url('views/customer/' . $destination . '.php') . ($params ? '?' . http_build_query($params) : ''), true, 302);
        exit;
    }
}
