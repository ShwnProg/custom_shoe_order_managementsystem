<?php

require_once __DIR__ . '/custom_requests.php';
require_once __DIR__ . '/ready_orders.php';

function admin_request_sections(): array
{
    return [
        'dashboard' => ['Dashboard', 'grid'],
        'requests' => ['Customization Requests', 'bag'],
        'studio' => ['3D Design Orders', 'bag'],
        'ready' => ['Ready-Made Orders', 'bag'],
        'payments' => ['Payment Verification', 'shield'],
        'production' => ['Production', 'settings'],
        'fulfillment' => ['Fulfillment', 'location'],
        'products' => ['Products', 'grid'],
        'templates' => ['Templates & Options', 'settings'],
        'reports' => ['Reports', 'grid'],
        'notifications' => ['Notifications', 'bag'],
        'audit' => ['Activity Log', 'shield'],
        'settings' => ['Settings', 'settings'],
        'staff' => ['Staff Permissions', 'user'],
    ];
}

function admin_request_filters(string $view): array
{
    if ($view === 'ready') {
        $filters = ['' => ['All ready-made orders', '1 = 1']];
        foreach (ReadyPairOrders::STATUSES as $status => $label) $filters[$status] = [$label, $status];
        if(($GLOBALS['conn']??null) instanceof PDO&&AdminOperations::enabled($GLOBALS['conn']))$filters['stage_dispatch']=['Ready to dispatch','packing'];
        if(($GLOBALS['conn']??null) instanceof PDO&&AdminOperations::enabled($GLOBALS['conn']))foreach(['unconfirmed','confirmed','packing','shipped','pickup','completed'] as $stage)$filters['stage_'.$stage]=['Fulfillment: '.ucfirst($stage),$stage];
        return $filters;
    }
    $filters = CustomDesignRequests::ADMIN_FILTERS[$view === 'studio' ? 'requests' : $view] ?? [];
    if($view==='payments'&&($GLOBALS['conn']??null) instanceof PDO&&AdminOperations::enabled($GLOBALS['conn']))$filters['entries']=['Submitted entries','1=1'];
    if($view==='fulfillment')$filters['dispatch']=['Ready to dispatch',AdminDashboard::dispatchCondition($GLOBALS['conn'])];
    if ($view === 'production' && ($GLOBALS['conn']??null) instanceof PDO && AdminOperations::enabled($GLOBALS['conn'])) $filters['overdue']=['Overdue jobs',"r.status IN ('accepted','in_production','quality_check') AND EXISTS(SELECT 1 FROM admin_order_work w WHERE w.order_kind='request' AND w.order_id=r.id AND w.due_date<CURRENT_DATE())"];
    if ($view === 'studio') $filters[''][0] = 'All 3D design orders';
    if (in_array($view, ['requests', 'studio'], true)) {
        foreach (CustomDesignRequests::STATUSES as $status => $label) {
            if (!in_array($status, ['under_review','changes_requested','quoted','declined'], true)) $filters[$status] = [$label, "r.status = '$status'"];
        }
    }
    return $filters;
}

function admin_request_context(array $input): array
{
    $view = $input['view'] ?? '';
    $view = is_string($view) && isset(admin_request_sections()[$view]) ? $view : 'requests';
    $context = $view === 'requests' ? [] : ['view' => $view];
    if (in_array($view,['dashboard','products','templates','reports','notifications','audit','settings','staff'],true)) {
        return $context;
    }

    $status = $input['status'] ?? '';
    if (is_string($status) && $status !== '' && isset(admin_request_filters($view)[$status])) {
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

function admin_section_allowed(PDO $db,int $actor,string $view): bool
{
    if(!AdminOperations::enabled($db))return true;
    $ops=new AdminOperations($db);
    return match($view){
        'dashboard','notifications'=>true,
        'settings','staff','templates','audit'=>$ops->can($actor,'full'),
        'reports','payments'=>$ops->can($actor,'payments'),
        'products'=>$ops->can($actor,'inventory'),
        'production','fulfillment'=>$ops->can($actor,'production'),
        default=>$ops->can($actor,'review')||$ops->can($actor,'payments')||$ops->can($actor,'production')
    };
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

