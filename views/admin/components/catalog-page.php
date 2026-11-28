<?php if (!$editing): ?>
    <div class="admin-section-heading admin-section-heading--split">
        <div><h2>Product catalog</h2><p>Manage shop listings, prices, and stock by size.</p></div>
        <a class="request-primary" href="<?= request_escape($catalogUrl . '&product=new') ?>"><?= customer_icon('plus', 'admin-catalog-action-icon') ?>Add Product</a>
    </div>
    <?php if (!$products): ?>
        <div class="admin-empty"><h2>No products yet</h2><p>Add a product to start building the shop catalog.</p></div>
    <?php else: ?>
        <div class="admin-toolbar">
            <div class="admin-field"><label for="product-search">Search products</label><input id="product-search" type="search" placeholder="Search by product or category" data-admin-local-search="product-records" data-empty="product-empty" aria-describedby="product-count"></div>
            <button class="request-secondary" type="button" data-search-reset="product-search">Reset search</button>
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
    <?php if ($productFormError): ?><p class="request-notice" role="alert"><?= request_escape($productFormError) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="admin-catalog-form">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <section class="request-panel">
            <h2>Product details</h2>
            <div class="request-field"><label for="catalog-name">Product name</label><input id="catalog-name" name="name" maxlength="120" required value="<?= $formValue('name', $product['name'] ?? '') ?>"></div>
            <div class="request-two-columns">
                <div class="request-field">
                    <label for="catalog-category">Category</label>
                    <select id="catalog-category" name="category" required>
                        <?php foreach (array_keys(Catalog::CATEGORIES) as $category): ?>
                            <option value="<?= request_escape($category) ?>" <?= $formValue('category', $product['category'] ?? '') === request_escape($category) ? 'selected' : '' ?>><?= request_escape($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="request-field"><label for="catalog-price">Default price (PHP)</label><input id="catalog-price" name="price" type="number" min="0" max="99999999.99" step=".01" required value="<?= $formValue('price', $product['base_price'] ?? '') ?>"></div>
            </div>
            <div class="request-field"><label for="catalog-description">Description</label><textarea id="catalog-description" name="description" rows="4" maxlength="3000"><?= $formValue('description', $product['description'] ?? '') ?></textarea></div>
            <div class="request-field"><label for="catalog-badge">Shop badge <small>(optional)</small></label><input id="catalog-badge" name="badge" maxlength="20" value="<?= $formValue('badge', $product['badge'] ?? '') ?>"></div>
            <?php if ($product): ?><img class="admin-product-preview" width="144" height="108" src="<?= request_escape(app_url(Catalog::coverPath($product))) ?>" alt="Current cover photo"><?php endif; ?>
            <div class="request-field"><label for="catalog-cover">Cover photo</label><input id="catalog-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP, up to 2 MB.</small></div>
            <label class="admin-catalog-visibility"><input type="checkbox" name="is_active" value="1" <?= $visible ? 'checked' : '' ?>> Publish in Shop</label>
        </section>

        <div class="admin-form-actions"><button class="request-primary" type="submit"><?= $isNew ? 'Create Product' : 'Save Product' ?></button><a class="request-secondary" href="<?= request_escape($catalogUrl) ?>">Cancel</a></div>
    </form>
    <?php if (!$isNew && $product): require __DIR__ . '/product-variants.php'; else: ?><p class="admin-setting-note">Create the product first, then add the colors, sizes, stock and photos you offer.</p><?php endif; ?>
<?php endif; ?>

