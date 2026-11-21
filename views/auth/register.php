<?php
require_once __DIR__ . "/../../config/paths.php";
require_once __DIR__ . "/../../config/custom_requests.php";
$requestDraftKey = is_string($_GET['request_draft'] ?? null) ? $_GET['request_draft'] : '';
$loginUrl = app_url('views/auth/login.php');
if ($requestDraftKey !== '' && request_draft($requestDraftKey)) {
    $loginUrl .= '?request_draft=' . rawurlencode($requestDraftKey);
}
ob_start();
$title = "Register";
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--register">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <?php require __DIR__ . '/components/brand-logo.php'; ?>

            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">CUSTOM SHOE ORDERS</p>
                <h2>Your next pair<br>starts here.</h2>
                <p>Create an account to keep every made-to-order detail, from first sketch to final delivery, in one
                    place.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="register-title">
            <form id="RegisterForm" class="auth-form auth-form--register" data-login-url="<?= request_escape($loginUrl) ?>" aria-describedby="register-intro">
                <div class="auth-heading">
                    <p class="auth-kicker">GET STARTED</p>
                    <h1 id="register-title">Create your account</h1>
                    <p id="register-intro">Enter your details below to create your VELTRA workspace.</p>
                </div>

                <div class="form-grid">
                    <div class="field-group form-grid__third">
                        <label for="firstname">First name</label>
                        <input type="text" id="firstname" name="firstname" placeholder="First name"
                            autocomplete="given-name" required>
                    </div>

                    <div class="field-group form-grid__third">
                        <label for="middlename">Middle name <span>(optional)</span></label>
                        <input type="text" id="middlename" name="middlename" placeholder="Middle name"
                            autocomplete="additional-name">
                    </div>

                    <div class="field-group form-grid__third">
                        <label for="lastname">Last name</label>
                        <input type="text" id="lastname" name="lastname" placeholder="Last name"
                            autocomplete="family-name" required>
                    </div>

                    <div class="field-group form-grid__half">
                        <label for="contact">Contact number</label>
                        <input type="tel" id="contact" name="contact" placeholder="e.g. +63 912 345 6789"
                            autocomplete="tel" inputmode="tel" pattern="[0-9+() .-]{7,20}"
                            title="Enter a valid contact number using 7 to 20 digits and phone symbols." required>
                    </div>

                    <div class="field-group form-grid__half">
                        <label for="birthdate">Birthdate</label>
                        <input type="date" id="birthdate" name="birthdate" autocomplete="bday" required>
                    </div>

                    <div class="field-group form-grid__full">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" placeholder="you@example.com"
                            autocomplete="email" autocapitalize="none" spellcheck="false" required>
                    </div>

                    <div class="field-group form-grid__half password-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="new-password" minlength="8" data-password-field data-strength-password
                                aria-describedby="password-strength-label password-requirements" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="password-strength" data-password-strength>
                            <div class="password-strength__topline">
                                <div class="password-strength__bar" role="progressbar" aria-label="Password strength"
                                    aria-valuemin="0" aria-valuemax="3" aria-valuenow="0" aria-valuetext="Not entered">
                                    <span></span><span></span><span></span>
                                </div>
                                <span class="password-strength__label" id="password-strength-label"
                                    aria-live="polite" aria-atomic="true">Not entered</span>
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

                    <div class="field-group form-grid__half password-group">
                        <label for="confirm-password">Confirm password</label>
                        <div class="password-field">
                            <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm your password"
                                autocomplete="new-password" minlength="8" data-password-field data-confirm-password
                                aria-describedby="confirm-password-status" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm-password"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="confirm-password-status" id="confirm-password-status" data-confirm-status
                            data-empty-message="Re-enter the password you chose." aria-live="polite" aria-atomic="true">
                            Re-enter the password you chose.
                        </p>
                    </div>
                </div>

                <button type="submit">Create account <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>

                <p class="auth-switch">Already have an account? <a href="<?= request_escape($loginUrl) ?>">Sign in</a></p>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . "/../layouts/auth.php";
?>
