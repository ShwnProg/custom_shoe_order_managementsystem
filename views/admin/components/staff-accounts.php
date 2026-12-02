<?php
$accountSearch=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,100)):'';
$accounts=(new AdminOperations($conn))->query("SELECT user_id,firstname,lastname,email,active,session_version FROM users WHERE role='staff' AND LOCATE(?,CONCAT_WS(' ',firstname,lastname,email))>0 ORDER BY active DESC,firstname LIMIT 200",[$accountSearch])->fetchAll(PDO::FETCH_ASSOC);
$staffAction=request_escape(app_url('controllers/delivery_workflow.php'));
?>
<div class="staff-accounts-shell">
<section class="request-panel">
    <div class="admin-section-heading"><h2>Create Staff account</h2><p>Create a dedicated login for your team. Customer accounts stay separate.</p></div>
    <form method="post" action="<?= $staffAction ?>" class="staff-create-form">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <div class="staff-create-fields">
            <div class="admin-field"><label for="staff-first">First name</label><input id="staff-first" name="firstname" maxlength="50" autocomplete="off" required></div>
            <div class="admin-field"><label for="staff-last">Last name</label><input id="staff-last" name="lastname" maxlength="50" autocomplete="off" required></div>
            <div class="admin-field staff-create-wide"><label for="staff-email">Staff email</label><input id="staff-email" type="email" name="email" maxlength="200" autocomplete="off" required placeholder="staff@example.com"></div>
            <div class="admin-field"><label for="staff-password">Initial password</label><input id="staff-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="staff-password-help" required></div>
            <div class="admin-field"><label for="staff-confirm">Confirm password</label><input id="staff-confirm" type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
        </div>
        <p id="staff-password-help" class="staff-account-help">Use 8–72 characters. Share the login privately. Staff can change their password in Profile.</p>
        <div class="admin-form-actions"><button class="request-primary" name="action" value="staff_create">Create Staff account</button></div>
    </form>
</section>
<section class="request-panel">
    <div class="admin-section-heading"><h2>Staff accounts</h2><p>Manage team access. Reassign active orders before deactivating an account.</p></div>
    <form method="get" class="admin-filters">
        <input type="hidden" name="view" value="accounts">
        <div class="admin-field"><label for="staff-search">Find Staff</label><div class="admin-search"><?= customer_icon('search') ?><input id="staff-search" type="search" name="q" value="<?= request_escape($accountSearch) ?>" placeholder="Name or email"></div></div>
        <div class="admin-filter-actions"><button class="request-primary">Search</button><?php if($accountSearch!==''): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['view'=>'accounts'])) ?>">Reset</a><?php endif; ?></div>
    </form>
    <?php if(!$accounts): ?>
    <div class="admin-empty"><h2><?= $accountSearch!==''?'No matching Staff accounts':'No Staff accounts yet' ?></h2><p><?= $accountSearch!==''?'No Staff match your search.':'Create your first team account above.' ?></p></div>
    <?php else: ?>
    <div class="ops-table-wrap staff-accounts-wrap"><table class="ops-table staff-accounts-table">
        <thead><tr><th scope="col">Staff member</th><th scope="col">Status</th><th scope="col" class="staff-accounts-action-col">Action</th></tr></thead>
        <tbody>
        <?php foreach($accounts as $account): ?>
        <tr>
            <td data-col="member"><strong><?= request_escape($account['firstname'].' '.$account['lastname']) ?></strong><small><?= request_escape($account['email']) ?></small></td>
            <td data-col="status"><span class="request-status" data-status="<?= $account['active']?'completed':'cancelled' ?>"><?= $account['active']?'Active':'Inactive' ?></span></td>
            <td data-col="action" class="staff-accounts-action-col"><form method="post" action="<?= $staffAction ?>"><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="account_version" value="<?= (int)$account['session_version'] ?>"><input type="hidden" name="staff_id" value="<?= (int)$account['user_id'] ?>"><input type="hidden" name="account_action" value="<?= $account['active']?'deactivate':'activate' ?>"><button class="request-secondary<?= $account['active']?' staff-action-deactivate':'' ?>" name="action" value="staff_account" data-admin-confirm disabled><?= $account['active']?'Deactivate':'Activate' ?></button></form></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
    <?php if(count($accounts)===200): ?><p class="staff-account-help">Showing 200 matches. Refine your search to find another Staff member.</p><?php endif; ?>
</section>
</div>
