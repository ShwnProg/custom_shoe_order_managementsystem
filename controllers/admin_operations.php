<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/admin_requests.php';
$wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($wantsJson) json_response(false, 'Method not allowed.', [], 405);
    http_response_code(405);
    exit;
}
$user = authenticated_user($conn);
if (!$user) {
    if ($wantsJson) json_response(false, 'Sign in again.', [], 401);
    http_response_code(401);
    exit('Sign in again.');
}
$actor = (int)$user['user_id'];
$admin = (new CustomDesignRequests($conn))->isAdmin($actor);
$kind = $_POST['order_kind'] ?? '';
$id = (int)($_POST['order_id'] ?? 0);
$action = $_POST['action'] ?? '';
if (!$admin && in_array($action, ['shop_settings', 'catalog_settings', 'template_stock_move'], true)) {
    if ($wantsJson) json_response(false, 'Administrator access required.', [], 403);
    http_response_code(403);
    exit('Administrator access required.');
}
if (!$admin && !in_array($action, ['mark_read', 'mark_unread', 'mark_all_read', 'mark_all_unread', 'delete_notification'], true)) enforce_customer_role($user, true);
$context = admin_request_context($_POST);
$url = $admin ? admin_request_url($context, $id) : ($kind === 'ready' ? ready_order_url($id) : request_order_url($id));
if ($admin && in_array($action, ['catalog_settings', 'template_stock_move'], true)) $url = admin_request_url(['view' => 'templates']) . '&template_id=' . (int)($_POST['template_id'] ?? 0) . ($action === 'template_stock_move' ? '#tpl-sec-stock' : '');
try {
    if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        if ($wantsJson) json_response(false, 'This form expired. Reload to continue.', [], 403);
        http_response_code(403);
        exit('This form expired. Reload to continue.');
    }
    if ($admin && $action === 'payment_entry') throw new DomainException('This payment form has changed. Reload and use the COD collection, external reconciliation or completed refund action.');
    if ($action === 'staff_permissions') {
        http_response_code($admin ? 410 : 403);
        exit('Staff permissions have been retired.');
    }
    if (!AdminOperations::enabled($conn)) throw new DomainException('Apply migration 020 before using operations.');
    $ops = new AdminOperations($conn);
    $settings = new AdminSettings($ops);
    $flashMsg = 'Changes saved.';
    $notificationActions = ['mark_read', 'mark_unread', 'mark_all_read', 'mark_all_unread', 'delete_notification'];
    if (in_array($action, $notificationActions, true)) {
        $notifId = (int)($_POST['notification_id'] ?? 0);
        if ($action === 'mark_read') {
            $ops->query('UPDATE admin_notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=? AND user_id=?', [$notifId, $actor]);
            $flashMsg = 'Notification marked as read.';
        } elseif ($action === 'mark_unread') {
            $ops->query('UPDATE admin_notifications SET read_at=NULL WHERE id=? AND user_id=?', [$notifId, $actor]);
            $flashMsg = 'Notification marked as unread.';
        } elseif ($action === 'mark_all_read') {
            $ops->query('UPDATE admin_notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL', [$actor]);
            $flashMsg = 'All notifications marked as read.';
        } elseif ($action === 'mark_all_unread') {
            $ops->query('UPDATE admin_notifications SET read_at=NULL WHERE user_id=? AND read_at IS NOT NULL', [$actor]);
            $flashMsg = 'All notifications marked as unread.';
        } elseif ($action === 'delete_notification') {
            $ops->query('DELETE FROM admin_notifications WHERE id=? AND user_id=?', [$notifId, $actor]);
            $flashMsg = 'Notification deleted.';
        }
        if ($wantsJson) json_response(true, $flashMsg);
        $url = $admin ? admin_request_url(['view' => 'notifications']) : ($user['role'] === 'staff' ? app_url('views/staff/workspace.php') : request_order_url());
    } elseif ($action === 'template_stock_move') {
        if (!$admin) throw new DomainException('Administrator access required.');
        (new TemplateInventory($conn))->move($actor, $_POST);
        $flashMsg = 'Template stock movement recorded. Available quantities are up to date.';
        $url = admin_request_url(['view' => 'templates']) . '&template_id=' . (int)($_POST['template_id'] ?? 0) . '#tpl-sec-stock';
    } elseif (in_array($action, ['shop_settings', 'catalog_settings'], true)) {
        if (!$admin) throw new DomainException('Administrator access required.');
        match ($action) {
            'shop_settings' => $settings->shop($actor, $_POST),
            'catalog_settings' => $settings->templates($actor, $_POST)
        };
        if ($action === 'shop_settings') unset($_SESSION['shop_settings_input']);
        $url = admin_request_url(['view' => match ($action) {
            'shop_settings' => 'settings',
            'catalog_settings' => 'templates',
            default => 'settings'
        }]);
        if ($action === 'catalog_settings') $url .= '&template_id=' . (int)($_POST['template_id'] ?? 0);
    } else {
        $ops->act((string)$kind, $id, $actor, $admin, (string)$action, $_POST, $ops->proof($_FILES['proof'] ?? null));
    }
    if ($action === 'switch_payment_method') $flashMsg = ($_POST['payment_method'] ?? '') === 'cod' ? 'Payment method changed to Cash on Delivery (COD).' : 'Payment method changed to Credit or debit card.';
    request_flash($flashMsg);
} catch (DomainException $e) {
    if ($action === 'shop_settings' && $admin) $_SESSION['shop_settings_input'] = ['actor' => $actor] + array_intersect_key($_POST, array_flip(['delivery_fee', 'contact', 'shipping_address', 'settings_version']));
    if ($wantsJson) json_response(false, $e->getMessage(), [], 422);
    $_SESSION['operation_form'] = ['action' => $action, 'id' => $id, 'values' => array_diff_key($_POST, array_flip(['csrf_token', 'submission_key', 'work_version', 'settings_version']))];
    request_flash($e->getMessage(), true);
} catch (Throwable $e) {
    error_log('Admin operation: ' . $e->getMessage());
    if ($wantsJson) json_response(false, 'The change could not be saved. Reload and try again.', [], 500);
    request_flash('The change could not be saved. Reload and try again.', true);
}
if ($action === 'switch_payment_method') $url .= '#payment-records-title';
header('Location: ' . $url, true, 303);
