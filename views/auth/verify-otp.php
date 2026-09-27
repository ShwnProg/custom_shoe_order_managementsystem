<?php
require_once __DIR__ . '/../../config/paths.php';
require_once __DIR__ . '/../../config/security.php';
auth_session_start();

if (empty($_SESSION['password_reset_email'])) {
    header('Location: ' . app_url('views/auth/forgot-password.php'));
    exit;
}

ob_start();
$title = 'Verify Code';
$expiresAt = (string) ($_SESSION['password_reset_expires_at'] ?? '');
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--login">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <a class="auth-logo" href="<?= htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8') ?>" aria-label="Soleform home">
                <span class="auth-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span>
                <span>SOLEFORM</span>
            </a>
            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">SECURE VERIFICATION</p>
                <h2>Check your<br>inbox.</h2>
                <p>Enter the one-time code to continue securely to your password reset.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="verify-title">
            <form id="VerifyOtpForm" class="auth-form recovery-form" data-expires-at="<?= htmlspecialchars($expiresAt, ENT_QUOTES, 'UTF-8') ?>" novalidate>
                <div class="auth-heading">
                    <p class="auth-kicker">STEP 2 OF 3</p>
                    <h1 id="verify-title">Enter verification code</h1>
                    <p>If an account exists for that email, a six-digit code was sent. It expires in 10 minutes.</p>
                </div>

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="otp" id="otp-value">

                <fieldset class="otp-fieldset">
                    <legend>Six-digit verification code</legend>
                    <div class="otp-inputs" data-otp-inputs>
                        <?php for ($index = 0; $index < 6; $index++): ?>
                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                aria-label="Digit <?= $index + 1 ?> of 6" autocomplete="<?= $index === 0 ? 'one-time-code' : 'off' ?>">
                        <?php endfor; ?>
                    </div>
                </fieldset>

                <p class="recovery-status" aria-live="polite">
                    Code expires in <strong data-countdown>10:00</strong>
                </p>
                <button type="submit">Verify code <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                <p class="auth-switch">Didn’t receive it? <button class="link-button" type="button" data-resend-code>Resend code</button></p>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/auth.php';
?>

