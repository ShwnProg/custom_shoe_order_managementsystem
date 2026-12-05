<?php
/**
 * View context supplied by the including page/controller.
 * @var array $product
 * @var int $productId
 * @var string $variantBase
 * @var array $variantColors
 * @var array $variantGroups
 */

$colorMetaById = [];
foreach ($variantColors as $colorRow) {
    $colorMetaById[(int) $colorRow['id']] = $colorRow;
}
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/product-color-list.css?v=6')) ?>">
<div class="product-color-list">
<?php foreach ($variantGroups as $colorId => $colorSizes):
    $first = $colorSizes[0];
    $colorMeta = $colorMetaById[$colorId] ?? null;
    $stock = array_sum(array_column($colorSizes, 'stock_quantity'));
    $stockTone = $stock === 0 ? 'danger' : ($stock <= 5 ? 'warning' : 'success');
    $swatchHex = preg_match('/^#[a-f0-9]{6}$/iD', $first['swatch_hex'] ?? '') ? $first['swatch_hex'] : '#8c6c51';
    $colorVersion = $colorMeta ? ProductVariants::colorVersion($colorMeta) : '';
    $colorHasUploadedPhoto = !empty($colorMeta['has_photo']);
    $prices = array_map(static fn ($r) => (float) $r['price'], $colorSizes);
    $minColorPrice = min($prices);
    $maxColorPrice = max($prices);
    $colorPriceLabel = abs($maxColorPrice - $minColorPrice) >= 0.005
        ? request_money((int) round($minColorPrice * 100)) . ' – ' . request_money((int) round($maxColorPrice * 100))
        : request_money((int) round($minColorPrice * 100));
