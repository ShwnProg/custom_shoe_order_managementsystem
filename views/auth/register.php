<?php
require_once __DIR__ . "/../../config/paths.php";
ob_start();
$title = "Register";
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--register">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <a class="auth-logo" href="<?= htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8') ?>" aria-label="Soleform home">
                <span class="auth-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/shoe-prints.svg'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span>
                <span>SOLEFORM</span>
            </a>

            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">CUSTOM SHOE ORDERS</p>
                <h2>Your next pair<br>starts here.</h2>
                <p>Create an account to keep every made-to-order detail, from first sketch to final delivery, in one
                    place.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="register-title">
            <form id="RegisterForm" class="auth-form auth-form--register" aria-describedby="register-intro">
                <div class="auth-heading">
                    <p class="auth-kicker">GET STARTED</p>
                    <h1 id="register-title">Create your account</h1>
                    <p id="register-intro">Enter your details below to create your Soleform workspace.</p>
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

                    <div class="field-group form-grid__half">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="new-password" minlength="6" data-password-field
                                data-focus-placeholder="Use at least 6 characters"
                                aria-describedby="register-password-hint" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="password-hint" id="register-password-hint">Use at least 6 characters.</p>
                    </div>

                    <div class="field-group form-grid__half">
                        <label for="confirm-password">Confirm password</label>
                        <div class="password-field">
                            <input type="password" id="confirm-password" name="confirm-password" placeholder="Confirm your password"
                                autocomplete="new-password" minlength="6" data-password-field
                                data-focus-placeholder="Re-enter your password"
                                aria-describedby="register-confirm-password-hint" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm-password"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="password-hint" id="register-confirm-password-hint">Re-enter the password you chose.</p>
                    </div>
                </div>

                <button type="submit">Create account <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>

                <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
            </form>
        </section>
    </div>
</main>

<?php
$content = ob_get_clean();
require_once __DIR__ . "/../layouts/auth.php";
?>
