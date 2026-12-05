<?php
/**
 * View context supplied by the including page/controller.
 * @var bool $catalogCanPrice
 * @var string $catalogState
 * @var string $catalogUrl
 * @var array $categories
 * @var string $categoryFilter
 * @var bool $editing
 * @var bool $isNew
 * @var array $product
 * @var int $productId
 * @var int $productPage
 * @var string $productSearch
 * @var array $products
 * @var int $totalAllProducts
 * @var int $totalFilteredProducts
 * @var int $totalPages
 * @var bool $variantEditing
 * @var array $variants
 */
if (!$editing):
    $productListLink = static function (array $extra = []) use ($productSearch, $categoryFilter, $productPage,$catalogState): string {
        $params = ['view' => 'products'];if($catalogState!=='')$params['catalog_state']=$catalogState;
        $q = array_key_exists('q', $extra) ? $extra['q'] : $productSearch;
        $cat = array_key_exists('category', $extra) ? $extra['category'] : $categoryFilter;
        $pp = array_key_exists('pp', $extra) ? $extra['pp'] : $productPage;
        if ($q !== '') $params['q'] = $q;
        if ($cat !== '') $params['category'] = $cat;
        if ((int) $pp > 1) $params['pp'] = (int) $pp;
        return catalog_workspace_url($params);
    };
    $hasActiveFilters = $productSearch !== '' || $categoryFilter !== '' || $catalogState!=='';
    ob_start();
?>
    <?php if($catalogCanPrice): ?><button type="button" class="ui-btn--secondary admin-page-action" data-open-category-modal aria-label="Manage Categories">
        <?= customer_icon('grid') ?><span class="admin-page-action-label">Categories</span>
    </button><?php endif; ?>
    <a class="ui-btn--primary admin-page-action" aria-label="Add Product" title="Add Product" href="<?= request_escape($catalogUrl . '&product=new') ?>">
        <?= customer_icon('plus') ?><span class="admin-page-action-label">Add Product</span>
    </a>
