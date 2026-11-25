<section class="profile-card" id="security" data-profile-section>
    <header><div><p class="overline">PASSWORD & SECURITY</p><h2>Account password</h2><p>Manage how you sign in to VELTRA.</p></div></header>
    <?php if ($hasLocalPassword): ?>
    <form class="profile-form" method="post" action="<?= htmlspecialchars(app_url('controllers/account_process.php'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="password">
        <div class="profile-form__grid">
            <label class="profile-field">Current password<input name="current_password" type="password" autocomplete="current-password" required maxlength="72"></label>
            <div class="profile-field"><label for="account-new-password">New password</label><input id="account-new-password" aria-describedby="account-password-help" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><small id="account-password-help">Use 8–72 characters.</small></div>
            <label class="profile-field">Confirm new password<input name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        </div>
        <button class="button button--dark" type="submit">Change Password</button>
    </form>
    <?php else: ?>
    <p>You sign in with Google. To add a password, verify your email through password recovery.</p>
    <a class="button button--outline" href="<?= htmlspecialchars(app_url('views/auth/forgot-password.php'), ENT_QUOTES, 'UTF-8') ?>">Set a password</a>
    <?php endif; ?>
</section>
