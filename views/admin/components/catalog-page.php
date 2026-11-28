<?php if (!$editing): ?>
    <div class="admin-section-heading admin-section-heading--split">
        <div><h2>Product catalog</h2><p>Manage shop listings, prices, and stock by size.</p></div>
        <a class="request-primary" href="<?= request_escape($catalogUrl . '&product=new') ?>"><?= customer_icon('plus', 'admin-catalog-action-icon') ?>Add Product</a>
    </div>
    <?php if (!$products): ?>
        <div class="admin-empty"><h2>No products yet</h2><p>Add a product to start building the shop catalog.</p></div>
    <?php else: ?>
        <div class="admin-toolbar">
            <div class="admin-field"><label for="product-search">Search products</label><input id="product-search" type="search" placeholder="Product, category or visibility" data-admin-local-search="product-records" data-empty="product-empty" aria-describedby="product-count"></div>
            <button class="request-secondary" type="button" data-search-reset="product-search">Reset search</button>
        </div>
        <p class="admin-results-bar" id="product-count" role="status"><?= count($products) ?> records</p>
        <ul class="admin-product-list" id="product-records">
            <?php foreach ($products as $item): ?>
                <li class="admin-product-row" data-search-row>
                    <img src="<?= request_escape(app_url(Catalog::coverPath($item))) ?>" alt="" width="72" height="54">
                    <div><strong><?= request_escape($item['name']) ?></strong><small><?= request_escape($item['category']) ?></small></div>
                    <div class="admin-number"><?= request_money((int) round((float) $item['base_price'] * 100)) ?><small><?= (int) $item['total_stock'] ?> in stock</small></div>
                    <span class="request-status" data-status="<?= $item['is_active'] ? 'completed' : 'declined' ?>"><?= $item['is_active'] ? 'Published' : 'Hidden' ?></span>
                    <a class="admin-row-link" href="<?= request_escape($catalogUrl . '&product=' . $item['id']) ?>" aria-label="Edit <?= request_escape($item['name']) ?>"><?= customer_icon('edit') ?>Edit</a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="admin-empty" id="product-empty" hidden><h2>No matching products</h2><p>Try another name, category or visibility, or reset the search.</p></div>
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
                <div class="request-field"><label for="catalog-price">Price (PHP)</label><input id="catalog-price" name="price" type="number" min="0" max="99999999.99" step=".01" required value="<?= $formValue('price', $product['base_price'] ?? '') ?>"></div>
            </div>
            <div class="request-field"><label for="catalog-description">Description</label><textarea id="catalog-description" name="description" rows="4" maxlength="3000"><?= $formValue('description', $product['description'] ?? '') ?></textarea></div>
            <div class="request-field"><label for="catalog-badge">Shop badge <small>(optional)</small></label><input id="catalog-badge" name="badge" maxlength="20" value="<?= $formValue('badge', $product['badge'] ?? '') ?>"></div>
            <?php if ($product): ?><img class="admin-product-preview" width="144" height="108" src="<?= request_escape(app_url(Catalog::coverPath($product))) ?>" alt="Current cover photo"><?php endif; ?>
            <div class="request-field"><label for="catalog-cover">Cover photo</label><input id="catalog-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP, up to 2 MB.</small></div>
            <label class="admin-catalog-visibility"><input type="checkbox" name="is_active" value="1" <?= $visible ? 'checked' : '' ?>> Publish in Shop</label>
        </section>

        <section class="request-panel">
            <h2><?= $isNew ? 'First color' : 'Add a color' ?></h2>
            <div class="request-two-columns">
                <div class="request-field"><label for="catalog-color-name">Color name<?= $isNew ? '' : ' (optional)' ?></label><input id="catalog-color-name" name="color_name" maxlength="80" value="<?= $formValue('color_name') ?>" <?= $isNew ? 'required' : '' ?>></div>
                <div class="request-field"><label for="catalog-swatch">Color swatch</label><input id="catalog-swatch" name="color_swatch" type="color" value="<?= $formValue('color_swatch', '#ded8cf') ?>"></div>
            </div>
            <small>New colors are created with zero stock. Set the quantities after saving.</small>
        </section>

        <?php if ($inventory): ?>
            <section class="request-panel">
                <h2>Stock by color and size</h2>
                <?php if(AdminOperations::enabled($conn)): ?><div class="request-field"><label for="stock-reason">Reason for stock adjustment</label><textarea id="stock-reason" name="stock_reason" maxlength="1500" placeholder="Required when a stock quantity changes."></textarea></div><?php endif; ?>
                <div class="admin-inventory">
                    <?php $lastColor = null; foreach ($inventory as $variant): ?>
                        <?php if ($lastColor !== $variant['color']): ?>
                            <?php if ($lastColor !== null): ?></div><?php endif; ?>
                            <h3><?= request_escape($variant['color']) ?></h3><div class="admin-inventory-grid">
                            <?php $lastColor = $variant['color']; ?>
                        <?php endif; ?>
                        <?php $variantId = (int) $variant['id']; ?>
                        <div class="request-field">
                            <label for="stock-<?= $variantId ?>">Size <?= (int) $variant['eu_size'] ?><span class="sr-only">, <?= request_escape($variant['color']) ?></span></label>
                            <input id="stock-<?= $variantId ?>" type="number" name="stock[<?= $variantId ?>]" min="0" max="99999" required value="<?= (int) $variant['stock_quantity'] ?>">
                            <input type="hidden" name="original_stock[<?= $variantId ?>]" value="<?= (int) $variant['stock_quantity'] ?>">
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>
        <div class="admin-form-actions"><button class="request-primary" type="submit"><?= $isNew ? 'Create Product' : 'Save Product' ?></button><a class="request-secondary" href="<?= request_escape($catalogUrl) ?>">Cancel</a></div>
    </form>
<?php endif; ?>

