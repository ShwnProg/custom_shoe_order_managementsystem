<?php
/**
 * View context supplied by the including page/controller.
 * @var bool $catalogCanPrice
 * @var PDO $conn
 * @var array $product
 * @var array $variantColors
 * @var array $variants
 */

$groupValues = ($productFormError ?? $variantFormError ?? null) && is_array($_POST['groups'] ?? null) ? $_POST['groups'] : [0 => []];
$baseKey = $_POST['base_group_key'] ?? array_key_first($groupValues);
if (!$groupValues) $groupValues = [0 => []];
$mainGroupKey = is_scalar($baseKey) && array_key_exists($baseKey, $groupValues) ? (string) $baseKey : (string) (int) array_key_first($groupValues);
$groupValues = [$mainGroupKey => $groupValues[$mainGroupKey]] + $groupValues;
$groupSizes = $variantSizes ?? (new ProductVariants($conn))->sizes();

$renderSize = static function (string $group, string $index, array $row = []) use ($groupSizes): void {
    $typed = $row['size_value'] ?? '';
    if ($typed === '') {
        foreach ($groupSizes as $size) {
            if ((string) $size['id'] === (string) ($row['size_id'] ?? '')) {
                $typed = (string) $size['eu_size'];
            }
        }
    }
    ?>
    <div class="stock-size-row" data-size-row>
        <label>Size<input type="number" name="groups[<?= $group ?>][rows][<?= $index ?>][size_value]" min="1" max="99" step="1" placeholder="e.g. 38" value="<?= request_escape(is_scalar($typed) ? (string) $typed : '') ?>" required data-size-select></label>
        <label>Initial quantity (pairs)<input type="number" min="0" max="99999" step="1" name="groups[<?= $group ?>][rows][<?= $index ?>][quantity]" placeholder="e.g. 5" value="<?= request_escape(is_scalar($row['quantity'] ?? null) ? (string) $row['quantity'] : '') ?>" required data-size-quantity></label>
        <button type="button" class="stock-remove-size" data-remove-size aria-label="Remove size" title="Remove size"><?= customer_icon('x') ?></button>
    </div>
    <?php
};

