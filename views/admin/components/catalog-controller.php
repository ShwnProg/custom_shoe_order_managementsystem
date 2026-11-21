<?php

$catalog = new Catalog($conn);
$catalogUrl = admin_request_url(['view' => 'products']);
$productKey = $_GET['product'] ?? '';
$productId = filter_var($productKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$isNew = $productKey === 'new';
$editing = $isNew || $productId > 0;
$productFormError = null;
$product = $productId > 0 ? ($catalog->products(true, $productId)[0] ?? null) : null;

if ($productId > 0 && !$product) {
    http_response_code(404);
    $error = 'Product not found';
} elseif ($editing && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!csrf_is_valid(is_string($csrf) ? $csrf : null)) {
        http_response_code(403);
        $productFormError = 'This form expired. Reload the page and try again.';
    } else {
        try {
            $savedId = $catalog->save($productId, $_POST, $_FILES['cover'] ?? null,(int)$currentUser['user_id']);
            request_flash($isNew ? 'Product created. You can now set stock by size.' : 'Product saved.');
            header('Location: ' . $catalogUrl . '&product=' . $savedId, true, 303);
            exit;
        } catch (DomainException $failure) {
            http_response_code(422);
            $productFormError = $failure->getMessage();
        }
    }
}

if ($editing) {
    $title = $isNew ? 'Add product' : 'Edit product';
    $inventory = $productId ? $catalog->inventory($productId) : [];
} else {
    $products = $catalog->products(true);
}

