<?php
require_once __DIR__ . '/config/paths.php';

// Only these fixed implementation files can be selected by a public request.
$publicPages = [
    'home' => __DIR__ . '/views/storefront/index.php',
    'shop' => __DIR__ . '/views/storefront/shop.php',
    'product' => __DIR__ . '/views/storefront/product.php',
    'templates' => __DIR__ . '/views/storefront/templates.php',
    'customize' => __DIR__ . '/views/storefront/customize.php',
    'design-request' => __DIR__ . '/views/storefront/design-request.php',
    'saved-designs' => __DIR__ . '/views/storefront/saved-designs.php',
    'cart' => __DIR__ . '/views/storefront/cart.php',
];
$page = $_GET['page'] ?? 'home';
$isEntryPath = true;
if (isset($_SERVER['REQUEST_URI'])) {
    // PHP's built-in server can fall back to index.php for missing filenames.
    // Those filenames are not aliases for this controller.
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
    $basePath = rawurldecode(app_base_url());
    $isEntryPath = in_array($requestPath, [$basePath, $basePath . '/', $basePath . '/index.php'], true);
}

define('SOLEFORM_PUBLIC_ENTRY', true);
if (!$isEntryPath || !is_string($page) || !isset($publicPages[$page])) {
    http_response_code(404);
    require __DIR__ . '/views/storefront/not-found.php';
    exit;
}
require $publicPages[$page];
