<?php
/**
 * View context supplied by the including page/controller.
 * @var array $colorPhotoStyles
 * @var array $colorPhotos
 * @var string $variantBase
 * @var array $variantColors
 */

$colorKey = filter_var($_GET['color'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editingColor = null;
foreach ($variantColors as $candidate) {
    if ((int) $candidate['id'] === $colorKey) $editingColor = $candidate;
}
$colorError = $variantFormError && ($_POST['action'] ?? '') === 'save_color';
if ($editingColor):
    $colorValue = static function ($key, $fallback) use ($colorError) {
        $value = $colorError ? ($_POST[$key] ?? $fallback) : $fallback;
        return request_escape(is_string($value) ? $value : '');
    };
    $hasUploadedColorPhoto = !empty($editingColor['has_photo']);
?>
<form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase . '&color=' . $colorKey . '#color-editor') ?>" class="admin-variant-editor" id="color-editor">
    <div class="admin-section-heading">
        <h3>Edit Color</h3>
        <p>Changes apply to every size in this color. Size prices and stock stay unchanged.</p>
    </div>
    <?php if ($colorError): ?><p class="admin-field-error" role="alert"><?= request_escape($variantFormError) ?> If you uploaded a photo, select it again.</p><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_color">
    <input type="hidden" name="color_id" value="<?= (int) $colorKey ?>">
    <input type="hidden" name="color_version" value="<?= $colorValue('color_version', ProductVariants::colorVersion($editingColor)) ?>">
    <input type="hidden" name="remove_color_photo" value="0" data-remove-color-photo-input>
    <div class="request-two-columns">
        <div>
            <div class="request-field">
                <label for="color-name">Color name</label>
                <input id="color-name" name="color_name" maxlength="80" required value="<?= $colorValue('color_name', $editingColor['name']) ?>">
            </div>
            <div class="request-field">
                <label for="color-swatch">Color swatch <small class="ui-optional-inline">Optional</small></label>
                <input id="color-swatch" type="color" name="color_swatch" value="<?= $colorValue('color_swatch', $editingColor['swatch_hex']) ?>">
            </div>
        </div>
        <div class="admin-variant-photo">
            <label for="color-photo">Shared color photo <small class="ui-optional-inline">Optional</small></label>
            <div class="admin-variant-photo__preview">
                <?php if ($colorPhotos[$colorKey]): ?>
                    <img src="<?= request_escape($colorPhotos[$colorKey]) ?>" style="<?= request_escape($colorPhotoStyles[$colorKey]) ?>" alt="<?= request_escape($editingColor['name'] . ' shoe') ?>">
                <?php else: ?>
                    <span>No color photo yet</span>
                <?php endif; ?>
            </div>
            <input id="color-photo" type="file" name="color_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="color-photo-help">
            <div class="product-photo-controls">
                <label for="color-photo" class="ui-btn--secondary product-photo-btn"><?= customer_icon('upload') ?><span><?= $colorPhotos[$colorKey] ? 'Replace photo' : 'Choose photo' ?></span></label>
                <button type="button" class="ui-btn--ghost product-photo-btn is-danger-text" data-inline-color-photo-remove <?= !$hasUploadedColorPhoto ? 'hidden' : '' ?>>Remove</button>
            </div>
            <small id="color-photo-help">JPG, PNG or WebP · Up to 2 MB. One photo is shared across all sizes of this color.</small>
        </div>
    </div>
    <div class="admin-form-actions">
        <a class="ui-btn--secondary" href="<?= request_escape($variantBase . '#product-variants') ?>">Cancel</a>
        <button class="ui-btn--primary" type="submit">Save color</button>
    </div>
</form>
<?php elseif ($colorKey): ?>
    <p class="admin-field-error" role="alert">This color is not available for this product.</p>
<?php endif; ?>
