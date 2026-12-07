<?php

require_once __DIR__ . '/custom_requests.php';
require_once __DIR__ . '/ready_orders.php';

function admin_request_sections(): array
{
    return [
        'dashboard' => ['Dashboard', 'dashboard'],
        'orders' => ['Orders', 'orders'],
        'requests' => ['Reference requests', 'request'],
        'studio' => ['3D design orders', 'studio'],
        'ready' => ['Ready-to-wear orders', 'ready'],
        'returns' => ['Returns & Refunds', 'request'],
        'payments' => ['Payments', 'payments'],
        'production' => ['Production', 'production'],
        'fulfillment' => ['Fulfillment', 'fulfillment'],
        'products' => ['Products', 'products'],
        'inventory' => ['Inventory', 'ready'],
        'template_inventory' => ['3D Templates', 'templates'],
        'templates' => ['3D Templates', 'templates'],
        'reports' => ['Reports', 'reports'],
        'notifications' => ['Notifications', 'bell'],
        'audit' => ['Activity Log', 'audit'],
        'settings' => ['Settings', 'settings'],
        'accounts' => ['Staff accounts', 'staff'],
    ];
}

/** Sidebar follows the daily workflow, with store setup and administration below it. */
function admin_sidebar_groups(): array
{
    return [
        'Overview'=>['dashboard'=>null],
        'Orders'=>[
            'orders'=>['orders','requests','studio','ready','returns'],
            'payments'=>null,
        ],
        'Catalog'=>[
            'products'=>['products','templates'],
            'inventory'=>['inventory','template_inventory'],
        ],
        'Administration'=>[
            'reports'=>null,
            'settings'=>['settings','accounts','audit'],
        ],
    ];
}

function admin_sidebar_items(): array
{
    $items=[];
    foreach(admin_sidebar_groups() as $group)$items+=$group;
    return $items;
}

/** Reuse catalog screens while retaining each employee's workspace and navigation. */
function catalog_workspace_url(array $params=[]): string
{
    if(($GLOBALS['currentUser']['role']??'')==='staff')return app_url('views/staff/workspace.php').'?'.http_build_query($params);
    return admin_request_url($params);
}

function admin_request_filters(string $view): array
{
    if ($view === 'payments') return [''=>['All payment orders','1=1'],'awaiting'=>['Awaiting payment','1=1'],'verified'=>['Paid orders','1=1'],'cod'=>['Cash on delivery','1=1'],'entries'=>['Entries needing review','1=1']];
    if ($view === 'ready') {
        $filters = ['' => ['All ready-to-wear orders', '1 = 1']];
        foreach (ReadyPairOrders::STATUSES as $status => $label) $filters[$status] = [$label, $status];
        if(($GLOBALS['conn']??null) instanceof PDO&&AdminOperations::enabled($GLOBALS['conn']))$filters['stage_dispatch']=['Ready to dispatch','packing'];
        if(($GLOBALS['conn']??null) instanceof PDO&&AdminOperations::enabled($GLOBALS['conn']))foreach(['unconfirmed','confirmed','packing','shipped','pickup','completed'] as $stage)$filters['stage_'.$stage]=['Fulfillment: '.ucfirst($stage),$stage];
        return $filters;
    }
    $filters = CustomDesignRequests::ADMIN_FILTERS[$view === 'studio' ? 'requests' : $view] ?? [];
    if($view==='fulfillment')$filters['dispatch']=['Ready to dispatch',AdminDashboard::dispatchCondition($GLOBALS['conn'])];
    if ($view === 'production' && ($GLOBALS['conn']??null) instanceof PDO && AdminOperations::enabled($GLOBALS['conn'])) $filters['overdue']=['Overdue jobs',"r.status IN ('accepted','in_production','quality_check') AND EXISTS(SELECT 1 FROM admin_order_work w WHERE w.order_kind='request' AND w.order_id=r.id AND w.due_date<CURRENT_DATE())"];
    if ($view === 'studio') $filters[''][0] = 'All 3D design orders';
    if (in_array($view, ['requests', 'studio'], true)) {
        foreach (CustomDesignRequests::STATUSES as $status => $label) {
            if (!in_array($status, ['under_review','changes_requested','quoted','declined'], true)) $filters[$status] = [$label, "r.status = '$status'"];
        }
    }
    if ($view==='studio') {
        unset($filters['quoted'],$filters['declined']);
        $filters['review']=['Checkout needed',"r.status IN ('under_review','quoted','declined')"];
        if(isset($filters['accepted']))$filters['accepted'][0]='Order placed';
    }
    return $filters;
}

function admin_request_context(array $input): array
{
    $view = $input['view'] ?? '';
    $view = is_string($view) && isset(admin_request_sections()[$view]) ? $view : 'requests';
    $context = $view === 'requests' ? [] : ['view' => $view];
    if (($input['from']??'')==='orders') $context['from']='orders';
    if (in_array($view,['dashboard','orders','products','inventory','template_inventory','templates','reports','notifications','audit','settings','accounts','returns'],true)) {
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
    if(($GLOBALS['currentUser']['role']??'')==='staff')return app_url('views/staff/workspace.php').'?'.http_build_query($context+['view'=>'dashboard'],'','&',PHP_QUERY_RFC3986);
    $query = http_build_query($id > 0 ? ['request' => $id] + $context : $context, '', '&', PHP_QUERY_RFC3986);
    return request_order_url(0, true) . ($query !== '' ? '?' . $query : '');
}

function admin_section_allowed(PDO $db,int $actor,string $view): bool
{
    return isset(admin_request_sections()[$view]) && AdminAccess::allowed($db,$actor);
}

function request_login_destination(PDO $conn, int $user, mixed $draftKey): string
{
    $studio = $_SESSION['studio_submission'] ?? null;
    if (isset($_SESSION['studio_login_return']) && is_array($studio) && $studio['expires'] >= time()
        && ($studio['owner'] === null || $studio['owner'] === $user)) return app_url('views/customer/submit-design.php');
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

