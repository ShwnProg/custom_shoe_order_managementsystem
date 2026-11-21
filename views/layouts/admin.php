<?php
$adminName = trim(($currentUser['firstname'] ?? '') . ' ' . ($currentUser['lastname'] ?? '')) ?: $currentUser['email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= request_escape($title) ?> | VELTRA Admin</title>
    <link rel="icon" href="<?= request_escape(app_url('assets/brand/veltra-symbol.png')) ?>">
    <?php foreach (['customer.css', 'custom-request.css', 'admin.css'] as $style): ?>
        <link rel="stylesheet" href="<?= request_escape(app_url('src/css/' . $style)) ?>">
    <?php endforeach; ?>
    <script src="<?= request_escape(app_url('src/js/admin.js')) ?>" defer></script>
</head>
<body class="customer-page admin-page">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="admin-brand">
                <a href="<?= request_escape(admin_request_url(['view' => 'dashboard'])) ?>" aria-label="VELTRA dashboard"><img src="<?= request_escape(app_url('assets/brand/veltra-logo.png')) ?>" width="154" height="25" alt="VELTRA"></a>
                <button class="admin-icon-button admin-close" type="button" data-sidebar-close aria-label="Close navigation"><?= customer_icon('x') ?></button>
            </div>
            <nav class="admin-navigation" aria-label="Admin navigation">
                <?php foreach ($sections as $key => [$label, $icon]): ?>
                    <a href="<?= request_escape(admin_request_url(['view' => $key])) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <div class="admin-overlay" data-sidebar-close aria-hidden="true"></div>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-heading">
                    <button class="admin-icon-button admin-toggle" type="button" data-sidebar-toggle aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1><?= request_escape($title) ?></h1>
                </div>
                <details class="admin-account">
                    <summary><span class="admin-account-icon"><?= customer_icon('user') ?></span><span><?= request_escape($adminName) ?></span><?= customer_icon('chevron', 'admin-account-chevron') ?></summary>
                    <div class="admin-account-actions">
                        <p class="admin-account-name"><?= request_escape($adminName) ?></p>
                        <form method="post" action="<?= request_escape(app_url('controllers/logout.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                            <button type="submit"><?= customer_icon('logout') ?>Sign Out</button>
                        </form>
                    </div>
                </details>
            </header>
            <main id="main-content" class="admin-content" tabindex="-1"><?= $content ?></main>
        </div>
    </div>
    <dialog class="admin-confirm" aria-labelledby="admin-confirm-title" aria-describedby="admin-confirm-copy">
        <h2 id="admin-confirm-title">Confirm update</h2>
        <p id="admin-confirm-copy"></p>
        <div class="admin-confirm-actions">
            <button class="request-secondary" type="button" data-confirm-cancel autofocus>Cancel</button>
            <button class="request-primary" type="button" data-confirm-apply>Confirm</button>
        </div>
    </dialog>
</body>
</html>