?>
    <article class="product-color-card" data-color-card="<?= (int) $colorId ?>">
        <header>
            <span class="product-color-card__photo">
                <?php if (!empty($colorPhotos[$colorId])): ?>
                    <img src="<?= request_escape($colorPhotos[$colorId]) ?>" style="<?= request_escape($colorPhotoStyles[$colorId] ?? '') ?>" alt="<?= request_escape($first['color'] . ' shoe') ?>">
                <?php else: ?>
                    <?= customer_icon('products') ?>
                <?php endif; ?>
            </span>
            <div class="product-color-card__name">
                <h3>
                    <span class="product-swatch-dot" style="background:<?= request_escape($swatchHex) ?>" aria-hidden="true"></span>
                    <?= request_escape($first['color']) ?>
                </h3>
                <p>
                    <span><?= count($colorSizes) ?> <?= count($colorSizes) === 1 ? 'size' : 'sizes' ?></span>
                    <span aria-hidden="true">·</span>
                    <span><?= request_escape($colorPriceLabel) ?></span>
                    <span aria-hidden="true">·</span>
                    <span class="ui-badge ui-badge--<?= $stockTone ?>"><?= (int) $stock ?> <?= (int) $stock === 1 ? 'pair' : 'pairs' ?> available</span>
                </p>
            </div>
            <div class="product-color-card__actions">
                <a class="ui-btn--secondary"
                   href="<?= request_escape($variantBase . '&color=' . $colorId . '#color-editor') ?>"
                   data-open-color-edit
                   data-color-id="<?= (int) $colorId ?>"
                   data-color-name="<?= request_escape($first['color']) ?>"
                   data-color-swatch="<?= request_escape($swatchHex) ?>"
                   data-color-version="<?= request_escape($colorVersion) ?>"
                   data-color-photo="<?= request_escape($colorPhotos[$colorId] ?? '') ?>"
                   data-color-photo-style="<?= request_escape($colorPhotoStyles[$colorId] ?? '') ?>"
                   data-color-has-uploaded="<?= $colorHasUploadedPhoto ? '1' : '0' ?>"
                   aria-label="<?= request_escape('Edit color ' . $first['color']) ?>">
                    <?= customer_icon('edit') ?><span>Edit Color</span>
                </a>
                <button type="button" class="ui-btn--secondary" data-toggle-sizes="<?= (int) $colorId ?>" aria-expanded="false" aria-controls="color-sizes-<?= (int) $colorId ?>">
                    <?= customer_icon('grid') ?><span>Manage Sizes</span>
                </button>
                <a class="ui-btn--secondary" href="<?= request_escape(catalog_workspace_url(['view' => 'inventory', 'focus_product' => (int) $productId, 'focus_color' => (int) $colorId])) ?>" aria-label="<?= request_escape('Manage stock for ' . $first['color']) ?>">
                    <?= customer_icon('inventory') ?><span>Manage Stock</span>
                </a>
                <?php if ($colorMeta): ?>
                <form method="post" action="<?= request_escape($variantBase . '#product-variants') ?>">
                    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                    <input type="hidden" name="color_id" value="<?= (int) $colorId ?>">
                    <input type="hidden" name="color_version" value="<?= request_escape($colorVersion) ?>">
                    <input type="hidden" name="expected_variants" value="<?= count($colorSizes) ?>">
                    <button type="submit"
                            class="ui-btn--danger admin-product-delete"
                            name="action"
                            value="delete_color"
                            data-admin-confirm
                            data-product-name="<?= request_escape($product['name'] . ' · ' . $first['color']) ?>"
                            aria-label="<?= request_escape('Delete color ' . $first['color']) ?>">
                        <i class="system-icon fa-regular fa-trash-can" aria-hidden="true"></i><span>Archive</span>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </header>
        <details class="product-color-sizes" id="color-sizes-<?= (int) $colorId ?>" data-color-sizes="<?= (int) $colorId ?>">
            <summary>
                <span><?= count($colorSizes) ?> <?= count($colorSizes) === 1 ? 'size' : 'sizes' ?> in <?= request_escape($first['color']) ?></span>
                <?= customer_icon('chevron') ?>
            </summary>
            <div class="product-color-sizes__toolbar">
                <p>Sizes inherit the default product price unless an override is set.</p>
                <a class="ui-btn--secondary"
                   href="<?= request_escape($variantBase . '&variant=new#add-variant-form') ?>"
                   data-open-variant-add
                   data-preset-color="<?= (int) $colorId ?>">
                    <?= customer_icon('plus') ?><span>Add Size</span>
                </a>
            </div>
            <div class="ui-table-wrap ops-table-wrap">
                <table class="ui-table ops-table">
                    <caption class="sr-only"><?= request_escape($first['color']) ?> sizes and available quantities</caption>
                    <thead>
                        <tr>
                            <th scope="col">Size</th>
                            <th scope="col">Price</th>
                            <th scope="col">Available Stock</th>
                            <th scope="col" class="ui-num">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($colorSizes as $row):
                        $rowStock = (int) $row['stock_quantity'];
                        $rowTone = $rowStock === 0 ? 'danger' : ($rowStock <= 5 ? 'warning' : 'success');
                        $inheritsDefault = !empty($row['inherits_default']);
                        $hasOverride = !$inheritsDefault && ($row['price_override'] ?? null) !== null;
                    ?>
                        <tr>
                            <td><strong>Size <?= (int) $row['eu_size'] ?></strong></td>
                            <td>
                                <span class="product-variant-price"><?= request_money((int) round((float) $row['price'] * 100)) ?></span>
                                <?php if ($hasOverride): ?>
                                    <span class="ui-badge ui-badge--info product-price-tag">Override</span>
                                <?php elseif ($inheritsDefault): ?>
                                    <span class="ui-badge ui-badge--neutral product-price-tag">Default</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="ui-badge ui-badge--<?= $rowTone ?>"><?= $rowStock ?> <?= $rowStock === 1 ? 'pair' : 'pairs' ?></span></td>
                            <td class="ui-num">
                                <div class="ui-row-actions">
                                    <a class="ui-btn--secondary"
                                       href="<?= request_escape($variantBase . '&variant=' . $row['id'] . '#variant-editor') ?>"
                                       data-open-size-edit
                                       data-variant-id="<?= (int) $row['id'] ?>"
                                       data-variant-version="<?= (int) $row['version'] ?>"
                                       data-color-id="<?= (int) $row['color_id'] ?>"
                                       data-color-name="<?= request_escape($row['color']) ?>"
                                       data-size-value="<?= (int) $row['eu_size'] ?>"
                                       data-price-override="<?= request_escape($row['price_override'] !== null ? (string) $row['price_override'] : '') ?>"
                                       data-effective-price="<?= request_escape(number_format((float) $row['price'], 2, '.', '')) ?>"
                                       data-stock-qty="<?= $rowStock ?>"
                                       data-stock-url="<?= request_escape(catalog_workspace_url(['view' => 'inventory', 'variant' => (int) $row['id'], 'direction' => 'in', 'focus_product' => (int) $productId, 'focus_color' => (int) $row['color_id']])) ?>"
                                       aria-label="<?= request_escape('Edit ' . $row['color'] . ' size ' . $row['eu_size']) ?>">
                                        <?= customer_icon('edit') ?><span>Edit Size</span>
                                    </a>
                                    <form method="post" action="<?= request_escape($variantBase . '#product-variants') ?>">
                                        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                                        <input type="hidden" name="variant_id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="variant_version" value="<?= (int) $row['version'] ?>">
                                        <input type="hidden" name="original_stock" value="<?= $rowStock ?>">
                                        <button type="submit"
                                                class="ui-btn--danger admin-product-delete"
                                                name="action"
                                                value="delete_variant"
                                                data-admin-confirm
                                                data-product-name="<?= request_escape($product['name'] . ' · ' . $row['color'] . ' · Size ' . $row['eu_size']) ?>"
                                                aria-label="<?= request_escape('Archive ' . $row['color'] . ' size ' . $row['eu_size']) ?>">
                                            <i class="system-icon fa-regular fa-trash-can" aria-hidden="true"></i><span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    </article>
<?php endforeach; ?>
</div>
