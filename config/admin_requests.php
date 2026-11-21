<?php

require_once __DIR__ . '/custom_requests.php';
require_once __DIR__ . '/ready_orders.php';

function admin_request_sections(): array
{
    return [
        'dashboard' => ['Dashboard', 'grid'],
        'requests' => ['Customization Requests', 'bag'],
        'payments' => ['Payment Verification', 'shield'],
        'production' => ['Production', 'settings'],
        'fulfillment' => ['Fulfillment', 'location'],
        'products' => ['Products', 'grid'],
    ];
}

function admin_request_context(array $input): array
{
    $view = $input['view'] ?? '';
    $view = is_string($view) && isset(admin_request_sections()[$view]) ? $view : 'requests';
    $context = $view === 'requests' ? [] : ['view' => $view];
    if ($view === 'dashboard' || $view === 'products') {
        return $context;
    }

    $status = $input['status'] ?? '';
    if (is_string($status) && $status !== '' && isset(CustomDesignRequests::ADMIN_FILTERS[$view][$status])) {
        $context['status'] = $status;
    }
    $search = $input['q'] ?? '';
    if (is_string($search) && ($search = trim(mb_substr($search, 0, 100))) !== '') {
        $context['q'] = $search;
    }
    $page = filter_var($input['p'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 10000]]);
    if ($page !== false) {
        $context['p'] = $page;
    }
    return $context;
}

function admin_request_url(array $context = [], int $id = 0): string
{
    $query = http_build_query($id > 0 ? ['request' => $id] + $context : $context, '', '&', PHP_QUERY_RFC3986);
    return request_order_url(0, true) . ($query !== '' ? '?' . $query : '');
}

function request_login_destination(PDO $conn, int $user, mixed $draftKey): string
{
    $pending = $_SESSION['admin_login_return'] ?? null;
    $checkout = $_SESSION['ready_checkout_return'] ?? null;
    $cart = $_SESSION['cart_login_return'] ?? false;
    unset($_SESSION['admin_login_return'], $_SESSION['ready_checkout_return'], $_SESSION['cart_login_return']);

    if (is_string($draftKey) && $draftKey !== '' && request_draft($draftKey)) {
        return request_form_url(['draft' => $draftKey]);
    }
    if ($checkout) {
        return ready_checkout_url($checkout['variant'], $checkout['quantity']);
    }
    if ($cart) {
        return app_url('views/customer/cart.php?from=storefront');
    }

    try {
        if ((new CustomDesignRequests($conn))->isAdmin($user)) {
            return $pending
                ? admin_request_url($pending['context'], $pending['id'])
                : admin_request_url(['view' => 'dashboard']);
        }
    } catch (PDOException $error) {
        error_log('Unable to check admin sign-in destination: ' . $error->getMessage());
    }

    return app_url('views/customer/collection.php');
}

