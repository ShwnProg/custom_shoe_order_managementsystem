<?php if (!$editing): ?>
    <?php ob_start(); ?><a class="request-primary admin-page-action" aria-label="Add Product" title="Add Product" href="<?= request_escape($catalogUrl.'&product=new') ?>"><?= customer_icon('plus') ?><span class="admin-page-action-label">Add Product</span></a><?php $pageHeaderActions=ob_get_clean(); ?>
    <?php if (!$products): ?>
        <div class="admin-empty"><h2>No products yet</h2><p>Add a product to start building the shop catalog.</p></div>
    <?php else: ?>
        <div class="admin-filters admin-toolbar">
            <div class="admin-field"><label for="product-search">Search products</label><div class="admin-search"><?= customer_icon('search') ?><input id="product-search" type="search" placeholder="Search by product or category" data-admin-local-search="product-records" data-empty="product-empty" aria-describedby="product-count"></div></div>
            <div class="admin-filter-actions"><button class="request-secondary" type="button" data-search-reset="product-search">Reset search</button></div>
        </div>
        <p class="admin-results-bar" id="product-count" role="status"><?= count($products) ?> records</p>
        <ul class="admin-product-list" id="product-records">
            <?php foreach ($products as $item): ?>
                <li class="admin-product-row" data-search-row>
                    <img src="<?= request_escape(app_url(Catalog::coverPath($item))) ?>" alt="" width="72" height="54">
                    <div><strong><?= request_escape($item['name']) ?></strong><small><?= request_escape($item['category']) ?></small></div>
                    <div class="admin-number"><?= request_money((int) round((float) $item['base_price'] * 100)) ?><small><?= (int) $item['total_stock'] ?> in stock</small></div>
                    <div class="admin-product-actions">
                        <a class="admin-row-link" href="<?= request_escape($catalogUrl . '&product=' . $item['id']) ?>" aria-label="Edit <?= request_escape($item['name']) ?>"><?= customer_icon('edit') ?>Edit</a>
                        <form method="post" action="<?= request_escape($catalogUrl) ?>">
                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                            <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="admin-product-delete" name="action" value="delete_product" data-admin-confirm data-product-name="<?= request_escape($item['name']) ?>" aria-label="Delete <?= request_escape($item['name']) ?>"><i class="system-icon fa-regular fa-trash-can" aria-hidden="true"></i>Delete</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="admin-empty" id="product-empty" hidden><h2>No matching products</h2><p>Try another product name or category, or reset the search.</p></div>
    <?php endif; ?>
<?php else:
    $formValue = static function (string $field, string $default = '') use ($productFormError): string {
        $value = $productFormError ? ($_POST[$field] ?? $default) : $default;
        return request_escape(is_string($value) ? $value : $default);
    };
    $visible = $productFormError ? ($_POST['is_active'] ?? '') === '1' : !empty($product['is_active']);
