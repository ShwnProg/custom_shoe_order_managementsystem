<?php
$variantBase = $catalogUrl . '&product=' . $productId . '&panel=variants';
$variantValue = static function(string $key, mixed $fallback='') use ($variantFormError): string {
    $value = $variantFormError && ($_POST['action']??'')==='save_variant' ? ($_POST[$key]??$fallback) : $fallback;
    return request_escape(is_scalar($value) ? (string)$value : '');
};
$colorPhotos = [];
$colorPhotoStyles = [];
foreach ($variantColors as $colorRow) {
    $colorPhotos[(int)$colorRow['id']] = $colorRow['has_photo'] ? app_url('controllers/color_photo.php?id='.(int)$colorRow['id']) : ($colorRow['original_image'] ? app_url($colorRow['original_image']) : '');
    $colorPhotoStyles[(int)$colorRow['id']] = !$colorRow['has_photo'] && $colorRow['sprite_row'] !== null ? 'position:absolute;max-width:none;width:300%;height:300%;object-fit:fill;left:'.(-100*(int)$colorRow['sprite_column']).'%;top:'.(-100*(int)$colorRow['sprite_row']).'%' : '';
}
$variantGroups=[];foreach($variants as $variant)$variantGroups[(int)$variant['color_id']][]=$variant;
?>
<section class="request-panel admin-variants" id="product-variants" aria-labelledby="variant-heading">
    <header class="admin-section-heading admin-section-heading--split"><div><h2 id="variant-heading">Available options</h2><p>Add or edit the colors, sizes, prices and photos customers can choose.</p></div><a class="request-primary" data-open-variant-add href="<?= request_escape($variantBase.'&variant=new#add-variant-form') ?>"><?= customer_icon('plus') ?> Add color / size</a></header>
    <?php if ($variantFormError): ?><p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($variantFormError) ?></p><noscript><p><?= request_escape($variantFormError) ?></p></noscript><?php endif; ?>
    <p class="product-color-summary"><?= count($variantGroups) ?> <?= count($variantGroups)===1?'color':'colors' ?> · <?= count($variants) ?> <?= count($variants)===1?'variant':'variants' ?> · <?= array_sum(array_column($variants,'stock_quantity')) ?> pairs available</p>
    <p class="product-workspace-context">Changes to each variant are saved separately. Use Manage stock for restocks or stock removals.</p>
    <dialog class="variant-add-modal" data-variant-add-modal aria-labelledby="variant-add-title">
        <header class="variant-add-modal__header"><div><h2 id="variant-add-title">Add color or size</h2><p><?= request_escape($product['name']) ?></p></div><button type="button" class="variant-add-modal__close" data-close-variant-add aria-label="Close add variants">×</button></header>
        <div data-variant-modal-body></div>
    </dialog>
    <div data-variant-add-shell <?= !$variantEditing||$selectedVariant?'hidden':'' ?> data-auto-open="<?= $variantEditing&&!$selectedVariant?'true':'false' ?>">
    <?php if($variantFormError&&($_POST['action']??'')==='save_variant_group'): ?><p class="stock-modal-error" role="alert" data-variant-add-error><?= request_escape($variantFormError) ?> If you selected a photo, choose it again before saving.</p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase.'&variant=new#add-variant-form') ?>" id="add-variant-form">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="action" value="save_variant_group"><input type="hidden" name="submission_key" value="<?= request_escape(is_string($_POST['submission_key']??null)&&preg_match('/^[a-f0-9]{32}$/D',$_POST['submission_key'])?$_POST['submission_key']:bin2hex(random_bytes(16))) ?>">
        <?php $groupMode='variants';require __DIR__.'/variant-groups.php'; ?>
        <div class="admin-form-actions variant-add-modal__footer"><a class="request-secondary" data-close-variant-add href="<?= request_escape($variantBase.'#product-variants') ?>">Cancel</a><button class="request-primary" type="submit">Add variants</button></div>
    </form>
    </div>
    <?php if ($variantEditing&&$selectedVariant): ?>
    <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase.'&variant='.$variantKey.'#variant-editor') ?>" class="admin-variant-editor" id="variant-editor" data-variant-editor>
        <div class="admin-section-heading"><h3><?= $selectedVariant ? 'Edit variant' : 'Add a variant' ?></h3><p>Update the color, size, price or photo. Stock is managed in Inventory.</p></div>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_variant">
        <input type="hidden" name="variant_id" value="<?= (int)($selectedVariant['id']??0) ?>">
        <input type="hidden" name="variant_version" value="<?= $variantValue('variant_version',$selectedVariant['version']??1) ?>">
        <input type="hidden" name="original_stock" value="<?= $variantValue('original_stock',$selectedVariant['stock_quantity']??0) ?>">
        <div class="admin-variant-editor__layout">
            <div>
                <div class="request-two-columns">
                    <div class="request-field"><label for="variant-color">Color</label><select id="variant-color" name="color_id" required data-variant-color><option value="">Select a color</option><?php foreach ($variantColors as $colorRow): ?><option value="<?= (int)$colorRow['id'] ?>" data-photo="<?= request_escape($colorPhotos[(int)$colorRow['id']]) ?>" data-photo-style="<?= request_escape($colorPhotoStyles[(int)$colorRow['id']]) ?>" <?= $variantValue('color_id',$selectedVariant['color_id']??'')===(string)$colorRow['id']?'selected':'' ?>><?= request_escape($colorRow['name']) ?></option><?php endforeach; ?><option value="new" <?= $variantValue('color_id')==='new'?'selected':'' ?>>+ Add a new color</option></select></div>
                    <div class="request-field"><label for="variant-size">Size</label><input id="variant-size" type="number" name="size_value" min="1" max="99" step="1" required placeholder="e.g. 38" value="<?= $variantValue('size_value',$selectedVariant['eu_size']??'') ?>"><small>Enter the size shown by your supplier. New sizes are saved automatically.</small></div>
                </div>
                <fieldset class="admin-variant-new-color" data-new-color><legend>New color</legend><div class="request-two-columns"><div class="request-field"><label for="variant-color-name">Color name</label><input id="variant-color-name" name="new_color_name" maxlength="80" value="<?= $variantValue('new_color_name') ?>" placeholder="e.g. Brown"></div><div class="request-field"><label for="variant-swatch">Color swatch</label><input type="color" id="variant-swatch" name="new_color_swatch" value="<?= $variantValue('new_color_swatch','#8c6c51') ?>"></div></div></fieldset>
                <div class="request-two-columns"><div class="request-field"><label for="variant-price">Price (PHP)</label><input id="variant-price" name="variant_price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $variantValue('variant_price',$selectedVariant['price']??$product['base_price']) ?>"></div><div class="request-field"><label>Available stock</label><p><strong><?= (int)($selectedVariant['stock_quantity']??0) ?> pairs</strong> · <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'inventory','variant'=>(int)($selectedVariant['id']??0),'direction'=>'in'])) ?>">Adjust in Inventory</a></p></div></div>
            </div>
            <div class="admin-variant-photo">
                <label for="variant-photo">Color photo</label>
                <div class="admin-variant-photo__preview"><img data-variant-photo-preview alt="Selected color photo" hidden><span data-variant-photo-empty><?= customer_icon('products') ?><span>No uploaded color photo</span></span></div>
                <input type="file" id="variant-photo" name="variant_photo" accept="image/jpeg,image/png,image/webp" data-variant-photo aria-describedby="variant-photo-help">
                <small id="variant-photo-help">JPG, PNG or WebP · Up to 2 MB.<br>This photo is shared by all sizes of this color. Upload a new photo to replace it.</small>
                <?php if ($variantFormError): ?><small>Please select your photo again after a failed save.</small><?php endif; ?>
            </div>
        </div>
        <p class="admin-variant-local-error" role="alert" data-variant-photo-error hidden></p>
        <div class="admin-form-actions"><button class="request-primary" type="submit"><?= $selectedVariant ? 'Save variant' : 'Add variant' ?></button><a class="request-secondary" href="<?= request_escape($variantBase.'#product-variants') ?>">Cancel</a></div>
    </form>
    <?php endif; ?>
    <?php if (!$variants): ?><div class="admin-empty"><h3>No variants yet</h3><p>Add your first color and size so customers can choose this product.</p></div><?php else: ?>
    <?php require __DIR__.'/product-color-list.php'; ?>
    <?php endif; ?>
</section>
<script src="<?= request_escape(app_url('src/js/admin-variants.js?v=2')) ?>" defer></script>
