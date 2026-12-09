<?php
$auditScopedToStaff = isset($auditScopeActorId) && (int)$auditScopeActorId > 0;
$auditActorFilterId = $auditScopedToStaff ? (int)$auditScopeActorId : 0;
if ($auditScopedToStaff) {
    $auditRows = $ops->query(
        'SELECT a.*,u.firstname,u.lastname,u.role AS actor_role FROM admin_audit a LEFT JOIN users u ON u.user_id=a.actor_id WHERE a.actor_id=? ORDER BY a.id DESC LIMIT 200',
        [$auditActorFilterId]
    )->fetchAll(PDO::FETCH_ASSOC);
} else {
    $auditRows = $ops->query('SELECT a.*,u.firstname,u.lastname,u.role AS actor_role FROM admin_audit a LEFT JOIN users u ON u.user_id=a.actor_id ORDER BY a.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
}
$userNames = [];
$userRoles = [];
foreach ($ops->query('SELECT user_id, firstname, lastname, email, role FROM users')->fetchAll(PDO::FETCH_ASSOC) as $u) {
    $uid = (int)$u['user_id'];
    $fullName = trim(($u['firstname'] ?? '') . ' ' . ($u['lastname'] ?? ''));
    $userNames[$uid] = $fullName !== '' ? $fullName : ($auditScopedToStaff ? ('User #' . $uid) : ($u['email'] ?? ('User #' . $uid)));
    $userRoles[$uid] = strtolower((string)($u['role'] ?? ''));
}
$staffAssignedOrders = [];
if ($auditScopedToStaff) {
    foreach ($ops->query('SELECT order_kind, order_id FROM admin_order_work WHERE assignee=?', [$auditActorFilterId])->fetchAll(PDO::FETCH_ASSOC) as $assignedRow) {
        $staffAssignedOrders[$assignedRow['order_kind'] . ':' . (int)$assignedRow['order_id']] = true;
    }
}

$auditFieldLabels = [
    'fulfillment' => 'Stage',
    'status' => 'Status',
    'assignee' => 'Assigned Staff',
    'staff_id' => 'Staff account',
    'courier' => 'Courier',
    'tracking' => 'Tracking #',
    'qc_state' => 'Quality check',
    'qc_checks' => 'QC checklist',
    'qc_notes' => 'QC notes',
    'due_date' => 'Target date',
    'confirmed_at' => 'Confirmed',
    'assigned_at' => 'Assigned',
    'shipped_at' => 'Shipped',
    'delivered_at' => 'Delivered',
    'completed_at' => 'Completed',
    'cancelled_at' => 'Cancelled',
    'stock_state' => 'Stock status',
    'stock_quantity' => 'Stock qty',
    'delta' => 'Stock change',
    'amount_centavos' => 'Amount',
    'price_centavos' => 'Price',
    'base_centavos' => 'Base price',
    'customization_centavos' => 'Customization',
    'delivery_centavos' => 'Delivery fee',
    'total_centavos' => 'Total',
    'payment_method' => 'Payment method',
    'entry_kind' => 'Entry type',
    'reference' => 'Reference',
    'reason' => 'Note / reason',
    'receipt_notes' => 'Shoe condition notes',
    'internal_notes' => 'Workshop notes',
    'payment_verified' => 'Payment verified',
    'shoes_received' => 'Shoes received',
    'shoes_inspected' => 'Shoes inspected',
    'active' => 'Account active',
    'available' => 'Available',
    'role' => 'Role',
    'name' => 'Name',
    'color' => 'Color',
    'eu_size' => 'EU size',
    'email' => 'Email',
    'sign_in_method' => 'Method',
    'sign_out_reason' => 'Reason',
    'ip_address' => 'IP address',
];

$auditIgnoreKeys = ['version', 'updated_at', 'created_at', 'order_id', 'order_kind', 'id', 'session_version', 'submission_key', 'actor_id', 'reviewed_by', 'reviewed_at'];

$auditHumanLabel = static function (string $key) use ($auditFieldLabels): string {
    if (isset($auditFieldLabels[$key])) return $auditFieldLabels[$key];
    return ucfirst(str_replace('_', ' ', preg_replace('/_centavos$/', '', $key)));
};

$auditDecode = static function (?string $raw): ?array {
    if ($raw === null || trim($raw) === '') return null;
    $decoded = json_decode($raw, true);
    return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null;
};

$auditPrettyJson = static function (?string $value): string {
    if ($value === null || $value === '') return 'Not recorded';
    $decoded = json_decode($value, true);
    return json_last_error() === JSON_ERROR_NONE ? (json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: $value) : $value;
};

$auditFormatVal = static function (string $key, mixed $val) use ($userNames): string {
    if ($val === null || $val === '') return '—';
    if (is_string($val)) {
        $trimmed = trim($val);
        if (($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '{'))) {
            $nested = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($nested)) {
                $val = $nested;
            }
        }
    }
    if (is_array($val)) {
        if (!$val) return '—';
        if (array_is_list($val)) {
            $items = array_map(static fn($v) => is_scalar($v) ? ucfirst(str_replace('_', ' ', (string)$v)) : 'Item', $val);
            return implode(', ', $items);
        }
        $parts = [];
        foreach (array_slice($val, 0, 4, true) as $k => $v) {
            if ($v === null || $v === '' || is_array($v)) continue;
            $parts[] = ucfirst(str_replace('_', ' ', (string)$k)) . ': ' . (string)$v;
        }
        $more = count($val) > 4 ? ' (+' . (count($val) - 4) . ' more)' : '';
        return $parts ? implode(' · ', $parts) . $more : count($val) . ' settings';
    }
    if ($key === 'assignee' || $key === 'staff_id') {
        $uid = (int)$val;
        return $uid > 0 ? ($userNames[$uid] ?? ('Staff #' . $uid)) : 'Unassigned';
    }
    if (str_ends_with($key, '_centavos') && is_numeric($val)) {
        return request_money((int)$val);
    }
    if (in_array($key, ['payment_verified', 'shoes_received', 'shoes_inspected', 'active', 'available'], true)) {
        return ((int)$val === 1 || $val === true) ? 'Yes' : 'No';
    }
    if (str_ends_with($key, '_at') && is_string($val) && strtotime($val) !== false) {
        return date('M j, Y, g:i a', strtotime($val));
    }
    if ($key === 'due_date' && is_string($val) && strtotime($val) !== false) {
        return date('M j, Y', strtotime($val));
    }
    if ($key === 'sign_in_method') {
        $str = strtolower((string)$val);
        if ($str === 'email') return 'Email & password';
        if ($str === 'google') return 'Google';
        return ucfirst(str_replace('_', ' ', $str));
    }
    if ($key === 'sign_out_reason') {
        $str = strtolower((string)$val);
        if ($str === 'manual') return 'Manual sign-out';
        if ($str === 'inactivity_timeout') return 'Session timeout';
        return ucfirst(str_replace('_', ' ', $str));
    }
    if (in_array($key, ['fulfillment', 'status', 'qc_state', 'stock_state', 'payment_method', 'entry_kind', 'role'], true)) {
        $str = strtolower((string)$val);
        if ($str === 'cod') return 'COD';
        if ($str === 'cod_pending') return 'COD pending';
        if ($str === 'pass') return 'Passed';
        if ($str === 'fail') return 'Failed';
        if ($str === 'none') return 'None';
        return ucfirst(str_replace('_', ' ', $str));
    }
    if ($key === 'delta' && is_numeric($val)) {
        $n = (int)$val;
        return ($n > 0 ? '+' : '') . $n;
    }
    $str = (string)$val;
    return mb_strlen($str) > 120 ? mb_substr($str, 0, 117) . '…' : $str;
};

