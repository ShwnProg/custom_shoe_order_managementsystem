<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 */

$catalog = new Catalog($conn);
$catalogCanPrice=AdminAccess::allowed($conn,(int)$currentUser['user_id']);
$catalogState=in_array($_GET['catalog_state']??'', ['needs_pricing','draft','archived'],true)?$_GET['catalog_state']:'';
$catalogContext=['view'=>'products'];
foreach(['q','category','pp'] as $field)if(is_string($_GET[$field]??null)&&$_GET[$field]!=='')$catalogContext[$field]=mb_substr($_GET[$field],0,100);
if($catalogState!=='')$catalogContext['catalog_state']=$catalogState;
$catalogUrl = catalog_workspace_url($catalogContext);
$productKey = $_GET['product'] ?? '';
$productId = filter_var($productKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$isNew = $productKey === 'new';
$editing = $isNew || $productId > 0;
$productFormError = null;
$variantService = new ProductVariants($conn);
$variantFormError = null;
$categoryFormError = null;
$categories = $catalog->categories();

$oversizedPost = $_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
if ($oversizedPost) {
    http_response_code(413);
    $productFormError = 'The upload is too large. Keep combined photos under 6 MB, then select your photos again.';
}

$postAction = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$variantAction = in_array($postAction, ['save_variant', 'save_variant_group', 'delete_variant', 'save_color', 'delete_color'], true);
$categoryAction = in_array($postAction, ['save_category', 'delete_category'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($postAction,['delete_product','restore_product','restore_variant'],true)) {
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            throw new DomainException('This form expired. Reload the page and try again.');
        }
        $deleteId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$deleteId) throw new DomainException('Choose a product to delete.');
        if($postAction==='restore_product'){
            $catalog->restore($deleteId,(int)$currentUser['user_id'],$_POST);
            $note='Product restored as an unpublished draft. Review its price before publishing.';
        }elseif($postAction==='restore_variant'){
            $variantService->restore($deleteId,(int)($_POST['variant_id']??0),(int)$currentUser['user_id'],$_POST);
            $note='Size restored. Its quantity and history are unchanged.';
        }else{
            $catalog->delete($deleteId, (int) $currentUser['user_id']);
            $note='Product archived from the shop. Orders, reservations, and history remain intact.';
        }
        request_flash($note);
    } catch (DomainException $failure) {
        request_flash($failure->getMessage(), true);
    } catch (Throwable $failure) {
        error_log('Product deletion failed: ' . $failure->getMessage());
        request_flash('The catalog change could not be saved. Please try again.', true);
    }
    header('Location: ' . $catalogUrl.($postAction==='restore_variant'?'&product='.$deleteId.'&panel=variants#product-variants':''), true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $categoryAction && !$oversizedPost) {
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            http_response_code(403);
            throw new DomainException('This form expired. Reload the page and try again.');
        }
        if ($postAction === 'save_category') {
            $categoryId = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($categoryId === false) throw new DomainException('Choose a valid category.');
            $catalog->saveCategory((int) $categoryId, $_POST, (int) $currentUser['user_id']);
            request_flash($categoryId > 0 ? 'Category renamed. All assigned products were updated.' : 'Category added.');
        } else {
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $reassignId = filter_var($_POST['reassign_to'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if (!$categoryId || $reassignId === false) throw new DomainException('Choose a valid category.');
            $deleted = $catalog->deleteCategory((int) $categoryId, (int) $reassignId, (int) $currentUser['user_id']);
            $msg = $deleted['reassigned'] > 0
                ? 'Category “' . $deleted['name'] . '” deleted. ' . $deleted['reassigned'] . ' ' . ($deleted['reassigned'] === 1 ? 'product was' : 'products were') . ' moved to “' . $deleted['target_name'] . '”.'
                : 'Category “' . $deleted['name'] . '” deleted.';
            request_flash($msg);
        }
        header('Location: ' . $catalogUrl, true, 303);
        exit;
    } catch (DomainException $failure) {
        $categoryFormError = $failure->getMessage();
    } catch (Throwable $failure) {
        error_log('Category update failed: ' . $failure->getMessage());
        $categoryFormError = 'Categories could not be updated. Reload and try again.';
    }
}

$product = $productId > 0 ? ($catalog->products(true, $productId)[0] ?? null) : null;

