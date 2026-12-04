<?php

$catalog = new Catalog($conn);
$catalogUrl = admin_request_url(['view' => 'products']);
$productKey = $_GET['product'] ?? '';
$productId = filter_var($productKey, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$isNew = $productKey === 'new';
$editing = $isNew || $productId > 0;
$productFormError = null;
$variantService = new ProductVariants($conn);
$variantFormError = null;
$oversizedPost=$_SERVER['REQUEST_METHOD']==='POST'&&!$_POST&&(int)($_SERVER['CONTENT_LENGTH']??0)>0;
if($oversizedPost){http_response_code(413);$productFormError='The upload is too large. Keep combined photos under 6 MB, then select your photos again.';}
$variantAction = is_string($_POST['action'] ?? null) && in_array($_POST['action'], ['save_variant','save_variant_group','delete_variant','save_color'], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_product') {
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) throw new DomainException('This form expired. Reload the page and try again.');
        $deleteId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (!$deleteId) throw new DomainException('Choose a product to delete.');
        $catalog->delete($deleteId, (int)$currentUser['user_id']);
        request_flash('Product deleted. Existing orders and their history are preserved.');
    } catch (DomainException $failure) {
        request_flash($failure->getMessage(), true);
    } catch (Throwable $failure) {
        error_log('Product deletion failed: ' . $failure->getMessage());
        request_flash('The product could not be deleted. Please try again.', true);
    }
    header('Location: ' . $catalogUrl, true, 303);
    exit;
}
$product = $productId > 0 ? ($catalog->products(true, $productId)[0] ?? null) : null;

if ($productId > 0 && !$product) {
    http_response_code(404);
    $error = 'Product not found';
} elseif ($productId && $variantAction && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_is_valid(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)) throw new DomainException('This form expired. Reload before saving.');
        $variantId = filter_var($_POST['variant_id']??0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if ($variantId === false) throw new DomainException('Choose a valid variant.');
        if ($_POST['action'] === 'save_color') {
            $colorId=filter_var($_POST['color_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if(!$colorId)throw new DomainException('Choose a product color.');
            $variantService->saveColor($productId,$colorId,(int)$currentUser['user_id'],$_POST,$_FILES['color_photo']??null);
            request_flash('Color saved. Its photo is shared by all sizes.');
        } elseif ($_POST['action'] === 'delete_variant') {
            $variantService->delete($productId,$variantId,(int)$currentUser['user_id'],$_POST);
            request_flash('Size removed. Existing order history is preserved.');
        } elseif($_POST['action']==='save_variant_group'){
            (new CatalogSubmission($conn))->save((int)$currentUser['user_id'],'variants',$productId,$_POST,null,$_FILES['group_photos']??[]);
            request_flash('Color and size variants added with their quantities.');
        } else {
            $variantService->save($productId,$variantId,(int)$currentUser['user_id'],$_POST,$_FILES['variant_photo']??null);
            request_flash('Size and price saved. The shared color photo is unchanged.');
        }
        header('Location: '.$catalogUrl.'&product='.$productId.'&panel=variants#product-variants',true,303); exit;
    } catch (DomainException $failure) { $variantFormError = $failure->getMessage(); }
    catch (Throwable $failure) { error_log('Variant update failed: '.$failure->getMessage()); $variantFormError='This variant could not be saved. Reload and try again.'; }
} elseif ($editing && $_SERVER['REQUEST_METHOD'] === 'POST' && !$oversizedPost) {
    $csrf = $_POST['csrf_token'] ?? null;
    if (!csrf_is_valid(is_string($csrf) ? $csrf : null)) {
        http_response_code(403);
        $productFormError = 'This form expired. Reload the page and try again.';
    } else {
        try {
            $savedId = $isNew?(new CatalogSubmission($conn))->save((int)$currentUser['user_id'],'product',0,$_POST,$_FILES['cover']??null,$_FILES['group_photos']??[]):$catalog->save($productId, $_POST, $_FILES['cover'] ?? null,(int)$currentUser['user_id']);
            request_flash($isNew ? (!empty($_POST['initial_enabled'])?'Product created with colors, sizes and quantities.':'Product created. Add color and size variants when you are ready.') : 'Product saved.');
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
    $variants = $productId ? $variantService->listing($productId) : [];
    $variantColors = $productId ? $variantService->colors($productId) : [];
    $variantSizes = $variantService->sizes();
    $variantKey = is_string($_GET['variant']??null) ? $_GET['variant'] : '';
    $variantEditing = $variantKey !== '' && ($_POST['action']??'') !== 'delete_variant';
    $selectedVariant = null;
    foreach ($variants as $row) if ((string)$row['id'] === $variantKey) $selectedVariant = $row;
    if ($variantKey !== '' && $variantKey !== 'new' && !$selectedVariant) { $variantEditing=false; $variantFormError='This variant is no longer available. Choose one from the table.'; }
} else {
    $products = $catalog->products(true);
}

