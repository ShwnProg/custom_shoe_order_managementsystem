<?php
    require_once __DIR__ . "/../../config/paths.php";
    ob_start();
    $title = "Login";
?>

<main class="auth-page">
    <div class="auth-layout auth-layout--login">
        <aside class="auth-brand" aria-label="Custom shoe order management">
            <a class="auth-logo" href="<?= htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8') ?>" aria-label="Soleform home">
                <span class="auth-logo__mark"><img src="<?= htmlspecialchars(app_url('src/images/shoe-prints.svg'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span>
                <span>SOLEFORM</span>
            </a>

            <div class="auth-brand__message">
                <p class="auth-brand__eyebrow">CUSTOM SHOE ORDERS</p>
                <h2>Made to fit<br>your vision.</h2>
                <p>Manage every custom order with a workspace built for the details that make each pair yours.</p>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="login-title">
            <form id="LoginForm" class="auth-form" aria-describedby="login-intro" novalidate>
                <div class="auth-heading">
                    <p class="auth-kicker">MEMBER ACCESS</p>
                    <h1 id="login-title">Welcome back</h1>
                    <p id="login-intro">Sign in with your email to continue managing your custom shoe orders.</p>
                </div>

                <div class="auth-fields">
                    <div class="field-group">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email"
                            autocomplete="email" autocapitalize="none" spellcheck="false" required>
                    </div>

                    <div class="field-group">
                        <label for="password">Password</label>
                        <div class="password-field">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" data-password-field required
                                data-focus-placeholder="Use at least 6 characters"
                                aria-describedby="login-password-hint">
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="password-meta">
                            <p class="password-hint" id="login-password-hint">Use at least 6 characters.</p>
                            <a class="forgot-password-link" href="forgot-password.php">Forgot password?</a>
                        </div>
                    </div>
                </div>

                <button type="submit">Sign in <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>

                <p class="auth-switch">New to Soleform? <a href="register.php">Create an account</a></p>
            </form>
        </section>
    </div>
</main>

<?php
    $content = ob_get_clean();
require_once __DIR__ . "/../layouts/auth.php";
?>
