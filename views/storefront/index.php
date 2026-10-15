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
    <meta name="description" content="Soleform helps keep custom shoe orders and their details organized in one workspace.">
    <title>SOLEFORM | Custom Shoe Order Management</title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(app_url('src/css/landing.css'), ENT_QUOTES, 'UTF-8') ?>">
    <script>document.documentElement.classList.add('js-enabled');</script>
</head>
<body class="landing-page">
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <nav class="landing-nav container" aria-label="Main navigation">
            <a class="landing-logo" href="#home" aria-label="Soleform home">
                <span class="landing-logo__mark" aria-hidden="true">
                    <img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt="">
                </span>
                <span>SOLEFORM</span>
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
                    <p class="eyebrow">CUSTOM SHOE ORDER MANAGEMENT</p>
                    <h1><span class="hero__headline-line">Your vision.</span><span class="hero__headline-line">Your fit.</span><span class="hero__headline-line">Your Soleform.</span></h1>
                    <p class="hero__intro">Bring every custom shoe order into one focused workspace, built to keep the details that shape each pair organized and accessible.</p>
                    <div class="button-row">
                        <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>">Create an Account</a>
                        <a class="button button--light" href="#features">Explore Features</a>
                    </div>
                </div>

            </div>
        </section>

        <section class="features" id="features">
            <div class="container">
                <div class="section-heading">
                    <p class="eyebrow">WHAT SOLEFORM DOES</p>
                    <h2>A clearer place for every custom order.</h2>
                    <p>Simple tools and account access keep your custom shoe work in one organized system.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card"><span class="feature-card__number">01</span><h3>Custom order management</h3><p>Use one dedicated workspace for the custom shoe orders you manage.</p></article>
                    <article class="feature-card"><span class="feature-card__number">02</span><h3>Organized details</h3><p>Keep the information connected to each made-to-order pair easier to manage.</p></article>
                    <article class="feature-card"><span class="feature-card__number">03</span><h3>Convenient account access</h3><p>Create your profile, then return securely with your email and password.</p></article>
                </div>
            </div>
        </section>

        <section class="process" id="how-it-works">
            <div class="container process__grid">
                <div class="section-heading section-heading--left">
                    <p class="eyebrow">HOW IT WORKS</p>
                    <h2>From account to workspace in three steps.</h2>
                    <p>Soleform keeps the way in simple, so you can focus on managing custom shoe orders.</p>
                </div>
                <ol class="steps">
                    <li><span>1</span><div><h3>Create your account</h3><p>Add your profile and account details on the registration page.</p></div></li>
                    <li><span>2</span><div><h3>Sign in with email</h3><p>Use your registered email and password to access the system.</p></div></li>
                    <li><span>3</span><div><h3>Explore the collection</h3><p>Choose a style from the shop and begin your custom shoe order.</p></div></li>
                </ol>
            </div>
        </section>

        <section class="about" id="about">
            <div class="container about__grid">
                <figure class="about__visual">
                    <img src="https://images.pexels.com/photos/13524735/pexels-photo-13524735.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1200" alt="Shoemaker carefully crafting a shoe by hand at a workshop" loading="lazy">
                </figure>
                <div class="section-heading section-heading--left">
                    <p class="eyebrow">ABOUT SOLEFORM</p>
                    <h2>Built around the details that make each pair personal.</h2>
                    <p>Soleform is a focused custom shoe order management system. Its purpose is simple: give custom orders and their details a clear, organized home.</p>
                    <p>With account-based access and a dedicated workspace, the system creates a practical starting point for managing made-to-order work.</p>
                </div>
            </div>
        </section>

        <section class="final-cta">
            <div class="container final-cta__inner">
                <div><p class="eyebrow">START WITH SOLEFORM</p><h2>Ready to take the next step?</h2><p>Create your account or sign in to continue with your custom shoe orders.</p></div>
                <div class="button-row"><a class="button button--white" href="<?= htmlspecialchars(app_url('views/auth/register.php'), ENT_QUOTES, 'UTF-8') ?>">Register</a><a class="button button--outline" href="<?= htmlspecialchars(app_url('views/auth/login.php'), ENT_QUOTES, 'UTF-8') ?>">Login</a></div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <a class="landing-logo" href="#home" aria-label="Soleform home"><span class="landing-logo__mark" aria-hidden="true"><img src="<?= htmlspecialchars(app_url('src/images/soleform-mark.png'), ENT_QUOTES, 'UTF-8') ?>" alt=""></span><span>SOLEFORM</span></a>
            <p>&copy; <?= date('Y') ?> SOLEFORM. Custom shoe order management.</p>
            <nav aria-label="Footer navigation"><a href="#features">Features</a><a href="#how-it-works">How It Works</a><a href="#about">About</a></nav>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>
    <script src="<?= htmlspecialchars(app_url('src/js/landing.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
