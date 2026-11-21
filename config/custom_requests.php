<?php

require_once __DIR__ . '/paths.php';
require_once __DIR__ . '/auth_guard.php';

function request_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function request_number(int $id): string
{
    return 'VR-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function request_order_url(int $id = 0, bool $admin = false): string
{
    return app_url($admin ? 'views/admin/customization-requests.php' : 'views/customer/orders.php')
        . ($id > 0 ? '?request=' . $id : '');
}

function request_form_url(array $params = []): string
{
    return storefront_url('design-request', $params);
}

function request_image_url(string $kind, int $id = 0, string $draft = ''): string
{
    return app_url('controllers/custom_request_image.php') . '?' . http_build_query([
        'kind' => $kind, 'request' => $id ?: null, 'draft' => $draft ?: null,
    ]);
}

function request_draft(string $key): ?array
{
    auth_session_start();
    $draft = $_SESSION['custom_request_draft'] ?? null;
    if (!$draft || !hash_equals($draft['key'], $key) || $draft['expires'] < time()
        || ($draft['owner'] !== null && $draft['owner'] !== (int) ($_SESSION['user_id'] ?? 0))) {
        return null;
    }
    return $draft;
}

function request_flash(string $message, bool $error = false): void
{
    $_SESSION['custom_request_flash'] = ['message' => $message, 'error' => $error];
}

function request_take_flash(): ?array
{
    $flash = $_SESSION['custom_request_flash'] ?? null;
    unset($_SESSION['custom_request_flash']);
    return $flash;
}

function request_money(int $cents): string
{
    return "\u{20B1}" . number_format($cents / 100, 2);
}