$auditCategory = static function (string $kind, string $action): array {
    $a = strtolower($action);
    $k = strtolower($kind);
    if ($k === 'session' || in_array($a, ['signed in', 'signed out', 'session expired'], true)) {
        $tone = str_contains($a, 'signed in') ? 'completed' : (str_contains($a, 'expired') ? 'under_review' : 'neutral');
        return ['sessions', 'Session', $tone];
    }
    if (str_contains($a, 'payment') || str_contains($a, 'cod') || str_contains($a, 'refund')) return ['payments', 'Payment', str_contains($a, 'reject') ? 'cancelled' : (str_contains($a, 'verify') ? 'completed' : 'under_review')];
    if (in_array($k, ['product', 'variant', 'inventory', 'template', 'template_inventory'], true) || str_contains($a, 'stock') || str_contains($a, 'variant') || str_starts_with($a, 'product_') || str_contains($a, 'template')) return ['catalog', 'Catalog', 'in_production'];
    if (in_array($k, ['staff', 'settings', 'security', 'user', 'account'], true) || str_contains($a, 'staff') || str_contains($a, 'setting') || str_contains($a, 'permission')) return ['team', 'Settings', 'quoted'];
    $tone = str_contains($a, 'complete') || str_contains($a, 'pass') ? 'completed' : (str_contains($a, 'cancel') || str_contains($a, 'fail') || str_contains($a, 'reject') ? 'cancelled' : 'in_production');
    return ['orders', 'Order', $tone];
};