$renderGroup = static function (string $index, array $value = []) use ($renderSize, $variantColors, $variants, $product, $groupMode, $mainGroupKey, $catalogCanPrice): void {
    $isMain = $groupMode === 'product' && $index === $mainGroupKey;
    $val = static fn (string $key, string $fallback = '') => request_escape(is_scalar($value[$key] ?? null) ? (string) $value[$key] : $fallback);
    $rows = is_array($value['rows'] ?? null) ? $value['rows'] : [];
    if (!$rows && is_array($value['sizes'] ?? null)) {
        foreach ($value['sizes'] as $size => $quantity) {
            if ($quantity !== '') $rows[] = ['size_id' => $size, 'quantity' => $quantity];
        }
    }
    if (!$rows) $rows = [[]];
    ?>
    <fieldset class="variant-group<?= $isMain ? ' variant-group--base' : '' ?>" data-variant-group data-group-key="<?= request_escape($index) ?>" <?= $isMain ? 'data-base-option' : '' ?>>
        <legend>Color option</legend>
        <div class="variant-group__heading">
            <strong data-group-title><?= $isMain ? 'First color option' : 'Color option' ?></strong>
            <button type="button" class="variant-group__remove" data-remove-group>Remove color</button>
        </div>
        <div class="variant-group__layout">
            <div>
                <?php if ($variantColors): ?>
                    <div class="request-field">
                        <label>Color option
                            <select name="groups[<?= $index ?>][color_id]" data-group-color>
                                <option value="new">+ New color</option>
                                <?php foreach ($variantColors as $color): ?>
                                    <option value="<?= (int) $color['id'] ?>"
                                            data-existing-sizes="<?= request_escape(implode(',', array_column(array_filter($variants, static fn ($variant) => (int) $variant['color_id'] === (int) $color['id']), 'eu_size'))) ?>"
                                            data-stock-url="<?= request_escape(catalog_workspace_url(['view' => 'inventory', 'focus_product' => (int) ($product['id'] ?? 0), 'focus_color' => (int) $color['id']])) ?>"
                                            <?= $val('color_id') === (string) $color['id'] ? 'selected' : '' ?>><?= request_escape($color['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="groups[<?= $index ?>][color_id]" value="new" data-group-color>
                <?php endif; ?>

                <div class="request-two-columns" data-group-new-color>
                    <div class="request-field">
                        <label>Color name<input name="groups[<?= $index ?>][name]" value="<?= $val('name') ?>" maxlength="80" placeholder="e.g. Ivory / Stone" required data-group-name></label>
                    </div>
                    <div class="request-field">
                        <label>Swatch <small class="ui-optional-inline">Optional</small><input name="groups[<?= $index ?>][swatch]" type="color" value="<?= $val('swatch', '#8c6c51') ?>"></label>
                    </div>
                </div>

                <p class="variant-main-price-note" data-main-price-note <?= !$isMain ? 'hidden' : '' ?>>Uses the default product price above.</p>

                <div class="request-field variant-color-price" data-group-price <?= $isMain||!$catalogCanPrice ? 'hidden' : '' ?>>
                    <label>Price override (PHP) <span class="variant-price-optional">Optional</span><input type="number" name="groups[<?= $index ?>][price]" min="0" max="99999999.99" step=".01" placeholder="Leave blank for default price" value="<?= $val('price') ?>" <?= $isMain ? 'disabled' : '' ?>></label>
                    <small>Leave blank to inherit the product’s default price. Enter an amount only if these sizes cost differently.</small>
                </div>

                <div class="stock-existing-help" data-existing-help hidden>
                    <p>This color already has these sizes. Adjust existing stock in Inventory.</p>
                    <a class="ui-btn--secondary" data-existing-stock-link>Manage stock</a>
                </div>

                <fieldset class="stock-size-fields" data-size-fields>
                    <legend>Sizes &amp; initial quantities</legend>
                    <div data-size-list><?php foreach ($rows as $rowIndex => $row) if (is_array($row)) $renderSize($index, (string) (int) $rowIndex, $row); ?></div>
                    <button type="button" class="stock-add-size" data-add-size><?= customer_icon('plus') ?> Add Size</button>
                    <p class="variant-group__total" data-group-total role="status">Enter a size and initial quantity.</p>
                </fieldset>
            </div>

            <div class="variant-group__photo">
                <label class="variant-group__photo-label">Color photo <small class="ui-optional-inline">Optional</small></label>
                <span class="variant-group__preview">
                    <img alt="Selected color photo" data-group-image hidden>
                    <span data-group-photo-empty><?= customer_icon('products') ?><span>No photo selected</span></span>
                </span>
                <input type="file" name="group_photos[<?= $index ?>]" accept="image/jpeg,image/png,image/webp" data-group-photo class="sr-only-file">
                <div class="product-photo-controls">
                    <button type="button" class="ui-btn--secondary product-photo-btn" data-group-photo-trigger><?= customer_icon('upload') ?><span data-group-photo-label>Choose photo</span></button>
                    <button type="button" class="ui-btn--ghost product-photo-btn is-danger-text" data-group-photo-remove hidden>Remove</button>
                </div>
                <small>JPG, PNG or WebP · Up to 2 MB.<br><?= $isMain ? 'Used as the product cover by default and shared across this color’s sizes.' : 'One photo is shared across all sizes of this color.' ?></small>
                <p data-group-photo-error class="admin-field-error" role="alert" hidden></p>
            </div>
        </div>
        <template data-size-template><?php $renderSize($index, '__ROW__'); ?></template>
    </fieldset>
    <?php
};
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/variant-groups.css?v=10')) ?>">
<section class="variant-groups<?= $groupMode === 'product' ? ' variant-groups--product' : '' ?>" <?= $groupMode === 'product' ? 'id="initial-stock"' : '' ?> data-variant-groups data-can-price="<?= $catalogCanPrice?'true':'false' ?>" data-base-group="<?= request_escape($mainGroupKey) ?>">
    <header class="admin-section-heading">
        <h2><?= $groupMode === 'product' ? 'First color option' : 'Add color & sizes' ?></h2>
        <p><?= $groupMode === 'product' ? 'Set the first color, optional photo, and initial sizes with quantities.' : 'Choose an existing color or create a new one, then add sizes and initial quantities.' ?></p>
    </header>
    <?php if ($groupMode === 'product'): ?>
        <input type="hidden" name="initial_enabled" value="1">
        <input type="hidden" name="base_group_key" value="<?= request_escape($mainGroupKey) ?>">
    <?php endif; ?>
    <fieldset class="variant-groups__body" data-group-body>
        <legend class="sr-only">Product colors and sizes</legend>
        <div data-group-list>
            <?php foreach (array_slice($groupValues, 0, 8, true) as $index => $value) if (is_array($value)) $renderGroup((string) (int) $index, $value); ?>
        </div>
        <?php if ($groupMode === 'product'): ?>
            <div class="product-draft-variants">
                <header>
                    <div>
                        <h3>Additional color options</h3>
                        <p data-draft-empty><?= !empty($catalogCanPrice)?'Optional. Add more colors with their own photo, sizes, and optional price override.':'Optional. Add more colors with their own photo and sizes. They use the Admin-set product price.' ?></p>
                    </div>
                    <button type="button" class="ui-btn--secondary" data-add-group><?= customer_icon('plus') ?> Add Another Color</button>
                </header>
                <ul class="product-draft-list" data-draft-list></ul>
            </div>
            <dialog class="variant-add-modal product-draft-modal" data-draft-dialog aria-labelledby="draft-variant-title">
                <header class="variant-add-modal__header">
                    <div>
                        <h2 id="draft-variant-title">Add another color</h2>
                        <p>Confirmed colors stay here until you create the product.</p>
                    </div>
                    <button type="button" class="variant-add-modal__close" data-draft-close aria-label="Close color editor"><?= customer_icon('x') ?></button>
                </header>
                <div data-draft-body>
                    <p class="product-draft-error" role="alert" data-draft-error hidden></p>
                    <div data-draft-fields></div>
                </div>
                <footer class="variant-add-modal__footer">
                    <button type="button" class="ui-btn--secondary" data-draft-close>Cancel</button>
                    <button type="button" class="ui-btn--primary" data-draft-confirm>Add Color</button>
                </footer>
            </dialog>
        <?php else: ?>
            <button type="button" class="ui-btn--secondary" data-add-group><?= customer_icon('plus') ?> Add Another Color</button>
        <?php endif; ?>
        <p class="variant-group__size-help">Later stock increases and decreases are recorded in Inventory. Combined photo uploads: up to 6 MB.</p>
    </fieldset>
    <template data-group-template><?php $renderGroup('__INDEX__'); ?></template>
</section>
<script src="<?= request_escape(app_url('src/js/variant-groups.js?v=11')) ?>" defer></script>
