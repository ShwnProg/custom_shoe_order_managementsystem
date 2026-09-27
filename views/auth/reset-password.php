<?php
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../autoload.php';
auth_session_start();

$token = (string) ($_SESSION['password_reset_token'] ?? '');
$service = new PasswordResetService($conn);
if ($token === '' || !$service->tokenIsValid($token)) {
    unset($_SESSION['password_reset_token']);
    header('Location: ' . app_url('views/auth/forgot-password.php'));
    exit;
}

ob_start();
$title = 'Reset Password';
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--login">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <a class="auth-logo" href="<?= htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8') ?>" aria-label="Soleform home">
                <span class="auth-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span>
                <span>SOLEFORM</span>
            </a>
            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">ACCOUNT RECOVERY</p>
                <h2>Choose a new<br>password.</h2>
                <p>Create a secure password to protect your Soleform workspace and custom order details.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="reset-title">
            <form id="ResetPasswordForm" class="auth-form recovery-form" novalidate>
                <div class="auth-heading">
                    <p class="auth-kicker">STEP 3 OF 3</p>
                    <h1 id="reset-title">Reset your password</h1>
                    <p>Use a new password that you don’t use for another account.</p>
                </div>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="auth-fields">
                    <div class="field-group password-group">
                        <label for="password">New password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter a new password"
                                autocomplete="new-password" minlength="8" data-password-field data-strength-password
                                aria-describedby="password-strength-label password-requirements" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                                aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                        <div class="password-strength" data-password-strength>
                            <div class="password-strength__topline">
                                <div class="password-strength__bar" role="progressbar" aria-label="Password strength"
                                    aria-valuemin="0" aria-valuemax="3" aria-valuenow="0" aria-valuetext="Not entered">
                                    <span></span><span></span><span></span>
                                </div>
                                <span class="password-strength__label" id="password-strength-label" aria-live="polite" aria-atomic="true">Not entered</span>
                            </div>
                            <ul class="password-requirements" id="password-requirements" aria-label="Password requirements" hidden>
                                <li data-requirement="length"><i aria-hidden="true"></i><span>At least 8 characters</span></li>
                                <li data-requirement="uppercase"><i aria-hidden="true"></i><span>One uppercase letter</span></li>
                                <li data-requirement="number"><i aria-hidden="true"></i><span>One number</span></li>
                                <li data-requirement="special"><i aria-hidden="true"></i><span>One special character</span></li>
                            </ul>
                            <p class="password-requirements-complete" data-requirements-complete hidden>
                                <i class="fa-solid fa-check" aria-hidden="true"></i> All password requirements met
                            </p>
                        </div>
                    </div>

                    <div class="field-group password-group">
                        <label for="confirm-password">Confirm new password</label>
                        <div class="password-field">
                            <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm your new password"
                                autocomplete="new-password" minlength="8" data-password-field data-confirm-password
                                aria-describedby="confirm-password-status" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm-password"
                                aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                        </div>
                        <p class="confirm-password-status" id="confirm-password-status" data-confirm-status
                            data-empty-message="Re-enter your new password." aria-live="polite" aria-atomic="true">
                            Re-enter your new password.
                        </p>
                    </div>
                </div>

                <button type="submit">Update password <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/auth.php';
?>