<?php $pageHeaderActions = ob_get_clean(); ?>

    <?php if ($categoryFormError): ?>
        <p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($categoryFormError) ?></p>
        <noscript><p class="request-notice"><?= request_escape($categoryFormError) ?></p></noscript>
    <?php endif; ?>

    <?php if ($totalAllProducts === 0 && $catalogState===''): ?>
        <div class="ui-empty-card">
            <h2>No products yet</h2>
            <p>Add your first product with its colors, sizes, photos, and opening stock to start building the shop catalog.</p>
            <a class="ui-btn--primary" href="<?= request_escape($catalogUrl . '&product=new') ?>"><?= customer_icon('plus') ?><span>Add Product</span></a>
        </div>
    <?php else: ?>
        <section class="ui-table-card" aria-label="Products catalog">
            <form method="get" action="<?= request_escape(strtok($catalogUrl,'?')) ?>" class="ui-table-card-search product-list-toolbar" data-product-filter-form>
                <input type="hidden" name="view" value="products">
                <div class="product-list-filters">
                    <div class="admin-search">
                        <label class="sr-only" for="product-search">Search products</label>
                        <?= customer_icon('search') ?>
                        <input id="product-search" name="q" type="search" value="<?= request_escape($productSearch) ?>" placeholder="Search by product name or category..." autocomplete="off">
                    </div>
                    <div class="product-category-filter">
                        <label class="sr-only" for="product-category-filter">Filter by category</label>
                        <select id="product-category-filter" name="category" aria-label="Filter by category">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $catRow): ?>
                                <option value="<?= request_escape($catRow['name']) ?>" <?= $categoryFilter === $catRow['name'] ? 'selected' : '' ?>><?= request_escape($catRow['name']) ?> (<?= (int) $catRow['product_count'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="product-category-filter"><label class="sr-only" for="catalog-state">Product status</label><select id="catalog-state" name="catalog_state" aria-label="Product status">
                    <?php foreach([''=>'All current products','needs_pricing'=>'Needs pricing','draft'=>'Priced drafts','archived'=>'Archived'] as $value=>$label): ?><option value="<?= $value ?>" <?= $catalogState===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?>
                    </select></div><button type="submit" class="ui-btn--secondary">Filter</button>
                    <?php if ($hasActiveFilters): ?>
                        <a class="ui-btn--ghost" href="<?= request_escape(catalog_workspace_url(['view'=>'products'])) ?>">Reset</a>
                    <?php endif; ?>
                </div>
                <p class="ui-table-card-meta" id="product-count" role="status">
                    <strong><?= $totalFilteredProducts ?></strong> <?= $totalFilteredProducts === 1 ? 'product' : 'products' ?><?= $hasActiveFilters ? ' matching' : '' ?>
                </p>
            </form>

            <?php if (!$products): ?>
                <div class="ui-table-card-empty" id="product-empty">
                    <h2>No matching products</h2>
                    <p>No products match these filters.</p>
                    <a class="ui-btn--secondary" href="<?= request_escape(catalog_workspace_url(['view'=>'products'])) ?>">Reset filters</a>
                </div>
            <?php else: ?>
                <div class="admin-product-list ui-table-wrap ops-table-wrap">
                    <table class="ui-table ops-table product-catalog-table" id="product-records">
                        <caption class="sr-only">Catalog products</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="product-col-photo">Photo</th>
                                <th scope="col">Product Name</th>
                                <th scope="col">Category</th>
                                <th scope="col" class="ui-num">Price</th>
                                <th scope="col"><?= $catalogState==='archived'?'Stored stock':'Available stock' ?></th>
                                <th scope="col" class="ui-num">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $item):
                            $stockQty = (int) $item['total_stock'];
                            $stockTone = $stockQty === 0 ? 'danger' : ($stockQty <= 5 ? 'warning' : 'success');
                            $isArchived=!empty($item['deleted_at']);
                            $editUrl = $catalogUrl . '&product=' . $item['id'];
                            $colorCount = (int) ($item['color_count'] ?? 0);
                            $variantCount = (int) ($item['variant_count'] ?? 0);
                        ?>
                            <tr <?= !$isArchived?'data-row-href="'.request_escape($editUrl).'"':'' ?>>
                                <td class="product-col-photo">
                                    <a <?= !$isArchived?'href="'.request_escape($editUrl).'"':'' ?> aria-label="<?= $isArchived?'Archived':'Edit' ?> <?= request_escape($item['name']) ?>">
                                        <img class="ui-item-thumb" src="<?= request_escape(app_url(Catalog::coverPath($item))) ?>" alt="" width="48" height="36" loading="lazy">
                                    </a>
                                </td>
                                <td>
                                    <div class="product-name-cell">
                                        <?php if($isArchived): ?><span class="ui-ref-link"><?= request_escape($item['name']) ?></span><?php else: ?><a class="ui-ref-link" href="<?= request_escape($editUrl) ?>"><?= request_escape($item['name']) ?></a><?php endif; ?>
                                        <?php if (empty($item['is_active'])): ?><span class="ui-badge ui-badge--neutral"><?= $isArchived?'Archived':((float)$item['base_price']<=0||(float)$item['min_price']<=0?'Needs pricing':'Draft') ?></span><?php endif; ?>
                                    </div>
                                    <small class="product-name-sub"><?= $colorCount ?> <?= $colorCount === 1 ? 'color' : 'colors' ?> · <?= $variantCount ?> <?= $variantCount === 1 ? 'size' : 'sizes' ?></small>
                                </td>
                                <td class="ui-col-type"><?= request_escape($item['category']) ?></td>
                                <td class="ui-num product-price-cell"><?= request_escape(Catalog::formatPriceRange($item)) ?></td>
                                <td>
                                    <span class="ui-badge ui-badge--<?= $stockTone ?>">
                                        <?= $stockQty === 0 ? 'Out of stock' : ($stockQty . ' ' . ($stockQty === 1 ? 'pair' : 'pairs')) ?>
                                    </span>
                                </td>
                                <td class="ui-num">
                                    <div class="ui-row-actions">
                                        <?php if(!$isArchived): ?><a class="ui-btn--secondary" href="<?= request_escape($editUrl) ?>" aria-label="Edit <?= request_escape($item['name']) ?>"><?= customer_icon('edit') ?><span>Edit</span></a><?php endif; ?>
                                        <?php if(!$isArchived||$catalogCanPrice): ?><form method="post" action="<?= request_escape($catalogUrl) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                            <input type="hidden" name="product_version" value="<?= (int)$item['version'] ?>">
                                            <?php if($isArchived): ?><button class="ui-btn--secondary" name="action" value="restore_product">Restore as draft</button><?php else: ?><button type="submit" class="ui-btn--danger admin-product-delete" name="action" value="delete_product" data-admin-confirm data-product-name="<?= request_escape($item['name']) ?>" aria-label="Archive <?= request_escape($item['name']) ?>"><i class="system-icon fa-regular fa-trash-can" aria-hidden="true"></i><span>Archive</span></button><?php endif; ?>
                                        </form><?php else: ?><span class="ui-muted">Admin can restore</span><?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($totalPages > 1): ?>
                    <nav class="ui-pagination" aria-label="Product pages">
                        <?php if ($productPage > 1): ?>
                            <a class="ui-btn--secondary" href="<?= request_escape($productListLink(['pp' => $productPage - 1])) ?>">Previous</a>
                        <?php endif; ?>
                        <span>Page <?= $productPage ?> of <?= $totalPages ?></span>
                        <?php if ($productPage < $totalPages): ?>
                            <a class="ui-btn--secondary" href="<?= request_escape($productListLink(['pp' => $productPage + 1])) ?>">Next</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- Compact Category Management Modal -->
    <?php if($catalogCanPrice): ?>
    <dialog class="variant-add-modal category-modal" data-category-modal data-auto-open="<?= $categoryFormError ? 'true' : 'false' ?>" aria-labelledby="category-modal-title">
        <header class="variant-add-modal__header">
            <div>
                <h2 id="category-modal-title">Manage Categories</h2>
                <p>Categories here power product forms and storefront filters.</p>
            </div>
            <button type="button" class="variant-add-modal__close" data-close-category-modal aria-label="Close category manager"><?= customer_icon('x') ?></button>
        </header>
        <div class="category-modal__body">
            <?php if ($categoryFormError): ?>
                <p class="stock-modal-error" role="alert"><?= request_escape($categoryFormError) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= request_escape($catalogUrl) ?>" class="category-add-form">
                <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_category">
                <input type="hidden" name="category_id" value="0">
                <div class="request-field">
                    <label for="new-category-name">Add a new category</label>
                    <div class="category-add-row">
                        <input id="new-category-name" name="category_name" maxlength="40" placeholder="e.g. Runners" required value="<?= ($categoryFormError && (int) ($_POST['category_id'] ?? 0) === 0) ? request_escape((string) ($_POST['category_name'] ?? '')) : '' ?>">
                        <button type="submit" class="ui-btn--primary" data-submitting-label="Adding…"><?= customer_icon('plus') ?><span>Add Category</span></button>
                    </div>
                </div>
            </form>

            <ul class="category-manager-list" aria-label="Existing categories">
                <?php foreach ($categories as $catRow):
                    $catId = (int) $catRow['id'];
                    $catCount = (int) $catRow['product_count'];
                    $otherCategories = array_values(array_filter($categories, static fn ($c) => (int) $c['id'] !== $catId));
                ?>
                    <li class="category-manager-item" data-category-row="<?= $catId ?>">
                        <div class="category-manager-item__main">
                            <div>
                                <strong><?= request_escape($catRow['name']) ?></strong>
                                <small><?= $catCount ?> <?= $catCount === 1 ? 'product' : 'products' ?></small>
                            </div>
                            <div class="category-manager-item__actions">
                                <button type="button" class="ui-btn--secondary" data-category-rename-toggle="<?= $catId ?>">Rename</button>
                                <?php if (count($categories) > 1): ?>
                                    <button type="button" class="ui-btn--danger" data-category-delete-toggle="<?= $catId ?>">Delete</button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="post" action="<?= request_escape($catalogUrl) ?>" class="category-inline-form" data-category-rename-form="<?= $catId ?>" hidden>
                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                            <input type="hidden" name="action" value="save_category">
                            <input type="hidden" name="category_id" value="<?= $catId ?>">
                            <label for="rename-cat-<?= $catId ?>">New name</label>
                            <div class="category-inline-row">
                                <input id="rename-cat-<?= $catId ?>" name="category_name" maxlength="40" required value="<?= request_escape($catRow['name']) ?>">
                                <button type="submit" class="ui-btn--primary" data-submitting-label="Saving…">Save</button>
                                <button type="button" class="ui-btn--ghost" data-category-inline-cancel>Cancel</button>
                            </div>
                        </form>

                        <?php if (count($categories) > 1): ?>
                        <form method="post" action="<?= request_escape($catalogUrl) ?>" class="category-inline-form category-inline-form--danger" data-category-delete-form="<?= $catId ?>" hidden>
                            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_category">
                            <input type="hidden" name="category_id" value="<?= $catId ?>">
                            <?php if ($catCount > 0): ?>
                                <label for="reassign-cat-<?= $catId ?>">Move <?= $catCount ?> <?= $catCount === 1 ? 'product' : 'products' ?> to another category before deleting “<?= request_escape($catRow['name']) ?>”</label>
                                <div class="category-inline-row">
                                    <select id="reassign-cat-<?= $catId ?>" name="reassign_to" required>
                                        <option value="">Choose replacement category</option>
                                        <?php foreach ($otherCategories as $targetCat): ?>
                                            <option value="<?= (int) $targetCat['id'] ?>"><?= request_escape($targetCat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="ui-btn--danger" data-submitting-label="Deleting…">Reassign &amp; Delete</button>
                                    <button type="button" class="ui-btn--ghost" data-category-inline-cancel>Cancel</button>
                                </div>
                            <?php else: ?>
                                <p class="category-delete-copy">Delete unused category “<?= request_escape($catRow['name']) ?>”?</p>
                                <div class="category-inline-row">
                                    <input type="hidden" name="reassign_to" value="0">
                                    <button type="submit" class="ui-btn--danger" data-submitting-label="Deleting…">Confirm Delete</button>
                                    <button type="button" class="ui-btn--ghost" data-category-inline-cancel>Cancel</button>
                                </div>
                            <?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <footer class="variant-add-modal__footer">
            <button type="button" class="ui-btn--secondary" data-close-category-modal>Done</button>
        </footer>
    </dialog>
    <?php endif; ?>
    <script src="<?= request_escape(app_url('src/js/admin-product-editor.js?v=7')) ?>" defer></script>

<?php else:
    $formValue = static function (string $field, string $default = '') use ($productFormError): string {
        $value = $productFormError ? ($_POST[$field] ?? $default) : $default;
        return request_escape(is_string($value) ? $value : $default);
    };
    $editorSection = 'details';
    $visible = $catalogCanPrice?($productFormError ? ($_POST['is_active'] ?? '') === '1' : ($isNew ? true : !empty($product['is_active']))):(!$isNew&&!empty($product['is_active']));
?>
    <a class="admin-back" href="<?= request_escape($catalogUrl) ?>"><?= customer_icon('arrow') ?>Back to Products</a>
    <?php if(!$catalogCanPrice): ?><p class="workflow-help"><?= $isNew?'Create the product with its photos, colors, sizes and initial stock. It stays a draft until Admin sets the price and publishes it.':'You can update product details, photos, colors and sizes. Pricing and publication are managed by Admin.' ?></p><?php endif; ?>
    <?php if ($productFormError&&!str_contains(strtolower($productFormError),'price')): ?>
        <p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($productFormError) ?></p>
        <noscript><p class="request-notice"><?= request_escape($productFormError) ?></p></noscript>
    <?php endif; ?>

    <?php if (!$isNew && $product):
        $editorSection = ($variantEditing || $variantFormError || ($_GET['panel'] ?? '') === 'variants' || isset($_GET['color'])) && !$productFormError ? 'variants' : 'details';
        $colorCount = count(array_unique(array_column($variants, 'color_id')));
    ?>
    <div class="product-workspace" data-product-workspace>
        <div class="product-workspace-identity">
            <img src="<?= request_escape(app_url(Catalog::coverPath($product))) ?>" alt="" width="58" height="46">
            <div>
                <div class="product-workspace-title-row">
                    <strong><?= request_escape($product['name']) ?></strong>
                    <span class="ui-badge ui-badge--<?= !empty($product['is_active']) ? 'success' : 'neutral' ?>"><?= !empty($product['is_active']) ? 'Published' : ((float)$product['base_price']<=0||(float)$product['min_price']<=0?'Needs pricing':'Draft') ?></span>
                </div>
                <span><?= request_escape($product['category']) ?> · <?= request_escape(Catalog::formatPriceRange($product)) ?> · <?= $colorCount ?> <?= $colorCount === 1 ? 'color' : 'colors' ?> · <?= count($variants) ?> <?= count($variants) === 1 ? 'size' : 'sizes' ?> · <?= (int) $product['total_stock'] ?> pairs available</span>
            </div>
        </div>
        <nav class="product-workspace-nav" aria-label="Product editor sections">
            <a href="<?= request_escape($catalogUrl . '&product=' . $productId . '&panel=details') ?>" data-editor-section="details" <?= $editorSection === 'details' ? 'aria-current="page"' : '' ?>><?= customer_icon('edit') ?> Product Details</a>
            <a href="<?= request_escape($catalogUrl . '&product=' . $productId . '&panel=variants') ?>" data-editor-section="variants" <?= $editorSection === 'variants' ? 'aria-current="page"' : '' ?>><?= customer_icon('grid') ?> Colors &amp; Sizes <span><?= count($variants) ?></span></a>
        </nav>
        <div data-editor-panel="details" <?= $editorSection !== 'details' ? 'hidden' : '' ?>>
            <p class="product-workspace-context"><?= $catalogCanPrice?'Update product details, default pricing, and cover photo, then click Save Changes.':'Update product details and cover photo, then click Save Changes. Admin-managed prices stay unchanged.' ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="admin-catalog-form product-editor" data-product-editor <?= $isNew ? 'data-new-product' : 'data-edit-product' ?>>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <?php if ($isNew): ?>
            <input type="hidden" name="submission_key" value="<?= request_escape(is_string($_POST['submission_key'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $_POST['submission_key']) ? $_POST['submission_key'] : bin2hex(random_bytes(16))) ?>">
        <?php elseif (isset($product['version'])): ?>
            <input type="hidden" name="product_version" value="<?= (int) $product['version'] ?>">
        <?php endif; ?>

        <section class="request-panel product-editor__panel" aria-label="Product details">
            <?php if ($isNew): ?>
                <div class="product-editor__grid product-editor__create">
                    <div class="product-editor__fields">
                        <div class="product-form-section">
                            <header class="product-form-section__head">
                                <h2>Product details</h2>
                                <p>Basic catalog information and default pricing in PHP.</p>
                            </header>
                            <?php require __DIR__ . '/product-basics.php'; ?>
                            <div class="request-field">
                                <label for="catalog-description">Description <small class="ui-optional-inline">Optional</small></label>
                                <textarea id="catalog-description" name="description" rows="3" maxlength="3000" placeholder="Describe the silhouette, fit, and materials."><?= $formValue('description', $product['description'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <?php $groupMode = 'product'; require __DIR__ . '/variant-groups.php'; ?>
                    </div>
                    <?php require __DIR__ . '/product-cover.php'; ?>
                </div>
                <div class="product-editor__extras product-editor__extras--visible">
                    <div class="product-editor__grid product-editor__grid--extras">
                        <div class="product-editor__fields product-editor__optional-row">
                            <div class="request-field">
                                <label for="catalog-badge">Shop badge <small class="ui-optional-inline">Optional</small></label>
                                <input id="catalog-badge" name="badge" maxlength="20" placeholder="e.g. New arrival" aria-describedby="catalog-badge-help" value="<?= $formValue('badge', $product['badge'] ?? '') ?>">
                                <small id="catalog-badge-help">A short label shown on the storefront product card.</small>
                            </div>
                            <label class="product-editor__visibility">
                                <?php if(!$catalogCanPrice): ?><input type="hidden" name="is_active" value="<?= $visible?'1':'0' ?>"><?php endif; ?>
                                <input type="checkbox" <?= !$catalogCanPrice?'disabled':'' ?> name="is_active" value="1" aria-label="Publish in Shop" aria-describedby="catalog-visibility-help" <?= $visible ? 'checked' : '' ?>>
                                <span>
                                    <strong>Publish in Shop</strong>
                                    <small id="catalog-visibility-help">Customers can browse and order when a variant has available stock.</small>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="product-editor__grid">
                    <div class="product-editor__fields">
                        <?php require __DIR__ . '/product-basics.php'; ?>
                        <div class="request-field">
                            <label for="catalog-description">Description <small class="ui-optional-inline">Optional</small></label>
                            <textarea id="catalog-description" name="description" rows="3" maxlength="3000" placeholder="Describe the silhouette, fit, and materials."><?= $formValue('description', $product['description'] ?? '') ?></textarea>
                        </div>
                        <div class="request-field">
                            <label for="catalog-badge">Shop badge <small class="ui-optional-inline">Optional</small></label>
                            <input id="catalog-badge" name="badge" maxlength="20" placeholder="e.g. New arrival" aria-describedby="catalog-badge-help" value="<?= $formValue('badge', $product['badge'] ?? '') ?>">
                            <small id="catalog-badge-help">A short label shown on the storefront product card.</small>
                        </div>
                        <label class="product-editor__visibility">
                            <?php if(!$catalogCanPrice): ?><input type="hidden" name="is_active" value="<?= $visible?'1':'0' ?>"><?php endif; ?>
                            <input type="checkbox" <?= !$catalogCanPrice?'disabled':'' ?> name="is_active" value="1" aria-label="Publish in Shop" aria-describedby="catalog-visibility-help" <?= $visible ? 'checked' : '' ?>>
                            <span>
                                <strong>Publish in Shop</strong>
                                <small id="catalog-visibility-help">Customers can browse and order when a variant has available stock.</small>
                            </span>
                        </label>
                    </div>
                    <?php require __DIR__ . '/product-cover.php'; ?>
                </div>
            <?php endif; ?>

            <footer class="product-editor__footer">
                <p><?= customer_icon('info') ?><span><?= $isNew ? 'Product details, colors, sizes, and initial quantities save together.' : 'Saving updates product details and inheriting variant prices. Custom overrides and stock stay intact.' ?></span></p>
                <div>
                    <a class="ui-btn--secondary" href="<?= request_escape($catalogUrl) ?>">Cancel</a>
                    <button class="ui-btn--primary" type="submit" data-submitting-label="<?= $isNew ? 'Creating product…' : 'Saving changes…' ?>"><?= customer_icon('check') ?><span><?= $isNew ? 'Create Product' : 'Save Changes' ?></span></button>
                </div>
            </footer>
        </section>
    </form>

    <?php if (!$isNew && $product): ?>
        </div>
        <div data-editor-panel="variants" <?= $editorSection !== 'variants' ? 'hidden' : '' ?>>
            <?php require __DIR__ . '/product-variants.php'; ?>
        </div>
    </div>
    <?php endif; ?>
    <script src="<?= request_escape(app_url('src/js/admin-product-editor.js?v=6')) ?>" defer></script>
<?php endif; ?>
