<?php
$variantBase = $catalogUrl . '&product=' . $productId;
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
?>
<section class="request-panel admin-variants" id="product-variants" aria-labelledby="variant-heading">
    <header class="admin-section-heading admin-section-heading--split"><div><p class="admin-eyebrow">COLORS, SIZES &amp; PHOTOS</p><h2 id="variant-heading">Product variants <span class="admin-variant-count"><?= count($variants) ?></span></h2><p>Each variant is one color and size. Manage its price, stock and color photo here.</p></div><a class="request-primary" href="<?= request_escape($variantBase.'&variant=new#variant-editor') ?>"><?= customer_icon('plus') ?> Add variant</a></header>
    <?php if ($variantFormError): ?><p class="request-notice" role="alert"><?= request_escape($variantFormError) ?></p><?php endif; ?>
    <?php if ($variantEditing): ?>
    <form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase.'&variant='.$variantKey.'#variant-editor') ?>" class="admin-variant-editor" id="variant-editor" data-variant-editor>
        <div class="admin-section-heading"><h3><?= $selectedVariant ? 'Edit variant' : 'Add a variant' ?></h3><p>Choose a color and size, then set the price and available stock.</p></div>
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_variant">
        <input type="hidden" name="variant_id" value="<?= (int)($selectedVariant['id']??0) ?>">
        <input type="hidden" name="variant_version" value="<?= $variantValue('variant_version',$selectedVariant['version']??1) ?>">
        <input type="hidden" name="original_stock" value="<?= $variantValue('original_stock',$selectedVariant['stock_quantity']??0) ?>">
        <div class="admin-variant-editor__layout">
            <div>
                <div class="request-two-columns">
                    <div class="request-field"><label for="variant-color">Color</label><select id="variant-color" name="color_id" required data-variant-color><option value="">Select a color</option><?php foreach ($variantColors as $colorRow): ?><option value="<?= (int)$colorRow['id'] ?>" data-photo="<?= request_escape($colorPhotos[(int)$colorRow['id']]) ?>" data-photo-style="<?= request_escape($colorPhotoStyles[(int)$colorRow['id']]) ?>" <?= $variantValue('color_id',$selectedVariant['color_id']??'')===(string)$colorRow['id']?'selected':'' ?>><?= request_escape($colorRow['name']) ?></option><?php endforeach; ?><option value="new" <?= $variantValue('color_id')==='new'?'selected':'' ?>>+ Add a new color</option></select></div>
                    <div class="request-field"><label for="variant-size">Size</label><select id="variant-size" name="size_id" required><option value="">Select a size</option><?php foreach ($variantSizes as $sizeRow): ?><option value="<?= (int)$sizeRow['id'] ?>" <?= $variantValue('size_id',$selectedVariant['size_id']??'')===(string)$sizeRow['id']?'selected':'' ?>>Size <?= (int)$sizeRow['eu_size'] ?></option><?php endforeach; ?></select></div>
                </div>
                <fieldset class="admin-variant-new-color" data-new-color><legend>New color</legend><div class="request-two-columns"><div class="request-field"><label for="variant-color-name">Color name</label><input id="variant-color-name" name="new_color_name" maxlength="80" value="<?= $variantValue('new_color_name') ?>" placeholder="e.g. Brown"></div><div class="request-field"><label for="variant-swatch">Color swatch</label><input type="color" id="variant-swatch" name="new_color_swatch" value="<?= $variantValue('new_color_swatch','#8c6c51') ?>"></div></div></fieldset>
                <div class="request-two-columns"><div class="request-field"><label for="variant-price">Price (PHP)</label><input id="variant-price" name="variant_price" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $variantValue('variant_price',$selectedVariant['price']??$product['base_price']) ?>"></div><div class="request-field"><label for="variant-stock">Available stock</label><input id="variant-stock" name="variant_stock" type="number" min="0" max="99999" step="1" required value="<?= $variantValue('variant_stock',$selectedVariant['stock_quantity']??0) ?>"></div></div>
                <?php if ($selectedVariant): ?><div class="request-field"><label for="variant-stock-reason">Reason for stock change</label><input id="variant-stock-reason" name="stock_reason" maxlength="1500" value="<?= $variantValue('stock_reason') ?>" placeholder="Required only when changing stock"></div><?php endif; ?>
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
    <div class="admin-toolbar"><div class="admin-field"><label for="variant-search">Find a variant</label><input id="variant-search" type="search" placeholder="Search by color or size" data-admin-local-search="variant-records" data-empty="variant-search-empty" aria-describedby="variant-search-count"></div><button class="request-secondary" type="button" data-search-reset="variant-search">Reset</button></div><p class="admin-results-bar" id="variant-search-count" role="status"><?= count($variants) ?> variants</p>
    <div class="ops-table-wrap"><table class="ops-table admin-variants-table"><caption class="sr-only">Product variants with color, size, price, stock and actions</caption><thead><tr><th scope="col">Color</th><th scope="col">Size</th><th scope="col">Price</th><th scope="col">Stock</th><th scope="col">Actions</th></tr></thead><tbody id="variant-records">
    <?php foreach ($variants as $row): ?>
        <tr data-search-row><td><div class="admin-variant-color"><?php if($colorPhotos[(int)$row['color_id']]): ?><span class="admin-variant-thumb"><img src="<?= request_escape($colorPhotos[(int)$row['color_id']]) ?>" style="<?= request_escape($colorPhotoStyles[(int)$row['color_id']]) ?>" alt="<?= request_escape($row['color'].' shoe') ?>" width="58" height="44"></span><?php endif; ?><div><strong><?= request_escape($row['color']) ?></strong><small><?= $row['has_photo']?'Color photo uploaded':($colorPhotos[(int)$row['color_id']]?'Catalog photo · Replace in Edit':'Add a photo in Edit') ?></small></div></div></td><td>Size <?= (int)$row['eu_size'] ?></td><td><?= request_money((int)round((float)$row['price']*100)) ?></td><td><span class="admin-variant-stock<?= (int)$row['stock_quantity']===0?' is-empty':'' ?>"><?= (int)$row['stock_quantity'] ?> <?= (int)$row['stock_quantity']===0?'· Out of stock':'available' ?></span></td><td><div class="admin-product-actions"><a class="admin-row-link" href="<?= request_escape($variantBase.'&variant='.$row['id'].'#variant-editor') ?>" aria-label="<?= request_escape('Edit '.$row['color'].' size '.$row['eu_size']) ?>"><?= customer_icon('edit') ?> Edit</a><form method="post" action="<?= request_escape($variantBase.'#product-variants') ?>"><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="variant_id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="variant_version" value="<?= (int)$row['version'] ?>"><input type="hidden" name="original_stock" value="<?= (int)$row['stock_quantity'] ?>"><button class="admin-product-delete" name="action" value="delete_variant" data-admin-confirm data-product-name="<?= request_escape($row['color'].' · Size '.$row['eu_size']) ?>" aria-label="<?= request_escape('Delete '.$row['color'].' size '.$row['eu_size']) ?>"><i class="system-icon fa-regular fa-trash-can" aria-hidden="true"></i>Delete</button></form></div></td></tr>
    <?php endforeach; ?></tbody></table></div><p class="admin-empty" id="variant-search-empty" hidden>No variants match your search. Try another color or size.</p>
    <?php endif; ?>
</section>
<script src="<?= request_escape(app_url('src/js/admin-variants.js?v=1')) ?>" defer></script>