?>
    <a class="admin-back" href="<?= request_escape($catalogUrl) ?>"><?= customer_icon('arrow') ?>Back to Products</a>
    <?php if ($productFormError): ?><p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($productFormError) ?></p><noscript><p><?= request_escape($productFormError) ?></p></noscript><?php endif; ?>
    <?php if(!$isNew&&$product):
        $editorSection=($variantEditing||$variantFormError||($_GET['panel']??'')==='variants')&&!$productFormError?'variants':'details';
    ?>
    <div class="product-workspace" data-product-workspace>
        <div class="product-workspace-identity"><img src="<?= request_escape(app_url(Catalog::coverPath($product))) ?>" alt="" width="58" height="46"><div><strong><?= request_escape($product['name']) ?></strong><span><?= request_escape($product['category']) ?> · <?= count($variants) ?> variants · <?= (int)$product['total_stock'] ?> pairs available</span></div></div>
        <nav class="product-workspace-nav" aria-label="Product editor sections">
            <a href="<?= request_escape($catalogUrl.'&product='.$productId.'&panel=details') ?>" data-editor-section="details" <?= $editorSection==='details'?'aria-current="page"':'' ?>><?= customer_icon('edit') ?> Product details</a>
            <a href="<?= request_escape($catalogUrl.'&product='.$productId.'&panel=variants') ?>" data-editor-section="variants" <?= $editorSection==='variants'?'aria-current="page"':'' ?>><?= customer_icon('grid') ?> Colors &amp; sizes <span><?= count($variants) ?></span></a>
        </nav>
        <div data-editor-panel="details" <?= $editorSection!=='details'?'hidden':'' ?>>
        <p class="product-workspace-context">Update the product information and cover photo, then save your changes.</p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-catalog-form product-editor" data-product-editor <?= $isNew?'data-new-product':'' ?>>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <?php if($isNew): ?><input type="hidden" name="submission_key" value="<?= request_escape(is_string($_POST['submission_key']??null)&&preg_match('/^[a-f0-9]{32}$/D',$_POST['submission_key'])?$_POST['submission_key']:bin2hex(random_bytes(16))) ?>"><?php endif; ?>
        <section class="request-panel product-editor__panel" aria-label="Product details">
            <?php if($isNew): ob_start(); ?><a class="request-secondary admin-page-action" aria-label="<?= $isNew?'Colors & sizes':'Variants' ?>" href="<?= $isNew?'#initial-stock':'#product-variants' ?>"><?= customer_icon('grid') ?><span class="admin-page-action-label"><?= $isNew?'Colors & sizes':'Variants' ?></span></a><?php $pageHeaderActions=ob_get_clean(); endif; ?>
            <?php if($isNew): ?><div class="product-editor__grid product-editor__create"><div class="product-editor__fields"><?php require __DIR__.'/product-basics.php'; $groupMode='product';require __DIR__.'/variant-groups.php'; ?></div><?php require __DIR__.'/product-cover.php'; ?></div><?php endif; ?>
            <?php if($isNew): ?><div class="product-editor__extras product-editor__extras--visible"><?php endif; ?>
            <div class="product-editor__grid<?= $isNew?' product-editor__grid--extras':'' ?>">
                <div class="product-editor__fields">
                    <?php if(!$isNew)require __DIR__.'/product-basics.php'; ?>
                    <div class="request-field"><label for="catalog-description">Description <small>Optional</small></label><textarea id="catalog-description" name="description" rows="3" maxlength="3000" placeholder="Describe the style, fit and materials."><?= $formValue('description', $product['description'] ?? '') ?></textarea></div>
                    <div class="request-field"><label for="catalog-badge">Shop badge <small>Optional</small></label><input id="catalog-badge" name="badge" maxlength="20" placeholder="e.g. New arrival" aria-describedby="catalog-badge-help" value="<?= $formValue('badge', $product['badge'] ?? '') ?>"><small id="catalog-badge-help">A short label shown on the product card.</small></div>
                    <?php if(!$isNew): ?><label class="product-editor__visibility"><input type="checkbox" name="is_active" value="1" aria-label="Publish in Shop" aria-describedby="catalog-visibility-help" <?= $visible?'checked':'' ?>><span><strong>Publish in Shop</strong><small id="catalog-visibility-help">Customers can order when a variant has available stock.</small></span></label><?php endif; ?>
                </div>
                <?php if(!$isNew)require __DIR__.'/product-cover.php'; ?>     </div>
            <?php if($isNew): ?></div><div class="product-editor__publish"><label class="product-editor__visibility"><input type="checkbox" name="is_active" value="1" aria-label="Publish in Shop" aria-describedby="catalog-visibility-help" <?= $visible?'checked':'' ?>><span><strong>Publish in Shop</strong><small id="catalog-visibility-help">Customers can order when a variant has available stock.</small></span></label></div><?php endif; ?>
            <footer class="product-editor__footer"><p><?= customer_icon('info') ?><span><?= $isNew?'Product, color options and quantities are saved together.':'Saving product details keeps existing variant prices and stock.' ?></span></p><div><a class="request-secondary" href="<?= request_escape($catalogUrl) ?>">Cancel</a><button class="request-primary" type="submit"><?= customer_icon('check') ?><span><?= $isNew?'Create Product':'Save product details' ?></span></button></div></footer>
        </section>
    </form>
    <?php if(!$isNew&&$product): ?></div><div data-editor-panel="variants" <?= $editorSection!=='variants'?'hidden':'' ?>><?php require __DIR__.'/product-variants.php'; ?></div></div><?php endif; ?>
    <script src="<?= request_escape(app_url('src/js/admin-product-editor.js?v=5')) ?>" defer></script>
<?php endif; ?>

