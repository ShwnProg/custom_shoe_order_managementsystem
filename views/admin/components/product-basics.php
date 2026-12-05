<?php
/**
 * View context supplied by the including page/controller.
 * @var Closure $formValue
 * @var bool $isNew
 */

$categoryOptions = $categories ?? $catalog->categories();
$selectedCategory = $formValue('category', $product['category'] ?? '');
$inheritingCount = (int) ($product['inheriting_count'] ?? 0);
$overrideCount = (int) ($product['override_count'] ?? 0);
if ($isNew) {
    $priceHelp = 'Applied to the first color option and any additional variants without a price override.';
} elseif ($inheritingCount > 0 && $overrideCount > 0) {
    $priceHelp = 'Updating this price updates ' . $inheritingCount . ' ' . ($inheritingCount === 1 ? 'variant' : 'variants') . ' using the default price. ' . $overrideCount . ' custom-priced ' . ($overrideCount === 1 ? 'variant stays' : 'variants stay') . ' unchanged.';
} elseif ($inheritingCount > 0) {
    $priceHelp = 'Updating this price updates all ' . $inheritingCount . ' ' . ($inheritingCount === 1 ? 'variant' : 'variants') . ' inheriting the default price. Existing orders stay unchanged.';
} elseif ($overrideCount > 0) {
    $priceHelp = 'Default for new variants. All ' . $overrideCount . ' existing ' . ($overrideCount === 1 ? 'variant has' : 'variants have') . ' custom price overrides and stay unchanged.';
} else {
    $priceHelp = 'Default price for new variants. Existing order totals never change.';
}
if(empty($catalogCanPrice))$priceHelp=$isNew?'Admin sets the price before this draft is published.':'Price is managed by Admin. Your edits will preserve it.';
?>
<div class="request-field">
    <label for="catalog-name">Product name</label>
    <input id="catalog-name" name="name" maxlength="120" placeholder="e.g. VELTRA Court" required value="<?= $formValue('name', $product['name'] ?? '') ?>" autocomplete="off">
</div>
<div class="request-two-columns">
    <div class="request-field">
        <label for="catalog-category">Category</label>
        <select id="catalog-category" name="category" required>
            <option value="">Choose a category</option>
            <?php foreach ($categoryOptions as $categoryRow):
                $catName = $categoryRow['name'];
            ?>
                <option value="<?= request_escape($catName) ?>" <?= $selectedCategory === request_escape($catName) ? 'selected' : '' ?>><?= request_escape($catName) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="request-field">
        <label for="catalog-price">Default price (PHP)</label>
        <input id="catalog-price" name="price" type="number" min="0" max="99999999.99" step=".01" placeholder="e.g. 2499.00" required <?= empty($catalogCanPrice)?'readonly':'' ?> <?= $productFormError&&str_contains(strtolower($productFormError),'price')?'aria-invalid="true" aria-describedby="catalog-price-help catalog-price-error"':'aria-describedby="catalog-price-help"' ?> value="<?= empty($catalogCanPrice)?request_escape($product['base_price']??'0.00'):$formValue('price', $product['base_price'] ?? '') ?>">
        <small id="catalog-price-help"><?= request_escape($priceHelp) ?></small>
        <?php if($productFormError&&str_contains(strtolower($productFormError),'price')): ?><small class="ui-field-error" id="catalog-price-error" role="alert"><?= request_escape($productFormError) ?></small><?php endif; ?>
    </div>
</div>
