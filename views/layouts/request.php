<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= request_escape($title) ?> | VELTRA</title>
    <link rel="icon" href="<?= request_escape(app_url('assets/brand/veltra-symbol.png')) ?>">
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/customer.css?v=roboto-1')) ?>">
    <link rel="stylesheet" href="<?= request_escape(app_url('src/css/custom-request.css')) ?>">
    <?php
/**
 * View context supplied by the including page/controller.
 * @var string $content
 * @var string $title
 */
 require __DIR__ . '/components/icons.php'; ?>
    <?php require __DIR__ . '/components/image-preview.php'; ?>
</head>
<body class="customer-page">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="customer-header">
        <div class="customer-container customer-header__inner request-guest-nav">
            <a class="customer-logo" href="<?= request_escape(storefront_url()) ?>"><span class="customer-logo__mark"><img src="<?= request_escape(app_url('assets/brand/veltra-logo.png')) ?>" alt="VELTRA" width="2026" height="327"></span></a>
            <a class="request-link" href="<?= request_escape(storefront_url('shop')) ?>">Back to shop</a>
        </div>
    </header>
    <?= $content ?>
</body>
</html>

