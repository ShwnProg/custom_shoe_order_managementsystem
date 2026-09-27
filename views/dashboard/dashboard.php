<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/../customer/components/icon.php';
require_once __DIR__ . '/../customer/components/status-badge.php';

$currentUser = require_authenticated_user($conn);
$templates = require __DIR__ . '/../customer/data/templates.php';
$orders = require __DIR__ . '/../customer/data/orders.php';
$designs = require __DIR__ . '/../customer/data/designs.php';
$featuredTemplates = array_values(array_filter($templates, fn(array $template): bool => $template['featured']));
$activePage = 'templates';
$title = 'Choose Your Style';
ob_start();
?>
<main id="main-content">
    <section class="customer-hero">
        <div class="customer-container customer-hero__grid">
            <div class="customer-hero__copy">
                <p class="overline">YOUR NEXT PAIR STARTS HERE</p>
                <h1>Make it unmistakably yours.</h1>
                <p>Choose a silhouette, shape every detail, and follow your pair from first idea to final stitch.</p>
                <div class="button-row">
                    <a class="button button--dark" href="#featured-templates">Explore collection <?= customer_icon('arrow') ?></a>
                    <a class="button button--light" href="<?= htmlspecialchars(app_url('views/customer/saved.php'), ENT_QUOTES, 'UTF-8') ?>">Continue a design</a>
                </div>
                <div class="customer-hero__note">
                    <span class="account-chip__avatar"><?= htmlspecialchars(strtoupper(substr($currentUser['firstname'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
                    <p><strong>Welcome back, <?= htmlspecialchars($currentUser['firstname'], ENT_QUOTES, 'UTF-8') ?>.</strong><span>You have one design ready to continue.</span></p>
                </div>
            </div>
            <div class="customer-hero__visual">
                <span class="customer-hero__edition">FORM 01 <small>LOW / UNISEX</small></span>
                <img src="<?= htmlspecialchars(app_url($featuredTemplates[0]['image']), ENT_QUOTES, 'UTF-8') ?>" alt="Form One Low shoe">
                <div class="customer-hero__price"><span>Starting at</span><strong>&#8369;<?= number_format($featuredTemplates[0]['price']) ?></strong></div>
            </div>
        </div>
    </section>

    <section class="content-section" id="featured-templates">
        <div class="customer-container">
            <header class="section-heading section-heading--split">
                <div><p class="overline">THE SOLEFORM COLLECTION</p><h2>Choose your pair</h2><p>Order a style as shown or personalize every panel, material, and finish.</p></div>
                <a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">View full collection <?= customer_icon('arrow') ?></a>
            </header>
            <div class="template-grid template-grid--featured">
                <?php foreach ($featuredTemplates as $template) { require __DIR__ . '/../customer/components/template-card.php'; } ?>
            </div>
        </div>
    </section>

    <section class="content-section content-section--soft" id="customizer-preview">
        <div class="customer-container">
            <div class="customizer-callout">
                <div class="customizer-callout__copy">
                    <p class="overline">DESIGNED BY YOU</p>
                    <h2>Start with the shape.<br>Finish with your story.</h2>
                    <p>Build your pair step by step. Select materials, tune your palette, and add personal details before you place an order.</p>
                    <ol class="design-steps">
                        <li><span>01</span><div><strong>Choose materials</strong><small>Leather, suede, canvas, and more.</small></div></li>
                        <li><span>02</span><div><strong>Build your palette</strong><small>Color each panel independently.</small></div></li>
                        <li><span>03</span><div><strong>Add your signature</strong><small>Finish with initials and details.</small></div></li>
                    </ol>
                    <button class="button button--light" type="button" data-demo-action>Open design studio <?= customer_icon('arrow') ?></button>
                </div>
                <div class="customizer-callout__canvas">
                    <span class="customizer-callout__label">Live preview</span>
                    <img src="<?= htmlspecialchars(app_url('src/images/customer/form-one-low.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Shoe design preview">
                    <div class="swatches" aria-label="Selected palette"><span style="--swatch:#e7e0d4"></span><span style="--swatch:#77736d"></span><span style="--swatch:#282828"></span><button type="button" aria-label="Add a color"><?= customer_icon('plus') ?></button></div>
                </div>
            </div>
        </div>
    </section>

    <section class="content-section">
        <div class="customer-container overview-grid">
            <div class="overview-panel">
                <header class="panel-heading"><div><p class="overline">PICK UP WHERE YOU LEFT OFF</p><h2>Design in progress</h2></div><a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/saved.php'), ENT_QUOTES, 'UTF-8') ?>">All designs <?= customer_icon('arrow') ?></a></header>
                <?php $design = $designs[0]; ?>
                <article class="design-preview">
                    <div class="design-preview__image"><img src="<?= htmlspecialchars(app_url($design['image']), ENT_QUOTES, 'UTF-8') ?>" alt=""></div>
                    <div class="design-preview__body"><p class="overline"><?= htmlspecialchars($design['template'], ENT_QUOTES, 'UTF-8') ?></p><h3><?= htmlspecialchars($design['name'], ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars($design['updated'], ENT_QUOTES, 'UTF-8') ?></p><div class="progress-bar"><span style="width: <?= (int) $design['completion'] ?>%"></span></div><small><?= (int) $design['completion'] ?>% complete</small><button class="button button--outline button--compact" type="button" data-demo-action>Continue editing <?= customer_icon('arrow') ?></button></div>
                </article>
            </div>
            <div class="overview-panel">
                <header class="panel-heading"><div><p class="overline">CURRENT ORDER</p><h2>On its way to you</h2></div><a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/orders.php'), ENT_QUOTES, 'UTF-8') ?>">All orders <?= customer_icon('arrow') ?></a></header>
                <?php $order = $orders[0]; ?>
                <article class="compact-order">
                    <div class="compact-order__top"><div class="compact-order__image"><img src="<?= htmlspecialchars(app_url($order['image']), ENT_QUOTES, 'UTF-8') ?>" alt=""></div><div><p class="overline">ORDER <?= htmlspecialchars($order['id'], ENT_QUOTES, 'UTF-8') ?></p><h3><?= htmlspecialchars($order['template'], ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars($order['customization'][0]['value'] . ' / ' . $order['customization'][1]['value'], ENT_QUOTES, 'UTF-8') ?></p></div><?php render_status_badge($order['status']); ?></div>
                    <div class="compact-order__timeline"><span><i class="is-complete"></i>Submitted</span><span><i class="is-complete"></i>Approved</span><span><i class="is-complete"></i>Payment</span><span><i class="is-current"></i>Production</span><span><i></i>Completed</span></div>
                    <p class="compact-order__estimate"><span>Estimated delivery</span><strong><?= htmlspecialchars($order['estimate'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                </article>
            </div>
        </div>
    </section>

    <section class="quick-actions">
        <div class="customer-container quick-actions__grid">
            <div><p class="overline">QUICK ACTIONS</p><h2>What would you like to do?</h2></div>
            <a href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>"><span><?= customer_icon('plus') ?></span><div><strong>Choose another pair</strong><small>Browse the shoe collection</small></div><?= customer_icon('chevron') ?></a>
            <a href="<?= htmlspecialchars(app_url('views/customer/orders.php'), ENT_QUOTES, 'UTF-8') ?>"><span><?= customer_icon('bag') ?></span><div><strong>Track an order</strong><small>See production updates</small></div><?= customer_icon('chevron') ?></a>
            <a href="<?= htmlspecialchars(app_url('views/customer/profile.php'), ENT_QUOTES, 'UTF-8') ?>"><span><?= customer_icon('user') ?></span><div><strong>Update your profile</strong><small>Manage account details</small></div><?= customer_icon('chevron') ?></a>
        </div>
    </section>
</main>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';
