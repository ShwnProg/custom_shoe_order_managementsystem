<?php
require_once __DIR__ . "/../../config/paths.php";
require_once __DIR__ . "/../../config/security.php";
require_once __DIR__ . "/../../config/google.php";
require_once __DIR__ . "/../../config/custom_requests.php";
ob_start();
$title = "Login";
$googleClientId = google_client_id();
$googleCsrfToken = csrf_token();
$requestDraftKey = is_string($_GET['request_draft'] ?? null) ? $_GET['request_draft'] : '';
$hasRequestDraft = $requestDraftKey !== '' && request_draft($requestDraftKey);
$registerUrl = app_url('views/auth/register.php')
    . ($hasRequestDraft ? '?request_draft=' . rawurlencode($requestDraftKey) : '');
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--login">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <?php require __DIR__ . '/components/brand-logo.php'; ?>

            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">CUSTOM SHOE ORDERS</p>
                <h2>Made to fit<br>your vision.</h2>
                <p>Manage every custom order with a workspace built for the details that make each pair yours.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="login-title">
            <form id="LoginForm" class="auth-form" aria-describedby="login-intro" novalidate>
                <input type="hidden" name="csrf_token" value="<?= request_escape($googleCsrfToken) ?>">
                <?php if ($hasRequestDraft): ?><input type="hidden" name="request_draft" value="<?= request_escape($requestDraftKey) ?>"><?php endif; ?>
                <div class="auth-heading">
                    <p class="auth-kicker">MEMBER ACCESS</p>
                    <h1 id="login-title">Welcome back</h1>
                    <p id="login-intro">Sign in with your email to continue managing your custom shoe orders.</p>
                </div>

                <div class="auth-fields">
                    <div class="field-group">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" autocomplete="email"
                            autocapitalize="none" spellcheck="false" required>
                    </div>

                    <div class="field-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" data-password-field required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="password-meta">
                            <a class="forgot-password-link" href="forgot-password.php">Forgot password?</a>
                        </div>
                    </div>
                </div>

                <button type="submit">Sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>

                <div class="auth-divider" role="separator" aria-label="or"><span>OR</span></div>

                <button class="google-sign-in" type="button" data-google-sign-in
                    data-client-id="<?= htmlspecialchars($googleClientId, ENT_QUOTES, 'UTF-8') ?>"
                    data-csrf-token="<?= htmlspecialchars($googleCsrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    data-redirect-uri="<?= htmlspecialchars(google_redirect_uri(), ENT_QUOTES, 'UTF-8') ?>">
                    <svg class="google-sign-in__icon" viewBox="0 0 18 18" aria-hidden="true">
                        <path fill="#4285F4"
                            d="M17.64 9.205c0-.639-.057-1.252-.164-1.841H9v3.481h4.844a4.14 4.14 0 0 1-1.797 2.715v2.259h2.909c1.703-1.568 2.684-3.878 2.684-6.614Z" />
                        <path fill="#34A853"
                            d="M9 18c2.43 0 4.468-.806 5.956-2.181l-2.909-2.259c-.806.54-1.835.859-3.047.859-2.344 0-4.328-1.585-5.037-3.714H.956v2.332A9 9 0 0 0 9 18Z" />
                        <path fill="#FBBC05"
                            d="M3.963 10.705A5.414 5.414 0 0 1 3.682 9c0-.592.102-1.168.281-1.705V4.963H.956A9 9 0 0 0 0 9c0 1.452.347 2.827.956 4.037l3.007-2.332Z" />
                        <path fill="#EA4335"
                            d="M9 3.58c1.321 0 2.507.454 3.441 1.346l2.581-2.581C13.464.892 11.426 0 9 0A9 9 0 0 0 .956 4.963l3.007 2.332C4.672 5.166 6.656 3.58 9 3.58Z" />
                    </svg>
                    <span data-google-button-label>Continue with Google</span>
                </button>

                <p class="auth-switch">New to VELTRA? <a href="<?= request_escape($registerUrl) ?>">Create an account</a></p>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();

require_once __DIR__ . "/../layouts/auth.php";
?>
