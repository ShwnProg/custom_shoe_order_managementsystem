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
<section class="request-panel admin-variants" id="product-variants" aria-label="Product variants">
    <header class="product-variants-toolbar">
        <p class="product-variants-overview"><span><strong><?= count($variantGroups) ?></strong> <?= count($variantGroups)===1?'color':'colors' ?></span><span><strong><?= count($variants) ?></strong> <?= count($variants)===1?'variant':'variants' ?></span><span><strong><?= array_sum(array_column($variants,'stock_quantity')) ?></strong> pairs available</span></p>
        <a class="request-primary" data-open-variant-add href="<?= request_escape($variantBase.'&variant=new#add-variant-form') ?>"><?= customer_icon('plus') ?> Add color / size</a>
    </header>
    <?php if ($variantFormError): ?><p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($variantFormError) ?></p><noscript><p><?= request_escape($variantFormError) ?></p></noscript><?php endif; ?>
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
    <?php require __DIR__.'/product-color-editor.php'; ?>
    <?php if ($variantEditing&&$selectedVariant): ?>
    <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase.'&variant='.$variantKey.'#variant-editor') ?>" class="admin-variant-editor" id="variant-editor">
        <div class="admin-section-heading"><h3>Edit size</h3><p>Update this size and its price. Use Inventory for stock adjustments.</p></div>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_variant">
        <input type="hidden" name="variant_id" value="<?= (int)($selectedVariant['id']??0) ?>">
        <input type="hidden" name="variant_version" value="<?= $variantValue('variant_version',$selectedVariant['version']??1) ?>">
        <input type="hidden" name="original_stock" value="<?= $variantValue('original_stock',$selectedVariant['stock_quantity']??0) ?>">
        <div>
            <div>
                <div class="request-two-columns">
                    <input type="hidden" name="color_id" value="<?= (int)$selectedVariant['color_id'] ?>"><div class="request-field"><label>Color</label><p><?= request_escape($selectedVariant['color']) ?></p><small>Shared photo and color settings are managed in Edit color.</small></div>
                    <div class="request-field"><label for="variant-size">Size</label><input id="variant-size" type="number" name="size_value" min="1" max="99" step="1" required placeholder="e.g. 38" value="<?= $variantValue('size_value',$selectedVariant['eu_size']??'') ?>"><small>Enter the size shown by your supplier. New sizes are saved automatically.</small></div>
                </div>

                <div class="request-two-columns"><div class="request-field"><label for="variant-price">Price (PHP)</label><input id="variant-price" name="variant_price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $variantValue('variant_price',$selectedVariant['price']??$product['base_price']) ?>"><small>Applies only to this color and size.</small></div><div class="request-field"><label>Available stock</label><p><strong><?= (int)($selectedVariant['stock_quantity']??0) ?> pairs</strong> · <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'inventory','variant'=>(int)($selectedVariant['id']??0),'direction'=>'in'])) ?>">Adjust in Inventory</a></p></div></div>
            </div>
        </div>
        <p class="admin-variant-local-error" role="alert" data-variant-photo-error hidden></p>
        <div class="admin-form-actions"><button class="request-primary" type="submit">Save size</button><a class="request-secondary" href="<?= request_escape($variantBase.'#product-variants') ?>">Cancel</a></div>
    </form>
    <?php endif; ?>
    <?php if (!$variants): ?><div class="admin-empty"><h3>No variants yet</h3><p>Add your first color and size so customers can choose this product.</p></div><?php else: ?>
    <?php require __DIR__.'/product-color-list.php'; ?>
    <?php endif; ?>
</section>
<script src="<?= request_escape(app_url('src/js/admin-variants.js?v=3')) ?>" defer></script>
