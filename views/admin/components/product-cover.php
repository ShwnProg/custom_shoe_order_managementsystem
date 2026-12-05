<?php
/**
 * View context supplied by the including page/controller.
 * @var bool $isNew
 * @var array $product
 */

$hasCustomCover = !empty($product['custom_cover']);
$hasExistingCover = $product && ($hasCustomCover || !empty($product['original_cover']));
$coverSrc = $hasExistingCover ? app_url(Catalog::coverPath($product)) : '';
?>
<aside class="product-editor__photo" aria-labelledby="product-photo-title" data-cover-box>
    <div class="product-editor__photo-heading">
        <h3 id="product-photo-title"><?= $isNew ? 'Separate cover photo' : 'Cover photo' ?></h3>
        <span class="ui-optional-tag">Optional</span>
    </div>
    <div class="product-editor__preview">
        <img data-product-photo alt="<?= $hasExistingCover ? 'Current product cover' : 'Selected product cover' ?>" <?= $hasExistingCover ? 'src="' . request_escape($coverSrc) . '"' : 'hidden' ?>>
        <div data-product-photo-empty <?= $hasExistingCover ? 'hidden' : '' ?>>
            <?= customer_icon('products') ?>
            <strong><?= $isNew ? 'Uses first color photo by default' : 'No cover photo yet' ?></strong>
            <span><?= $isNew ? 'Upload a separate cover only if needed.' : 'Add a clear photo of the pair.' ?></span>
        </div>
    </div>
    <input type="hidden" name="remove_cover" value="0" data-remove-cover-input>
    <div class="request-field product-editor__upload">
        <label for="catalog-cover" class="sr-only">Cover photo</label>
        <input id="catalog-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="catalog-cover-help catalog-cover-status" data-product-file>
        <div class="product-photo-controls">
            <label for="catalog-cover" class="ui-btn--secondary product-photo-btn"><?= customer_icon('upload') ?><span data-cover-btn-label><?= $hasExistingCover ? 'Replace photo' : 'Choose photo' ?></span></label>
            <button class="ui-btn--ghost product-photo-btn" type="button" data-product-photo-undo hidden>Undo</button>
            <button class="ui-btn--ghost product-photo-btn is-danger-text" type="button" data-product-photo-remove <?= ($isNew || !$hasCustomCover) ? 'hidden' : '' ?>>Remove</button>
        </div>
        <small id="catalog-cover-help">JPG, PNG or WebP · Up to 2 MB</small>
    </div>
    <p id="catalog-cover-status" class="product-editor__file-status" role="status" data-product-file-status><?= $productFormError ? 'Select your photo again if you uploaded one.' : ($hasExistingCover ? 'Choose a new photo to replace the cover.' : ($isNew ? 'Leave blank to use the first color option’s photo.' : 'No custom cover uploaded.')) ?></p>
    <p class="admin-field-error" role="alert" data-product-photo-error hidden></p>
    <?php if (!$isNew): ?>
        <p class="product-editor__photo-note">Color-specific photos are managed under <strong>Colors &amp; Sizes → Edit Color</strong>.</p>
    <?php endif; ?>
</aside>
