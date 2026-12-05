<section class="profile-card" id="security" data-profile-section>
    <header><div><p class="overline"><?= customer_icon('lock') ?> PASSWORD & SECURITY</p><h2>Account password</h2><p>Choose a strong password to keep your account secure.</p></div></header>
    <?php
/**
 * View context supplied by the including page/controller.
 * @var bool $hasLocalPassword
 */
 if ($hasLocalPassword): ?>
    <form class="profile-form" method="post" action="<?= htmlspecialchars(app_url('controllers/account_process.php'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="password">
        <div class="profile-form__grid">
            <div class="profile-field profile-field--current-password"><label for="account-current-password">Current password</label><input id="account-current-password" name="current_password" type="password" autocomplete="current-password" required maxlength="72"></div>
            <div class="profile-field"><label for="account-new-password">New password</label><input id="account-new-password" aria-describedby="account-password-help" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><small id="account-password-help">Use 8–72 characters.</small></div>
            <div class="profile-field"><label for="account-confirm-password">Confirm new password</label><input id="account-confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div>
        </div>
        <p class="profile-password-note"><?= customer_icon('lock') ?> Updating your password signs you out on other devices.</p>
        <button class="button button--dark" type="submit">Update password</button>
    </form>
    <?php else: ?>
    <p>You sign in with Google. To add a password, verify your email through password recovery.</p>
    <a class="button button--outline" href="<?= htmlspecialchars(app_url('views/auth/forgot-password.php'), ENT_QUOTES, 'UTF-8') ?>">Set a password</a>
    <?php endif; ?>
</section>
