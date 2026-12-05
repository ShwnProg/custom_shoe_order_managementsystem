<?php
/**
 * View context supplied by the including page/controller.
 * @var array $archivedVariants
 * @var bool $catalogCanPrice
 * @var string $catalogUrl
 * @var array $product
 * @var int $productId
 * @var array $variantColors
 * @var bool $variantEditing
 * @var string $variantKey
 * @var array $variants
 */

$variantBase = $catalogUrl . '&product=' . $productId . '&panel=variants';
$variantValue = static function (string $key, mixed $fallback = '') use ($variantFormError): string {
    $value = $variantFormError && ($_POST['action'] ?? '') === 'save_variant' ? ($_POST[$key] ?? $fallback) : $fallback;
    return request_escape(is_scalar($value) ? (string) $value : '');
};
$colorPhotos = [];
$colorPhotoStyles = [];
foreach ($variantColors as $colorRow) {
    $colorPhotos[(int) $colorRow['id']] = $colorRow['has_photo'] ? app_url('controllers/color_photo.php?id=' . (int) $colorRow['id']) : ($colorRow['original_image'] ? app_url($colorRow['original_image']) : '');
    $colorPhotoStyles[(int) $colorRow['id']] = !$colorRow['has_photo'] && $colorRow['sprite_row'] !== null ? 'position:absolute;max-width:none;width:300%;height:300%;object-fit:fill;left:' . (-100 * (int) $colorRow['sprite_column']) . '%;top:' . (-100 * (int) $colorRow['sprite_row']) . '%' : '';
}
$variantGroups = [];
foreach ($variants as $variant) {
    $variantGroups[(int) $variant['color_id']][] = $variant;
}
$defaultPriceFormatted = request_money((int) round((float) $product['base_price'] * 100));
?>
<section class="request-panel admin-variants" id="product-variants" aria-label="Colors and sizes">
    <header class="product-variants-toolbar">
        <p class="product-variants-overview">
            <span><strong><?= count($variantGroups) ?></strong> <?= count($variantGroups) === 1 ? 'color' : 'colors' ?></span>
            <span><strong><?= count($variants) ?></strong> <?= count($variants) === 1 ? 'size' : 'sizes' ?></span>
            <span><strong><?= array_sum(array_column($variants, 'stock_quantity')) ?></strong> pairs available</span>
            <span>Default price: <strong><?= request_escape($defaultPriceFormatted) ?></strong></span>
        </p>
        <a class="ui-btn--primary" data-open-variant-add href="<?= request_escape($variantBase . '&variant=new#add-variant-form') ?>"><?= customer_icon('plus') ?><span>Add Color / Size</span></a>
    </header>

    <?php if ($variantFormError): ?>
        <p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($variantFormError) ?></p>
        <noscript><p class="request-notice"><?= request_escape($variantFormError) ?></p></noscript>
    <?php endif; ?>

    <!-- Add Color / Size Modal -->
    <dialog class="variant-add-modal" data-variant-add-modal aria-labelledby="variant-add-title">
        <header class="variant-add-modal__header">
            <div>
                <h2 id="variant-add-title">Add Color or Size</h2>
                <p><?= request_escape($product['name']) ?> · Default price <?= request_escape($defaultPriceFormatted) ?></p>
            </div>
            <button type="button" class="variant-add-modal__close" data-close-variant-add aria-label="Close add variants"><?= customer_icon('x') ?></button>
        </header>
        <div data-variant-modal-body></div>
    </dialog>

    <div data-variant-add-shell <?= !$variantEditing || $selectedVariant ? 'hidden' : '' ?> data-auto-open="<?= $variantEditing && !$selectedVariant ? 'true' : 'false' ?>">
        <?php if ($variantFormError && ($_POST['action'] ?? '') === 'save_variant_group'): ?>
            <p class="stock-modal-error" role="alert" data-variant-add-error><?= request_escape($variantFormError) ?> If you selected a photo, choose it again before saving.</p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase . '&variant=new#add-variant-form') ?>" id="add-variant-form">
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_variant_group">
            <input type="hidden" name="submission_key" value="<?= request_escape(is_string($_POST['submission_key'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $_POST['submission_key']) ? $_POST['submission_key'] : bin2hex(random_bytes(16))) ?>">
            <?php $groupMode = 'variants'; require __DIR__ . '/variant-groups.php'; ?>
            <div class="admin-form-actions variant-add-modal__footer">
                <a class="ui-btn--secondary" data-close-variant-add href="<?= request_escape($variantBase . '#product-variants') ?>">Cancel</a>
                <button class="ui-btn--primary" type="submit" data-submitting-label="Saving variants…">Save Color &amp; Sizes</button>
            </div>
        </form>
    </div>

    <!-- Edit Color Modal (omitted on direct ?variant=ID page to keep size editing photo-free) -->
    <?php if (!($variantEditing && $selectedVariant)): ?>
    <dialog class="variant-add-modal variant-compact-modal" data-color-edit-modal aria-labelledby="color-edit-modal-title">
        <header class="variant-add-modal__header">
            <div>
                <h2 id="color-edit-modal-title">Edit Color</h2>
                <p>Shared name, swatch, and photo for every size in this color.</p>
            </div>
            <button type="button" class="variant-add-modal__close" data-close-color-edit aria-label="Close edit color"><?= customer_icon('x') ?></button>
        </header>
        <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase . '#product-variants') ?>" data-color-edit-form>
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_color">
            <input type="hidden" name="color_id" value="" data-modal-color-id>
            <input type="hidden" name="color_version" value="" data-modal-color-version>
            <input type="hidden" name="remove_color_photo" value="0" data-modal-remove-color-photo>
            <div class="variant-modal-content">
                <div class="request-two-columns">
                    <div>
                        <div class="request-field">
                            <label for="modal-color-name">Color name</label>
                            <input id="modal-color-name" name="color_name" maxlength="80" placeholder="e.g. Ivory / Stone" required data-modal-color-name>
                        </div>
                        <div class="request-field">
                            <label for="modal-color-swatch">Color swatch <small class="ui-optional-inline">Optional</small></label>
                            <input id="modal-color-swatch" type="color" name="color_swatch" value="#8c6c51" data-modal-color-swatch>
                        </div>
                    </div>
                    <div class="admin-variant-photo">
                        <label for="modal-color-photo">Shared color photo <small class="ui-optional-inline">Optional</small></label>
                        <div class="admin-variant-photo__preview" data-modal-color-preview><span>No color photo yet</span></div>
                        <input id="modal-color-photo" type="file" name="color_photo" accept="image/jpeg,image/png,image/webp" class="sr-only-file" data-modal-color-photo>
                        <div class="product-photo-controls">
                            <label for="modal-color-photo" class="ui-btn--secondary product-photo-btn"><?= customer_icon('upload') ?><span data-modal-color-photo-btn>Replace photo</span></label>
                            <button type="button" class="ui-btn--ghost product-photo-btn" data-modal-color-photo-undo hidden>Undo</button>
                            <button type="button" class="ui-btn--ghost product-photo-btn is-danger-text" data-modal-color-photo-remove hidden>Remove</button>
                        </div>
                        <small>JPG, PNG or WebP · Up to 2 MB. Shared across all sizes of this color.</small>
                        <p class="admin-field-error" role="alert" data-modal-color-photo-error hidden></p>
                    </div>
                </div>
            </div>
            <footer class="variant-add-modal__footer">
                <button type="button" class="ui-btn--secondary" data-close-color-edit>Cancel</button>
                <button type="submit" class="ui-btn--primary" data-submitting-label="Saving color…">Save Color</button>
            </footer>
        </form>
    </dialog>
    <?php endif; ?>

    <!-- Edit Size Modal -->
    <dialog class="variant-add-modal variant-compact-modal" data-size-edit-modal aria-labelledby="size-edit-modal-title">
        <header class="variant-add-modal__header">
            <div>
                <h2 id="size-edit-modal-title">Edit Size</h2>
                <p data-modal-size-subtitle>Update size or set a price override.</p>
            </div>
            <button type="button" class="variant-add-modal__close" data-close-size-edit aria-label="Close edit size"><?= customer_icon('x') ?></button>
        </header>
        <form method="post" action="<?= request_escape($variantBase . '#product-variants') ?>" data-size-edit-form>
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_variant">
            <input type="hidden" name="variant_id" value="" data-modal-variant-id>
            <input type="hidden" name="variant_version" value="" data-modal-variant-version>
            <input type="hidden" name="color_id" value="" data-modal-size-color-id>
            <input type="hidden" name="original_stock" value="" data-modal-original-stock>
            <div class="variant-modal-content">
                <div class="request-two-columns">
                    <div class="request-field">
                        <label for="modal-variant-size">Size</label>
                        <input id="modal-variant-size" type="number" name="size_value" min="1" max="99" step="1" placeholder="e.g. 38" required data-modal-size-value>
                        <small>Enter a whole shoe size (1–99). New sizes are added automatically.</small>
                    </div>
                    <div class="request-field">
                        <label for="modal-variant-override">Price override (PHP) <small class="ui-optional-inline">Optional</small></label>
                        <div class="product-price-override-row">
                            <input id="modal-variant-override" <?= $catalogCanPrice?'name="price_override"':'readonly' ?> type="number" min="0" max="99999999.99" step="0.01" placeholder="Default (<?= request_escape(number_format((float) $product['base_price'], 2)) ?>)" data-modal-price-override>
                            <button type="button" class="ui-btn--ghost" data-modal-reset-price hidden>Use default</button>
                        </div>
                        <small data-modal-price-status><?= $catalogCanPrice?'Leave blank to inherit the product default price ('.request_escape($defaultPriceFormatted).').':'Pricing is managed by Admin and stays unchanged.' ?></small>
                    </div>
                </div>
                <div class="variant-modal-stock-note">
                    <span>Available stock: <strong data-modal-stock-label>0 pairs</strong></span>
                    <a class="ui-btn--ghost" href="#" data-modal-stock-link>Adjust in Inventory →</a>
                </div>
            </div>
            <footer class="variant-add-modal__footer">
                <button type="button" class="ui-btn--secondary" data-close-size-edit>Cancel</button>
                <button type="submit" class="ui-btn--primary" data-submitting-label="Saving size…">Save Size</button>
            </footer>
        </form>
    </dialog>

    <?php require __DIR__ . '/product-color-editor.php'; ?>

    <?php if ($variantEditing && $selectedVariant):
        $selectedOverride = ($selectedVariant['price_override'] ?? null) !== null ? (string) $selectedVariant['price_override'] : '';
    ?>
    <form method="post" action="<?= request_escape($variantBase . '&variant=' . $variantKey . '#variant-editor') ?>" class="admin-variant-editor" id="variant-editor">
        <div class="admin-section-heading">
            <h3>Edit size</h3>
            <p>Update this size and its optional price override. Use Inventory for stock adjustments.</p>
        </div>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_variant">
        <input type="hidden" name="variant_id" value="<?= (int) ($selectedVariant['id'] ?? 0) ?>">
        <input type="hidden" name="variant_version" value="<?= $variantValue('variant_version', $selectedVariant['version'] ?? 1) ?>">
        <input type="hidden" name="original_stock" value="<?= $variantValue('original_stock', $selectedVariant['stock_quantity'] ?? 0) ?>">
        <input type="hidden" name="color_id" value="<?= (int) $selectedVariant['color_id'] ?>">
        <div class="request-two-columns">
            <div class="request-field">
                <label>Color</label>
                <p><strong><?= request_escape($selectedVariant['color']) ?></strong></p>
                <small>Shared photo and color settings are managed in Edit Color.</small>
            </div>
            <div class="request-field">
                <label for="variant-size">Size</label>
                <input id="variant-size" type="number" name="size_value" min="1" max="99" step="1" required placeholder="e.g. 38" value="<?= $variantValue('size_value', $selectedVariant['eu_size'] ?? '') ?>">
                <small>Enter the size shown by your supplier. New sizes are saved automatically.</small>
            </div>
        </div>
        <div class="request-two-columns">
            <div class="request-field">
                <label for="variant-price">Price override (PHP) <small class="ui-optional-inline">Optional</small></label>
                <input id="variant-price" <?= $catalogCanPrice?'name="price_override"':'readonly' ?> type="number" min="0" max="99999999.99" step="0.01" placeholder="Default (<?= request_escape(number_format((float) $product['base_price'], 2)) ?>)" value="<?= $variantValue('price_override', $selectedOverride) ?>">
                <small><?= $catalogCanPrice?'Leave blank to inherit the default price ('.request_escape($defaultPriceFormatted).').':'Pricing is managed by Admin and stays unchanged.' ?></small>
            </div>
            <div class="request-field">
                <label>Available stock</label>
                <p><strong><?= (int) ($selectedVariant['stock_quantity'] ?? 0) ?> pairs</strong> · <a class="request-link" href="<?= request_escape(catalog_workspace_url(['view' => 'inventory', 'variant' => (int) ($selectedVariant['id'] ?? 0), 'direction' => 'in', 'focus_product' => (int) $productId, 'focus_color' => (int) $selectedVariant['color_id']])) ?>">Adjust in Inventory</a></p>
            </div>
        </div>
        <div class="admin-form-actions">
            <a class="ui-btn--secondary" href="<?= request_escape($variantBase . '#product-variants') ?>">Cancel</a>
            <button class="ui-btn--primary" type="submit" data-submitting-label="Saving size…">Save Size</button>
        </div>
    </form>
    <?php endif; ?>

    <?php if (!$variants): ?>
        <div class="ui-empty-card">
            <h2>No colors or sizes yet</h2>
            <p>Add your first color and size so customers can select and order this product.</p>
            <a class="ui-btn--primary" data-open-variant-add href="<?= request_escape($variantBase . '&variant=new#add-variant-form') ?>"><?= customer_icon('plus') ?><span>Add Color / Size</span></a>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/product-color-list.php'; ?>
    <?php endif; ?>
