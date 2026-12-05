<?php
/**
 * View context supplied by the including page/controller.
 * @var array $product
 */

$productUrl = $publicCatalog
    ? storefront_url('product', ['slug' => $product['slug']])
    : app_url('views/customer/product.php?slug=' . rawurlencode($product['slug']));
$stock = (int) $product['max_stock'];
$stockStyle = $stock === 0 ? 'out' : ($stock <= 2 ? 'low' : 'in');
$stockLabel = ['out' => 'Sold out', 'low' => 'Few left', 'in' => 'In stock'][$stockStyle];
$category = isset($catalog) && $catalog instanceof Catalog ? $catalog->categorySlug((string) $product['category']) : (Catalog::CATEGORIES[$product['category']] ?? '');
$priceLabel = Catalog::formatPriceRange($product, true);
?>
<li class="product-card<?= $stockStyle === 'out' ? ' is-sold-out' : ($stockStyle === 'low' ? ' is-low-stock' : '') ?>" data-product-id="<?= (int) $product['id'] ?>" data-category="<?= request_escape($category) ?>">
    <a class="product-card__media" href="<?= request_escape($productUrl) ?>">
        <?php if ($product['badge']): ?><span class="badge"><?= request_escape($product['badge']) ?></span><?php endif; ?>
        <img src="<?= request_escape(app_url(Catalog::coverPath($product))) ?>" alt="<?= request_escape($product['name']) ?>" width="1200" height="900" loading="lazy">
    </a>
    <div class="product-card__body">
        <div class="product-card__meta"><span><?= request_escape($product['category']) ?></span><span class="stock stock--<?= $stockStyle ?>"><i aria-hidden="true"></i><?= $stockLabel ?></span></div>
        <div class="product-card__title-row">
            <h3 class="product-card__name"><a href="<?= request_escape($productUrl) ?>"><?= request_escape($product['name']) ?></a></h3>
            <p class="product-card__price"><?= request_escape($priceLabel) ?></p>
        </div>
        <div class="product-card__actions">
            <?php if ($stock === 0): ?>
                <button type="button" class="btn-primary btn-primary--disabled" disabled>Sold out</button>
            <?php else: ?>
                <a class="btn-primary" href="<?= request_escape($productUrl) ?>">Order now</a>
                <form class="product-card__cart" method="get" action="<?= request_escape(app_url($publicCatalog ? 'index.php' : 'views/customer/product.php')) ?>">
                    <?php if ($publicCatalog): ?><input type="hidden" name="page" value="product"><?php endif; ?>
                    <input type="hidden" name="slug" value="<?= request_escape($product['slug']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn-icon" type="submit" aria-label="Choose a size for <?= request_escape($product['name']) ?>" title="Choose a size"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</li>