if ($productId > 0 && !$product) {
    http_response_code(404);
    $error = 'Product not found';
} elseif ($productId && $variantAction && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            throw new DomainException('This form expired. Reload before saving.');
        }
        $variantId = filter_var($_POST['variant_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($variantId === false) throw new DomainException('Choose a valid variant.');
        if ($postAction === 'save_color') {
            $colorId = filter_var($_POST['color_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$colorId) throw new DomainException('Choose a product color.');
            $variantService->saveColor($productId, $colorId, (int) $currentUser['user_id'], $_POST, $_FILES['color_photo'] ?? null);
            $removedPhoto = ($_POST['remove_color_photo'] ?? '') === '1' && (($_FILES['color_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE);
            request_flash($removedPhoto ? 'Color saved and shared photo removed.' : 'Color saved. Its photo is shared by all sizes.');
        } elseif ($postAction === 'delete_color') {
            $colorId = filter_var($_POST['color_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$colorId) throw new DomainException('Choose a product color.');
            $variantService->deleteColor($productId, $colorId, (int) $currentUser['user_id'], $_POST);
            request_flash('Color archived from the shop. Existing orders and inventory history are preserved.');
        } elseif ($postAction === 'delete_variant') {
            $variantService->delete($productId, $variantId, (int) $currentUser['user_id'], $_POST);
            request_flash('Size archived. Existing orders and inventory history are preserved.');
        } elseif ($postAction === 'save_variant_group') {
            (new CatalogSubmission($conn))->save((int) $currentUser['user_id'], 'variants', $productId, $_POST, null, $_FILES['group_photos'] ?? []);
            request_flash('Color and size variants added with their quantities.');
        } else {
            $variantService->save($productId, $variantId, (int) $currentUser['user_id'], $_POST, $_FILES['variant_photo'] ?? null);
            request_flash('Size and price saved. The shared color photo is unchanged.');
        }
        header('Location: ' . $catalogUrl . '&product=' . $productId . '&panel=variants#product-variants', true, 303);
        exit;
    } catch (DomainException $failure) {
        $variantFormError = $failure->getMessage();
    } catch (Throwable $failure) {
        error_log('Variant update failed: ' . $failure->getMessage());
        $variantFormError = 'This variant could not be saved. Reload and try again.';
    }
} elseif ($editing && $_SERVER['REQUEST_METHOD'] === 'POST' && !$oversizedPost) {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!csrf_is_valid(is_string($csrf) ? $csrf : null)) {
        http_response_code(403);
        $productFormError = 'This form expired. Reload the page and try again.';
    } else {
        try {
            $savedId = $isNew
                ? (new CatalogSubmission($conn))->save((int) $currentUser['user_id'], 'product', 0, $_POST, $_FILES['cover'] ?? null, $_FILES['group_photos'] ?? [])
                : $catalog->save($productId, $_POST, $_FILES['cover'] ?? null, (int) $currentUser['user_id']);
            request_flash($isNew
                ? (!$catalogCanPrice?'Product draft created. Admin will set the price and publish it.':(!empty($_POST['initial_enabled']) ? 'Product created with colors, sizes and quantities.' : 'Product created. Add color and size variants when you are ready.'))
                : 'Product details saved.');
            header('Location: ' . $catalogUrl . '&product=' . $savedId, true, 303);
            exit;
        } catch (DomainException $failure) {
            http_response_code(422);
            $productFormError = $failure->getMessage();
        } catch (Throwable $failure) {
            error_log('Product save failed: ' . $failure->getMessage());
            http_response_code(500);
            $productFormError = 'This product could not be saved. Reload and try again.';
        }
    }
}

if ($editing) {
    $title = $isNew ? 'Add Product' : 'Edit Product';
    $inventory = $productId ? $catalog->inventory($productId) : [];
    $variants = $productId ? $variantService->listing($productId) : [];
    $archivedVariants = $productId ? $variantService->listing($productId,true) : [];
    $variantColors = $productId ? $variantService->colors($productId) : [];
    $variantSizes = $variantService->sizes();
    $variantKey = is_string($_GET['variant'] ?? null) ? $_GET['variant'] : '';
    $variantEditing = $variantKey !== '' && $postAction !== 'delete_variant' && $postAction !== 'delete_color';
    $selectedVariant = null;
    foreach ($variants as $row) {
        if ((string) $row['id'] === $variantKey) $selectedVariant = $row;
    }
    if ($variantKey !== '' && $variantKey !== 'new' && !$selectedVariant) {
        $variantEditing = false;
        $variantFormError = 'This variant is no longer available. Choose one from the table.';
    }
} else {
    $allProducts = $catalog->products(true,0,$catalogState==='archived');
    $totalAllProducts = count($allProducts);
    $productSearch = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
    $categoryFilter = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
    $validCategoryNames = array_column($categories, 'name');
    if ($categoryFilter !== '' && !in_array($categoryFilter, $validCategoryNames, true)) {
        $categoryFilter = '';
    }
    $filteredProducts = array_values(array_filter($allProducts, static function (array $item) use ($productSearch, $categoryFilter,$catalogState): bool {
        $needsPricing=empty($item['is_active'])&&((float)$item['base_price']<=0||(float)$item['min_price']<=0);
        if($catalogState==='needs_pricing'&&!$needsPricing)return false;
        if($catalogState==='draft'&&(!empty($item['is_active'])||$needsPricing))return false;
        if ($categoryFilter !== '' && $item['category'] !== $categoryFilter) {
            return false;
        }
        if ($productSearch !== '') {
            $haystack = mb_strtolower($item['name'] . ' ' . $item['category']);
            if (mb_strpos($haystack, mb_strtolower($productSearch)) === false) {
                return false;
            }
        }
        return true;
    }));
    $totalFilteredProducts = count($filteredProducts);
    $perPage = 12;
    $totalPages = max(1, (int) ceil($totalFilteredProducts / $perPage));
    $productPage = max(1, min($totalPages, filter_var($_GET['pp'] ?? 1, FILTER_VALIDATE_INT) ?: 1));
    $products = array_slice($filteredProducts, ($productPage - 1) * $perPage, $perPage);
}