<?php if($archivedVariants): ?>
<details class="order-inline-disclosure">
    <summary>Archived sizes (<?= count($archivedVariants) ?>)</summary>
    <div class="ui-table-scroll"><table class="request-table"><caption class="sr-only">Archived sizes</caption>
    <thead><tr><th>Color</th><th>Size</th><th>Stored quantity</th><th>Action</th></tr></thead><tbody>
    <?php foreach($archivedVariants as $archivedVariant): ?><tr>
        <td><?= request_escape($archivedVariant['color']) ?></td><td><?= (int)$archivedVariant['eu_size'] ?></td><td><?= (int)$archivedVariant['stock_quantity'] ?> pairs</td>
        <td><?php if($catalogCanPrice): ?><form method="post" action="<?= request_escape($variantBase) ?>">
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$productId ?>"><input type="hidden" name="variant_id" value="<?= (int)$archivedVariant['id'] ?>"><input type="hidden" name="variant_version" value="<?= (int)$archivedVariant['version'] ?>">
            <button class="ui-btn--secondary" name="action" value="restore_variant">Restore size</button></form><?php else: ?>Admin can restore<?php endif; ?></td>
    </tr><?php endforeach; ?></tbody></table></div>
</details>
<?php endif; ?>
</section>
<script src="<?= request_escape(app_url('src/js/admin-variants.js?v=5')) ?>" defer></script>
