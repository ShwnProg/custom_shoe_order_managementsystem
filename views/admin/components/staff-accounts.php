<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 */

$accountSearch = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
$accounts = (new AdminOperations($conn))->query("SELECT user_id,firstname,lastname,email,active,session_version FROM users WHERE role='staff' AND LOCATE(?,CONCAT_WS(' ',firstname,lastname,email))>0 ORDER BY active DESC,firstname LIMIT 200", [$accountSearch])->fetchAll(PDO::FETCH_ASSOC);
$staffAction = request_escape(app_url('controllers/delivery_workflow.php'));
?>
<div class="ui-stack staff-accounts-shell">
    <section class="ui-card">
        <header class="ui-card-header">
            <div>
                <h2>Create Staff account</h2>
                <p class="ui-card-subtitle">Create a dedicated team login. Customer accounts stay separate.</p>
            </div>
        </header>
        <form method="post" action="<?= $staffAction ?>" class="staff-create-form">
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <div class="staff-create-fields">
                <div class="admin-field"><label for="staff-first">First name</label><input id="staff-first" name="firstname" maxlength="50" autocomplete="off" required></div>
                <div class="admin-field"><label for="staff-last">Last name</label><input id="staff-last" name="lastname" maxlength="50" autocomplete="off" required></div>
                <div class="admin-field staff-create-wide"><label for="staff-email">Staff email</label><input id="staff-email" type="email" name="email" maxlength="200" autocomplete="off" required placeholder="staff@example.com"></div>
                <div class="admin-field"><label for="staff-password">Initial password</label><input id="staff-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="staff-password-help" required></div>
                <div class="admin-field"><label for="staff-confirm">Confirm password</label><input id="staff-confirm" type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
            </div>
            <p id="staff-password-help" class="staff-account-help">Use 8–72 characters. Share the login privately; Staff can update their password in Profile.</p>
            <div class="admin-form-actions"><button class="ui-btn--primary" name="action" value="staff_create">Create Staff account</button></div>
        </form>
    </section>

    <section class="ui-table-card" aria-label="Staff accounts">
        <div class="ui-table-card-search">
            <div class="ui-card-title-group">
                <h2>Staff accounts</h2>
                <span class="ui-count"><?= count($accounts) ?></span>
            </div>
            <div class="ui-table-card-tools">
                <form method="get" class="ui-auto-search" data-auto-search role="search" aria-label="Find Staff">
                    <input type="hidden" name="view" value="accounts">
                    <label class="sr-only" for="staff-search">Find Staff</label>
                    <div class="admin-search">
                        <?= customer_icon('search') ?>
                        <input id="staff-search" type="search" name="q" value="<?= request_escape($accountSearch) ?>" placeholder="Search name or email..." autocomplete="off">
                        <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $accountSearch === '' ? 'hidden' : '' ?>><?= customer_icon('x') ?></button>
                    </div>
                    <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
                </form>
                <?php if ($accountSearch !== ''): ?><a class="ui-btn--ghost" href="<?= request_escape(admin_request_url(['view' => 'accounts'])) ?>">Clear</a><?php endif; ?>
            </div>
        </div>

        <?php if (!$accounts): ?>
        <div class="ui-table-card-empty" role="status">
            <h2><?= $accountSearch !== '' ? 'No matching Staff accounts' : 'No Staff accounts yet' ?></h2>
            <p><?= $accountSearch !== '' ? 'No Staff match your search.' : 'Create your first team account above.' ?></p>
            <?php if ($accountSearch !== ''): ?><a class="ui-btn--secondary" href="<?= request_escape(admin_request_url(['view' => 'accounts'])) ?>">Clear search</a><?php endif; ?>
        </div>
        <?php else: ?>
        <div class="ui-table-wrap ops-table-wrap">
            <table class="ui-table ops-table">
                <thead>
                    <tr>
                        <th scope="col">Staff member</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="ui-num">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><strong><?= request_escape($account['firstname'] . ' ' . $account['lastname']) ?></strong><small><?= request_escape($account['email']) ?></small></td>
                        <td><span class="ui-badge ui-badge--<?= $account['active'] ? 'success' : 'danger' ?>"><?= $account['active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td class="ui-num">
                            <form method="post" action="<?= $staffAction ?>">
                                <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                                <input type="hidden" name="account_version" value="<?= (int) $account['session_version'] ?>">
                                <input type="hidden" name="staff_id" value="<?= (int) $account['user_id'] ?>">
                                <input type="hidden" name="account_action" value="<?= $account['active'] ? 'deactivate' : 'activate' ?>">
                                <button class="<?= $account['active'] ? 'ui-btn--danger' : 'ui-btn--secondary' ?>" name="action" value="staff_account" data-admin-confirm disabled><?= $account['active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?php if (count($accounts) === 200): ?>
        <div class="ui-table-card-footer"><span>Showing 200 matches. Refine your search to find another Staff member.</span></div>
        <?php endif; ?>
    </section>
</div>
