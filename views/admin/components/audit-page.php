<?php
$auditRows = $ops->query('SELECT a.*,u.firstname,u.lastname FROM admin_audit a LEFT JOIN users u ON u.user_id=a.actor_id ORDER BY a.id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
$auditValue = static function (?string $value): string {
    if ($value === null || $value === '') return 'Not recorded';
    $decoded = json_decode($value, true);
    return json_last_error() === JSON_ERROR_NONE ? (json_encode($decoded, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: $value) : $value;
};
?>
<section class="request-panel">
    <header class="admin-section-heading"><p>Latest 200 events. Search applies to these loaded records.</p></header>
    <div class="admin-toolbar">
        <div class="admin-field"><label for="audit-search">Search activity</label><div class="admin-search"><?= customer_icon('search') ?><input id="audit-search" type="search" placeholder="Account, record or action" data-admin-local-search="audit-records" data-empty="audit-empty" aria-describedby="audit-count"></div></div>
        <button class="request-secondary" type="button" data-search-reset="audit-search">Reset search</button>
    </div>
    <p class="admin-results-bar" id="audit-count" role="status"><?= count($auditRows) ?> records</p>
    <div class="ops-table-wrap"><table class="ops-table" id="audit-records">
        <caption class="sr-only">Recorded administrative actions, newest first</caption>
        <thead><tr><th scope="col">Date</th><th scope="col">Account</th><th scope="col">Record</th><th scope="col">Action and changes</th></tr></thead>
        <tbody><?php foreach ($auditRows as $event): ?>
            <tr data-search-row>
                <td><time datetime="<?= request_escape($event['created_at']) ?>"><?= request_escape(date('M j, Y, g:i a', strtotime($event['created_at']))) ?></time></td>
                <td><?= request_escape(trim(($event['firstname']??'').' '.($event['lastname']??'')) ?: 'Historical actor unavailable') ?></td>
                <td><?= request_escape(ucfirst($event['order_kind']).' #'.$event['order_id']) ?></td>
                <td><?= request_escape(ucfirst(str_replace('_',' ',$event['action']))) ?><details><summary>Recorded change</summary><div class="admin-audit-change"><?php foreach (['before_data'=>'Before','after_data'=>'After'] as $key=>$label): ?><div><h3><?= $label ?></h3><pre><?= request_escape($auditValue($event[$key])) ?></pre></div><?php endforeach; ?></div></details></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="admin-empty" id="audit-empty" <?= $auditRows?'hidden':'' ?>><h2>No matching activity</h2><p>Try another search or reset it to read all loaded events.</p></div>
</section>
