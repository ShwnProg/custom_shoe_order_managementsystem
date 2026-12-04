<?php
$colorKey=filter_var($_GET['color']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$editingColor=null;foreach($variantColors as $candidate)if((int)$candidate['id']===$colorKey)$editingColor=$candidate;
$colorError=$variantFormError&&($_POST['action']??'')==='save_color';
if($editingColor):
$colorValue=static function($key,$fallback)use($colorError){$value=$colorError?($_POST[$key]??$fallback):$fallback;return request_escape(is_string($value)?$value:'');};
?>
<form method="post" enctype="multipart/form-data" action="<?= request_escape($variantBase.'&color='.$colorKey.'#color-editor') ?>" class="admin-variant-editor" id="color-editor">
<div class="admin-section-heading"><h3>Edit color</h3><p>Changes apply to every size in this color. Size prices and stock stay unchanged.</p></div>
<?php if($colorError): ?><p class="admin-field-error" role="alert"><?= request_escape($variantFormError) ?> If you uploaded a photo, select it again.</p><?php endif; ?>
<input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="action" value="save_color"><input type="hidden" name="color_id" value="<?= (int)$colorKey ?>"><input type="hidden" name="color_version" value="<?= $colorValue('color_version',ProductVariants::colorVersion($editingColor)) ?>">
<div class="request-two-columns"><div><div class="request-field"><label for="color-name">Color name</label><input id="color-name" name="color_name" maxlength="80" required value="<?= $colorValue('color_name',$editingColor['name']) ?>"></div><div class="request-field"><label for="color-swatch">Color swatch</label><input id="color-swatch" type="color" name="color_swatch" required value="<?= $colorValue('color_swatch',$editingColor['swatch_hex']) ?>"></div></div>
<div class="admin-variant-photo"><label for="color-photo">Shared color photo</label><div class="admin-variant-photo__preview"><?php if($colorPhotos[$colorKey]): ?><img src="<?= request_escape($colorPhotos[$colorKey]) ?>" style="<?= request_escape($colorPhotoStyles[$colorKey]) ?>" alt="<?= request_escape($editingColor['name'].' shoe') ?>"><?php else: ?><span>No color photo yet</span><?php endif; ?></div><input id="color-photo" type="file" name="color_photo" accept="image/jpeg,image/png,image/webp" aria-describedby="color-photo-help"><small id="color-photo-help">JPG, PNG or WebP · Up to 2 MB. Leave blank to keep the current photo. One photo is shared across all sizes of this color.</small></div></div>
<div class="admin-form-actions"><button class="request-primary" type="submit">Save color</button><a class="request-secondary" href="<?= request_escape($variantBase.'#product-variants') ?>">Cancel</a></div>
</form>
<?php elseif($colorKey): ?><p class="admin-field-error" role="alert">This color is not available for this product.</p><?php endif; ?>