$auditRecordDisplay = static function (string $kind, int $recordId, ?string $roleHint = null) use ($userRoles, $auditScopedToStaff, $staffAssignedOrders): array {
    if ($kind === 'session') {
        $role = strtolower((string)($roleHint ?: ($userRoles[$recordId] ?? '')));
        if ($role === 'staff') {
            return ['Staff session', '', $auditScopedToStaff ? null : admin_request_url(['view' => 'accounts'])];
        }
        if ($role === 'admin') {
            return ['Admin session', '', null];
        }
        return ['Account session', '', null];
    }
    if ($kind === 'request' && $recordId > 0) {
        $url = $auditScopedToStaff
            ? (!empty($staffAssignedOrders['request:' . $recordId]) ? app_url('views/staff/workspace.php?kind=request&order=' . $recordId) : null)
            : admin_request_url(['view' => 'requests'], $recordId);
        return [request_number($recordId), 'Request #' . $recordId, $url];
    }
    if ($kind === 'ready' && $recordId > 0) {
        $url = $auditScopedToStaff
            ? (!empty($staffAssignedOrders['ready:' . $recordId]) ? app_url('views/staff/workspace.php?kind=ready&order=' . $recordId) : null)
            : admin_request_url(['view' => 'ready'], $recordId);
        return [ready_order_number($recordId), 'Ready #' . $recordId, $url];
    }
    if ($kind === 'product' && $recordId > 0) {
        $url = $auditScopedToStaff
            ? app_url('views/staff/workspace.php?view=products&product=' . $recordId)
            : admin_request_url(['view' => 'products', 'product' => $recordId]);
        return ['Product #' . $recordId, '', $url];
    }
    if ($kind === 'inventory' && $recordId > 0) {
        $url = $auditScopedToStaff
            ? app_url('views/staff/workspace.php?view=inventory&variant=' . $recordId)
            : admin_request_url(['view' => 'inventory', 'variant' => $recordId]);
        return ['Inventory #' . $recordId, '', $url];
    }
    if ($kind === 'template_inventory') {
        $url = $auditScopedToStaff
            ? app_url('views/staff/workspace.php?view=template_inventory')
            : admin_request_url(['view' => 'template_inventory']);
        return ['3D stock', '', $url];
    }
    if ($kind === 'settings') {
        return ['Shop settings', '', $auditScopedToStaff ? null : admin_request_url(['view' => 'settings'])];
    }
    if ($kind === 'template') {
        $url = $auditScopedToStaff
            ? app_url('views/staff/workspace.php?view=template_inventory')
            : admin_request_url(['view' => 'templates']);
        return ['Template #' . $recordId, '', $url];
    }
    if ($kind === 'staff') {
        return ['Staff #' . $recordId, '', $auditScopedToStaff ? null : admin_request_url(['view' => 'accounts'])];
    }
    return [ucfirst($kind) . ($recordId > 0 ? ' #' . $recordId : ''), '', null];
};
?>
<section class="request-panel audit-panel">
    <header class="admin-section-heading admin-section-heading--split">
        <div>
            <h2><?= $auditScopedToStaff ? 'My activity history' : 'Activity history' ?></h2>
            <p><?= $auditScopedToStaff ? 'Latest 200 actions recorded under your account.' : 'Latest 200 recorded actions with human-readable change summaries.' ?></p>
        </div>
        <div class="dash-filter-pills" role="group" aria-label="Filter activity by category" data-audit-filters>
            <button type="button" class="dash-filter-pill is-active" data-audit-cat="all" aria-pressed="true">All</button>
            <button type="button" class="dash-filter-pill" data-audit-cat="orders" aria-pressed="false">Orders</button>
            <button type="button" class="dash-filter-pill" data-audit-cat="payments" aria-pressed="false">Payments</button>
            <button type="button" class="dash-filter-pill" data-audit-cat="catalog" aria-pressed="false">Catalog</button>
            <?php if (!$auditScopedToStaff): ?><button type="button" class="dash-filter-pill" data-audit-cat="team" aria-pressed="false">Settings</button><?php endif; ?>
            <button type="button" class="dash-filter-pill" data-audit-cat="sessions" aria-pressed="false">Sessions</button>
        </div>
    </header>
    <div class="admin-toolbar audit-toolbar">
        <div class="admin-field"><label for="audit-search">Search activity</label><div class="admin-search"><?= customer_icon('search') ?><input id="audit-search" type="search" placeholder="<?= $auditScopedToStaff ? 'Search by order #, session, or action...' : 'Search by person, order #, session, or action...' ?>" data-admin-local-search="audit-records" data-empty="audit-empty" aria-describedby="audit-count"></div></div>
        <button class="request-secondary" type="button" data-search-reset="audit-search">Reset</button>
    </div>
    <p class="admin-results-bar" id="audit-count" role="status"><?= count($auditRows) ?> records</p>
    <div class="ops-table-wrap audit-table-wrap"><table class="ops-table audit-table" id="audit-records">
        <caption class="sr-only"><?= $auditScopedToStaff ? 'Recorded actions for your staff account, newest first' : 'Recorded administrative actions, newest first' ?></caption>
        <thead><tr><th scope="col">Date</th><th scope="col">Account</th><th scope="col">Record</th><th scope="col">Action &amp; changes</th></tr></thead>
        <tbody><?php foreach ($auditRows as $event):
            $actorName = trim(($event['firstname'] ?? '') . ' ' . ($event['lastname'] ?? '')) ?: 'System / Historical';
            $actorInitials = mb_strtoupper(mb_substr(trim($event['firstname'] ?? ''), 0, 1) . mb_substr(trim($event['lastname'] ?? ''), 0, 1)) ?: 'SY';
            $beforeArr = $auditDecode($event['before_data'] ?? null);
            $afterArr = $auditDecode($event['after_data'] ?? null);
            $roleHint = is_array($afterArr) && is_string($afterArr['role'] ?? null) ? $afterArr['role'] : ($event['actor_role'] ?? null);
            [$recLabel, $recAlt, $recUrl] = $auditRecordDisplay((string)$event['order_kind'], (int)$event['order_id'], is_string($roleHint) ? $roleHint : null);
            [$catKey, $catLabel, $catTone] = $auditCategory((string)$event['order_kind'], (string)$event['action']);
            $actionTitle = ucfirst(str_replace('_', ' ', (string)$event['action']));
            $diffs = [];
            $snapshotItems = [];

            if ($beforeArr !== null && $afterArr !== null) {
                $allKeys = array_unique([...array_keys($beforeArr), ...array_keys($afterArr)]);
                foreach ($allKeys as $k) {
                    if (in_array($k, $auditIgnoreKeys, true)) continue;
                    $bRaw = $beforeArr[$k] ?? null;
                    $aRaw = $afterArr[$k] ?? null;
                    if (json_encode($bRaw) === json_encode($aRaw)) continue;
                    $bFmt = $auditFormatVal((string)$k, $bRaw);
                    $aFmt = $auditFormatVal((string)$k, $aRaw);
                    if ($bFmt === $aFmt) continue;
                    $diffs[] = ['label' => $auditHumanLabel((string)$k), 'from' => $bFmt, 'to' => $aFmt];
                }
            } elseif ($afterArr !== null || $beforeArr !== null) {
                $src = $afterArr ?? $beforeArr;
                foreach ($src as $k => $v) {
                    if (in_array($k, $auditIgnoreKeys, true)) continue;
                    $fmt = $auditFormatVal((string)$k, $v);
                    if ($fmt === '—') continue;
                    $snapshotItems[] = ['label' => $auditHumanLabel((string)$k), 'value' => $fmt];
                }
            }

            $headline = '';
            if ($diffs) {
                $first = $diffs[0];
                $headline = $first['label'] . ': ' . ($first['from'] !== '—' ? $first['from'] . ' → ' : '') . $first['to'];
                if (count($diffs) > 1) $headline .= ' (+' . (count($diffs) - 1) . ' more)';
            } elseif ($snapshotItems) {
                $previewParts = array_map(static fn($it) => $it['label'] . ': ' . $it['value'], array_slice($snapshotItems, 0, 2));
                $headline = implode(' · ', $previewParts);
            }
            $hasRaw = (trim((string)($event['before_data'] ?? '')) !== '' && trim((string)($event['before_data'] ?? '')) !== 'null')
                || (trim((string)($event['after_data'] ?? '')) !== '' && trim((string)($event['after_data'] ?? '')) !== 'null');
            $hasDetails = $diffs || $snapshotItems || $hasRaw;
            $toggleLabel = $diffs ? (count($diffs) === 1 ? '1 field changed' : count($diffs) . ' fields changed') : ($snapshotItems ? count($snapshotItems) . ' details recorded' : 'Recorded change');
        ?>
            <tr data-search-row data-audit-category="<?= request_escape($catKey) ?>">
                <td class="audit-col-date">
                    <time datetime="<?= request_escape($event['created_at']) ?>"><?= request_escape(date('M j, Y', strtotime($event['created_at']))) ?></time>
                    <small><?= request_escape(date('g:i a', strtotime($event['created_at']))) ?></small>
                </td>
                <td class="audit-col-actor">
                    <span class="audit-actor"><span class="audit-avatar" aria-hidden="true"><?= request_escape($actorInitials) ?></span><span><?= request_escape($actorName) ?></span></span>
                </td>
                <td class="audit-col-record">
                    <?php if ($recUrl): ?>
                        <a class="audit-record-link" href="<?= request_escape($recUrl) ?>"><?= request_escape($recLabel) ?></a>
                    <?php else: ?>
                        <span class="audit-record-pill"><?= request_escape($recLabel) ?></span>
                    <?php endif; ?>
                    <?php if ($recAlt): ?><small><?= request_escape($recAlt) ?></small><?php endif; ?>
                </td>
                <td class="audit-col-action">
                    <div class="audit-action-head">
                        <strong><?= request_escape($actionTitle) ?></strong>
                        <span class="request-status audit-cat-badge" data-status="<?= request_escape($catTone) ?>"><?= request_escape($catLabel) ?></span>
                    </div>
                    <?php if ($headline !== ''): ?><p class="audit-headline"><?= request_escape($headline) ?></p><?php endif; ?>
                    <?php if ($hasDetails): ?>
                    <details class="audit-details">
                        <summary><span><?= request_escape($toggleLabel) ?></span><?= customer_icon('chevron', 'order-disclosure-chevron') ?></summary>
                        <div class="audit-change-card">
                            <?php if ($diffs): ?>
                            <ul class="audit-diff-list">
                                <?php foreach ($diffs as $diff): ?>
                                <li>
                                    <span class="audit-diff-field"><?= request_escape($diff['label']) ?></span>
                                    <span class="audit-diff-values">
                                        <?php if ($diff['from'] !== '—'): ?><span class="audit-val-before"><?= request_escape($diff['from']) ?></span><span class="audit-arrow" aria-hidden="true">→</span><?php endif; ?>
                                        <span class="audit-val-after"><?= request_escape($diff['to']) ?></span>
                                    </span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                            <?php elseif ($snapshotItems): ?>
                            <dl class="audit-kv-grid">
                                <?php foreach ($snapshotItems as $item): ?>
                                <div><dt><?= request_escape($item['label']) ?></dt><dd><?= request_escape($item['value']) ?></dd></div>
                                <?php endforeach; ?>
                            </dl>
                            <?php else: ?>
                            <p class="audit-no-diff">No field value changes recorded for this action.</p>
                            <?php endif; ?>
                            <details class="audit-raw-toggle">
                                <summary>Technical snapshot</summary>
                                <div class="admin-audit-change">
                                    <?php foreach (['before_data' => 'Before', 'after_data' => 'After'] as $key => $label): ?>
                                    <div><h3><?= $label ?></h3><pre><?= request_escape($auditPrettyJson($event[$key])) ?></pre></div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </div>
                    </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="admin-empty" id="audit-empty" <?= $auditRows ? 'hidden' : '' ?>><h2>No matching activity</h2><p>Try another search or reset it to read all loaded events.</p></div>
</section>
