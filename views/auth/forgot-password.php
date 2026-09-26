<?php
require_once __DIR__ . "/../../config/paths.php";
ob_start();
$title = "Forgot Password";
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--login">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <a class="auth-logo" href="<?= htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8') ?>" aria-label="Soleform home">
                <span class="auth-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/shoe-prints.svg'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span>
                <span>SOLEFORM</span>
            </a>

            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">ACCOUNT RECOVERY</p>
                <h2>Get back to<br>your workspace.</h2>
                <p>Recover access securely and continue managing your custom shoe orders.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="recovery-title">
            <div class="auth-form">
                <div class="auth-heading">
                    <p class="auth-kicker">PASSWORD HELP</p>
                    <h1 id="recovery-title">Forgot your password?</h1>
                    <p>Password-reset email delivery is not configured yet. Please contact your system administrator to restore access securely.</p>
                </div>

                <div class="auth-recovery-note">
                    <strong>For your security</strong>
                    <p>Have the email address connected to your Soleform account ready when requesting assistance.</p>
                </div>

                <a class="auth-primary-link" href="login.php">Return to sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . "/../layouts/auth.php";
?>
