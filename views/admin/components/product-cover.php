<aside class="product-editor__photo" aria-labelledby="product-photo-title">
                    <div class="product-editor__photo-heading"><h3 id="product-photo-title">Cover photo</h3><span>Optional</span></div>
                    <div class="product-editor__preview">
                        <img data-product-photo alt="<?= $product?'Current product cover':'Selected product cover' ?>" <?= $product?'src="'.request_escape(app_url(Catalog::coverPath($product))).'"':'hidden' ?>>
                        <div data-product-photo-empty <?= $product?'hidden':'' ?>><?= customer_icon('products') ?><strong>Give your product a first look</strong><span>Add a clear photo of the pair.</span></div>
                    </div>
                    <div class="request-field product-editor__upload"><label for="catalog-cover" class="sr-only">Cover photo</label><input id="catalog-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="catalog-cover-help catalog-cover-status" data-product-file><small id="catalog-cover-help">JPG, PNG or WebP · Up to 2 MB</small></div>
                    <p id="catalog-cover-status" class="product-editor__file-status" role="status" data-product-file-status><?= $productFormError?'Select your photo again if you uploaded one.':($product?'Choose a new photo to replace the cover.':'No cover selected. The product color photo will be used.') ?></p>
                    <button class="product-editor__undo" type="button" data-product-photo-undo hidden>Undo photo change</button>
                    <p class="admin-field-error" role="alert" data-product-photo-error hidden></p>
                    <p class="product-editor__photo-note"><?= $isNew?'Upload a separate cover, or leave this blank to use the product color’s photo.':'Color-specific photos are managed in Colors & sizes → Edit color.' ?></p>
                </aside>
