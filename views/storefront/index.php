<?php
// Render through the stable root entry point, not this implementation URL.
if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../config/paths.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="VELTRA helps keep custom shoe orders and their details organized in one workspace.">
    <title>VELTRA: Custom Shoe Order Management System</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_url('assets/brand/veltra-symbol.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_url('assets/brand/veltra-symbol.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/landing.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script>document.documentElement.classList.add('js-enabled');</script>
</head>
<body class="landing-page">
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <nav class="landing-nav container" aria-label="Main navigation">
            <a class="landing-logo" href="#home" aria-label="VELTRA home">
                <span class="landing-logo__mark">
                    <img src="<?= htmlspecialchars(app_url('assets/brand/veltra-logo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="VELTRA" width="2026" height="327">
                </span>
            </a>

            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-menu">
                <span class="sr-only">Open navigation menu</span>
                <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
            </button>

            <div class="nav-menu" id="main-menu">
                <ul class="nav-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#about">About</a></li>
                </ul>
                <div class="nav-actions">
                    <a class="button button--text" href="<?= htmlspecialchars(app_url('views/auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Login</a>
                    <a class="button button--dark button--small" href="<?= htmlspecialchars(app_url('views/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>">Register</a>
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content">
        <section class="hero" id="home">
            <div class="hero__image" role="img" aria-label="Minimal white sneaker displayed on a clean studio surface"></div>
            <div class="container hero__grid">
                <div class="hero__copy">
                    <p class="eyebrow">CUSTOM FOOTWEAR, YOUR WAY</p>
                    <h1><span class="hero__headline-line">Designed by you.</span><span class="hero__headline-line">Made to move.</span></h1>
                    <p class="hero__intro">Choose your colors, materials, and details. Create your pair and follow its progress from design to delivery.</p>
                    <div class="button-row hero__actions">
                        <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>">Make It Yours</a>
                    </div>
                </div>

            </div>
        </section>

        <section class="features" id="features" aria-labelledby="features-title">
            <div class="container">
                <div class="section-heading features__heading">
                    <p class="eyebrow">THE DETAILS MAKE THE DIFFERENCE</p>
                    <h2 id="features-title">Your style.<br>Down to the details.</h2>
                    <p class="features__intro">Make a pair that feels like you, keep your favorite designs, and follow your order in one place.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card">
                        <div class="feature-card__top"><span class="feature-card__number">01 / PERSONALIZE</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M6 4v24M16 4v24M26 4v24"/><path d="M2 11h8M12 22h8M22 12h8"/></svg></div>
                        <h3>Made to match you.</h3>
                        <p>Choose colors, materials, and patterns for each part. See your choices come together on a matching pair in 3D.</p>
                        <div class="feature-card__detail" aria-hidden="true"><span class="feature-swatch feature-swatch--white"></span><span class="feature-swatch feature-swatch--sand"></span><span class="feature-swatch feature-swatch--gray"></span><span class="feature-swatch feature-swatch--black"></span><span>Your palette. Your pair.</span></div>
                    </article>
                    <article class="feature-card">
                        <div class="feature-card__top"><span class="feature-card__number">02 / SAVE</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M8 4h16v24l-8-6-8 6V4Z"/><path d="M12 11h8M12 15h5"/></svg></div>
                        <h3>Good ideas, kept.</h3>
                        <p>Save your designs, compare your ideas, and come back when you’re ready. Your next favorite pair starts with a little inspiration.</p>
                        <p class="feature-card__detail">Design now. Make it yours later.</p>
                    </article>
                    <article class="feature-card">
                        <div class="feature-card__top"><span class="feature-card__number">03 / FOLLOW</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="m4 9 12-5 12 5v15l-12 5-12-5V9Z"/><path d="m4 9 12 5 12-5M16 14v15M10 6.5l12 5V17"/></svg></div>
                        <h3>Your order, in view.</h3>
                        <p>Keep your pair’s details close. View your order summary and production status without losing track of what you chose.</p>
                        <p class="feature-card__detail">Every detail, in one place.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="process" id="how-it-works">
            <div class="container process__grid">
                <div class="section-heading section-heading--left">
                    <p class="eyebrow">HOW IT WORKS</p>
                    <h2>From account to workspace in three steps.</h2>
                    <p>VELTRA keeps the way in simple, so you can focus on managing custom shoe orders.</p>
                </div>
                <ol class="steps">
                    <li><span>1</span><div><h3>Create your account</h3><p>Add your profile and account details on the registration page.</p></div></li>
                    <li><span>2</span><div><h3>Sign in with email</h3><p>Use your registered email and password to access the system.</p></div></li>
                    <li><span>3</span><div><h3>Start customizing</h3><p>Customize a shoe template or your own pair. Ready-made shoe shopping is also available.</p></div></li>
                </ol>
            </div>
        </section>

        <section class="about" id="about">
            <div class="container about__grid">
                <figure class="about__visual">
                    <img src="https://images.pexels.com/photos/13524735/pexels-photo-13524735.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1200" alt="Shoemaker carefully crafting a shoe by hand at a workshop" loading="lazy">
                </figure>
                <div class="section-heading section-heading--left">
                    <p class="eyebrow">ABOUT VELTRA</p>
                    <h2>Built around the details that make each pair personal.</h2>
                    <p>VELTRA is a focused custom shoe order management system. Its purpose is simple: give custom orders and their details a clear, organized home.</p>
                    <p>With account-based access and a dedicated workspace, the system creates a practical starting point for managing made-to-order work.</p>
                </div>
            </div>
        </section>

        <section class="final-cta">
            <div class="container final-cta__inner">
                <div><p class="eyebrow">START WITH VELTRA</p><h2>Ready to take the next step?</h2><p>Create your account or sign in to continue with your custom shoe orders.</p></div>
                <div class="button-row"><a class="button button--white" href="<?= htmlspecialchars(app_url('views/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>">Register</a><a class="button button--outline" href="<?= htmlspecialchars(app_url('views/auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Login</a></div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <a class="landing-logo" href="#home" aria-label="VELTRA home"><span class="landing-logo__mark"><img src="<?= htmlspecialchars(app_url('assets/brand/veltra-logo-white.png'), ENT_QUOTES, 'UTF-8') ?>" alt="VELTRA" width="2026" height="327"></span></a>
            <p>&copy; <?= date('Y') ?> VELTRA. Custom shoe order management.</p>
            <nav aria-label="Footer navigation"><a href="#features">Features</a><a href="#how-it-works">How It Works</a><a href="#about">About</a></nav>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
    <script src="<?= htmlspecialchars(app_url('src/js/landing.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
