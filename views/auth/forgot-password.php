<?php
require_once __DIR__ . "/../../config/paths.php";
require_once __DIR__ . "/../../config/security.php";
auth_session_start();
ob_start();
$title = "Forgot Password";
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
                <h2>Get back to<br>your workspace.</h2>
                <p>Recover access securely and continue managing your custom shoe orders.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="recovery-title">
            <form id="ForgotPasswordForm" class="auth-form recovery-form" novalidate>
                <div class="auth-heading">
                    <p class="auth-kicker">PASSWORD HELP</p>
                    <h1 id="recovery-title">Forgot your password?</h1>
                    <p>Enter the email connected to your account. We’ll send a secure six-digit code.</p>
                </div>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="field-group">
                    <label for="recovery-email">Email address</label>
                    <input type="email" id="recovery-email" name="email" placeholder="you@example.com"
                        autocomplete="email" autocapitalize="none" spellcheck="false" required>
                </div>

                <button type="submit">Send verification code <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                <p class="auth-switch">Remembered your password? <a href="login.php">Return to sign in</a></p>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . "/../layouts/auth.php";
?>
