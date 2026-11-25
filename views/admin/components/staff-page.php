<?php
$staffRows = $ops->query("SELECT u.firstname,u.lastname,u.email,COALESCE(p.role_key,'full') AS capability FROM users u LEFT JOIN admin_staff_permissions p ON p.user_id=u.user_id WHERE u.role='admin' ORDER BY u.firstname,u.lastname")->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="request-panel">
    <header class="admin-section-heading"><h2>Current staff</h2><p><?= count($staffRows) ?> <?= count($staffRows)===1?'account':'accounts' ?> with admin access.</p></header>
    <div class="ops-table-wrap"><table class="ops-table">
        <caption class="sr-only">Staff accounts and assigned access levels</caption>
        <thead><tr><th scope="col">Staff member</th><th scope="col">Email</th><th scope="col">Access level</th></tr></thead>
        <tbody><?php foreach ($staffRows as $staff): ?>
            <tr><td><strong><?= request_escape(trim($staff['firstname'].' '.$staff['lastname'])) ?></strong></td><td><?= request_escape($staff['email']) ?></td><td><?= request_escape(AdminOperations::ROLES[$staff['capability']] ?? $staff['capability']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<section class="request-panel admin-form-panel">
    <h2>Assign access</h2><p>Enter an existing account email and choose its access level. Keep at least one full administrator.</p>
    <form action="<?= request_escape($actionUrl) ?>" method="post">
        <?php $settingsFields('staff'); ?>
        <div class="request-field"><label for="staff-email">Existing account email</label><input id="staff-email" name="staff_email" type="email" autocomplete="off" required></div>
        <div class="request-field"><label for="staff-role">Access level</label><select id="staff-role" name="staff_role" aria-describedby="staff-access-help"><?php foreach (AdminOperations::ROLES+['customer'=>'Customer (remove admin access)'] as $key=>$label): ?><option value="<?= $key ?>"><?= request_escape($label) ?></option><?php endforeach; ?></select><small id="staff-access-help">Selecting Customer removes this account's admin access. The account remains available to the customer.</small></div>
        <div class="admin-form-actions"><button class="request-primary" name="action" value="staff_permissions" data-admin-confirm disabled>Save staff permissions</button></div>
    </form>
</section>
