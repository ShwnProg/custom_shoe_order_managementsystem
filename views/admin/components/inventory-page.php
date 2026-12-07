<?php
/** Render the complete inventory view model from inventory-controller.php. */
return static function (
    PDO $conn,
    array $currentUser,
    int $focusProduct,
    array|false|null $focusStock,
    int $focusTemplate,
    ?array $focusTemplateData,
    int $historyCount,
    int $historyPage,
    array $historyRows,
    bool $inventoryCanMove,
    ?string $inventoryError,
    AdminOperations $inventoryOps,
    string $inventoryTab,
    string $inventoryUrl,
    string $inventoryView,
    int $selectedId,
    array|false|null $selectedStock,
    int $stockCount,
    string $stockDirection,
    string $stockFilter,
    Closure $stockLink,
    int $stockPage,
    array $stockPhotos,
    int $stockProductCount,
    array $stockProducts,
    array $stockRows,
    string $stockSearch,
    string $stockSource,
    array $stockSummary,
    bool $templateInventoryReady,
    array $templateStockGroups,
    array $templateSummary,
): void {
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/inventory.css?v=17')) ?>">
<?php if($inventoryCanMove): ?>
<template data-stock-modal-template>
<form method="post" action="<?= request_escape($stockLink()) ?>" class="stock-modal-form">
<input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="variant_id"><input type="hidden" name="direction"><input type="hidden" name="expected_stock"><input type="hidden" name="submission_key">
<div class="stock-modal-context"><span class="stock-modal-context-label">Selected variant</span><p class="stock-modal-product" data-modal-product></p></div><p class="stock-modal-error" data-modal-error role="alert" hidden></p>
<fieldset class="stock-modal-direction"><legend>What would you like to do?</legend><label><input type="radio" name="movement_choice" value="in" checked><span class="stock-choice-symbol" aria-hidden="true">+</span><span><strong>Stock In</strong><small>Add pairs</small></span></label><label><input type="radio" name="movement_choice" value="out"><span class="stock-choice-symbol" aria-hidden="true">−</span><span><strong>Stock Out</strong><small>Remove pairs</small></span></label></fieldset>
<div class="stock-modal-balance"><div><span>Current stock</span><strong data-modal-before></strong></div><span aria-hidden="true">→</span><div><span>After adjustment</span><strong data-modal-after aria-live="polite">—</strong></div></div>
<div class="stock-modal-field"><label for="stock-modal-quantity" data-modal-quantity-label>Quantity</label><input id="stock-modal-quantity" name="quantity" type="number" min="1" step="1" required placeholder="Enter number of pairs" aria-describedby="stock-modal-quantity-help"><small id="stock-modal-quantity-help" data-modal-help></small></div>
<div class="stock-modal-field"><label for="stock-modal-reason">Reason for adjustment</label><input id="stock-modal-reason" name="reason" maxlength="1500" required placeholder="e.g. New delivery"><small>Saved in Movement History with your name and date.</small></div>
<div class="stock-modal-actions"><button class="ui-btn--secondary request-secondary" type="button" data-modal-cancel>Cancel</button><button class="veltra-message-button" type="submit" data-modal-save>Save stock movement</button></div>
</form>
</template>
<?php if ($templateInventoryReady): ?>
<template data-template-stock-modal>
<form method="post" action="<?= request_escape($stockLink()) ?>" class="stock-modal-form">
<input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="item_type" value="template"><input type="hidden" name="template_id"><input type="hidden" name="eu_size"><input type="hidden" name="direction"><input type="hidden" name="expected_stock"><input type="hidden" name="submission_key">
<div class="stock-modal-context"><span class="stock-modal-context-label">3D Template size</span><p class="stock-modal-product" data-modal-product></p></div><p class="stock-modal-error" data-modal-error role="alert" hidden></p>
<fieldset class="stock-modal-direction"><legend>What would you like to do?</legend><label><input type="radio" name="movement_choice" value="in" checked><span class="stock-choice-symbol" aria-hidden="true">+</span><span><strong>Stock In</strong><small>Add blank pairs</small></span></label><label><input type="radio" name="movement_choice" value="out"><span class="stock-choice-symbol" aria-hidden="true">−</span><span><strong>Stock Out</strong><small>Remove pairs</small></span></label></fieldset>
<div class="stock-modal-balance"><div><span>Current stock</span><strong data-modal-before></strong></div><span aria-hidden="true">→</span><div><span>After adjustment</span><strong data-modal-after aria-live="polite">—</strong></div></div>
<div class="stock-modal-field"><label for="stock-modal-quantity" data-modal-quantity-label>Quantity</label><input id="stock-modal-quantity" name="quantity" type="number" min="1" step="1" required placeholder="Enter number of pairs" aria-describedby="stock-modal-quantity-help"><small id="stock-modal-quantity-help" data-modal-help></small></div>
<div class="stock-modal-field"><label for="stock-modal-reason">Reason for adjustment</label><input id="stock-modal-reason" name="reason" maxlength="1500" required placeholder="e.g. Restocked blank pairs"><small>Saved in Movement History with your name and date.</small></div>
<div class="stock-modal-actions"><button class="ui-btn--secondary request-secondary" type="button" data-modal-cancel>Cancel</button><button class="veltra-message-button" type="submit" data-modal-save>Save stock movement</button></div>
</form>
</template>
<?php endif; ?>
<?php else: ?><p class="workflow-help" role="status">View-only inventory. Contact Admin for stock adjustments.</p><?php endif; ?>

<?php if ($inventoryError): ?>
<p hidden data-admin-message="error" class="request-notice" role="alert"><?= request_escape($inventoryError) ?></p>
<noscript><p class="request-notice"><?= request_escape($inventoryError) ?></p></noscript>
<?php endif; ?>

<?php if (!Inventory::installed($conn)): ?>
<p class="request-notice" role="alert">Inventory setup is pending. Apply the latest database migration before changing stock.</p>
<?php endif; ?>

<dl class="ui-kpi-grid inventory-summary">
    <div class="ui-kpi-card">
        <dt><?= $stockSource === 'templates' ? 'Blank pairs available' : 'Available pairs' ?></dt>
        <dd><?= number_format((int) $stockSummary['quantity']) ?></dd>
    </div>
    <div class="ui-kpi-card">
        <dt><?= $stockSource === 'templates' ? 'Template sizes' : 'Color / size variants' ?></dt>
        <dd><?= number_format((int) $stockSummary['variants']) ?></dd>
    </div>
    <div class="ui-kpi-card<?= (int) $stockSummary['empty_count'] > 0 ? ' is-alert' : '' ?>">
        <dt>Out of stock</dt>
        <dd><?= number_format((int) $stockSummary['empty_count']) ?></dd>
    </div>
</dl>

<?php if ($inventoryCanMove && $selectedStock): ?>
<section class="request-panel inventory-adjustment" id="stock-adjustment" data-stock-fallback hidden>
    <noscript><style>[data-stock-fallback][hidden]{display:block!important}</style></noscript>
    <header class="admin-section-heading">
        <p class="admin-eyebrow"><?= $stockDirection === 'in' ? 'STOCK IN' : 'STOCK OUT' ?></p>
        <h2><?= request_escape($selectedStock['name']) ?></h2>
        <p><?= request_escape($selectedStock['color']) ?> · Size <?= (int) $selectedStock['eu_size'] ?> · <strong><?= (int) $selectedStock['stock_quantity'] ?> pairs available</strong></p>
    </header>
    <form method="post" action="<?= request_escape($stockLink(['variant' => $selectedId, 'direction' => $stockDirection])) ?>" data-stock-adjustment data-stock="<?= (int) $selectedStock['stock_quantity'] ?>" data-direction="<?= $stockDirection ?>" data-label="<?= request_escape($selectedStock['name'] . ' · ' . $selectedStock['color'] . ' · Size ' . $selectedStock['eu_size']) ?>">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
        <input type="hidden" name="variant_id" value="<?= $selectedId ?>">
        <input type="hidden" name="expected_stock" value="<?= (int) $selectedStock['stock_quantity'] ?>">
        <input type="hidden" name="submission_key" value="<?= request_escape($inventoryError && is_string($_POST['submission_key'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $_POST['submission_key']) ? $_POST['submission_key'] : bin2hex(random_bytes(16))) ?>">
        <div class="request-field">
            <label for="stock-fallback-direction">Adjustment type</label>
            <select id="stock-fallback-direction" name="direction">
                <option value="in" <?= $stockDirection === 'in' ? 'selected' : '' ?> <?= (int) $selectedStock['stock_quantity'] >= 99999 ? 'disabled' : '' ?>>Stock In — add pairs</option>
                <option value="out" <?= $stockDirection === 'out' ? 'selected' : '' ?> <?= (int) $selectedStock['stock_quantity'] === 0 ? 'disabled' : '' ?>>Stock Out — remove pairs</option>
            </select>
        </div>
        <div class="request-two-columns">
            <div class="request-field">
                <label for="stock-quantity">Quantity (pairs)</label>
                <input id="stock-quantity" name="quantity" type="number" min="1" max="99999" step="1" required value="<?= $inventoryError ? request_escape(is_scalar($_POST['quantity'] ?? null) ? (string) $_POST['quantity'] : '') : '' ?>">
                <small data-stock-result role="status">Enter a quantity to see the resulting stock.</small>
            </div>
            <div class="request-field">
                <label for="stock-reason">Reason</label>
                <input id="stock-reason" name="reason" maxlength="1500" placeholder="<?= $stockDirection === 'in' ? 'e.g. New delivery from supplier' : 'e.g. Damaged pair removed' ?>" required value="<?= $inventoryError ? request_escape(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '') : '' ?>">
                <small>Saved with your name and the movement date.</small>
            </div>
        </div>
        <div class="admin-form-actions">
            <button class="ui-btn--primary" type="submit">Save stock movement</button>
            <a class="ui-btn--secondary" href="<?= request_escape($stockLink()) ?>">Cancel</a>
        </div>
    </form>
</section>
<?php endif; ?>

<?php if ($focusStock && isset($stockProducts[$focusProduct])): ?>
<div class="inventory-focus-notice" role="status">
    <p><strong>Focused product</strong><span><?= request_escape($focusStock['name'] . ' · ' . $focusStock['color']) ?></span></p>
    <a class="ui-btn--ghost" href="<?= request_escape($inventoryUrl) ?>">Clear highlight</a>
</div>
<?php elseif ($focusTemplateData): ?>
<div class="inventory-focus-notice" role="status">
    <p><strong>Focused 3D template</strong><span><?= request_escape($focusTemplateData['name']) ?></span></p>
    <a class="ui-btn--ghost" href="<?= request_escape($inventoryUrl) ?>">Clear highlight</a>
</div>
<?php endif; ?>

<nav class="inventory-tabs" aria-label="Inventory views">
    <a href="<?= request_escape($stockLink(['tab' => 'stock'])) ?>" <?= $inventoryTab === 'stock' ? 'aria-current="page"' : '' ?>><?= customer_icon('inventory') ?><span>Available stock</span></a>
    <a href="<?= request_escape($stockLink(['tab' => 'history'])) ?>" <?= $inventoryTab === 'history' ? 'aria-current="page"' : '' ?>><?= customer_icon('clock') ?><span>Movement history</span></a>
</nav>

<section class="inventory-stock-view" <?= $inventoryTab !== 'stock' ? 'hidden' : '' ?>>
    <form method="get" class="inventory-toolbar">
        <input type="hidden" name="view" value="<?= request_escape($inventoryView) ?>">
        <div class="inventory-toolbar__controls">
            <div class="admin-search">
                <label class="sr-only" for="inventory-search"><?= $stockSource === 'templates' ? 'Find a 3D template or size' : 'Find a product, color, size, or SKU' ?></label>
                <?= customer_icon('search') ?>
                <input id="inventory-search" name="q" type="search" maxlength="100" value="<?= request_escape($stockSearch) ?>" placeholder="<?= $stockSource === 'templates' ? 'Search template name or EU size...' : 'Search product, color, size, or SKU...' ?>">
            </div>
            <div class="inventory-toolbar__filter">
                <label class="sr-only" for="inventory-filter">Availability</label>
                <select id="inventory-filter" name="stock" aria-label="Filter by availability">
                    <?php foreach (['all' => 'All availability', 'low' => 'Low stock (1–5 pairs)', 'out' => 'Out of stock'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $stockFilter === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="ui-btn--primary">Apply</button>
            <?php if ($stockSearch !== '' || $stockFilter !== 'all'): ?>
                <a class="ui-btn--ghost" href="<?= request_escape($inventoryUrl) ?>">Reset</a>
            <?php endif; ?>
        </div>
        <div class="inventory-toolbar__right">
            <p class="inventory-toolbar__meta">
                <?php if ($stockSource === 'templates'): ?>
                    <?= count($templateStockGroups) ?> <?= count($templateStockGroups) === 1 ? 'template' : 'templates' ?> · <?= (int) $templateSummary['variants'] ?> sizes<?= $stockSearch !== '' || $stockFilter !== 'all' ? ' matching your filters' : '' ?>
                <?php else: ?>
                    <?= $stockProductCount ?> <?= $stockProductCount === 1 ? 'product' : 'products' ?> · <?= $stockCount ?> combinations<?= $stockSearch !== '' || $stockFilter !== 'all' ? ' matching your filters' : '' ?>
                <?php endif; ?>
            </p>
            <?php if ($stockSource === 'templates' && AdminAccess::allowed($conn, (int) $currentUser['user_id'])): ?>
                <a class="inventory-group-link" href="<?= request_escape(admin_request_url(['view' => 'templates'])) ?>">Configure templates <?= customer_icon('arrow') ?></a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!$stockRows && !$templateStockGroups): ?>
    <div class="ui-empty-card">
        <h2><?= $stockSource === 'templates' ? 'No matching 3D templates' : 'No matching products' ?></h2>
        <p><?= $stockSource === 'templates' ? 'Try another search or availability filter, or adjust template availability in 3D Templates.' : ($inventoryCanMove ? 'Try another search or availability filter, or add colors and sizes in Products.' : 'Try another search or availability filter. Ask Admin to add or update products.') ?></p>
        <?php if ($stockSource === 'templates' && AdminAccess::allowed($conn, (int) $currentUser['user_id'])): ?>
            <a class="ui-btn--primary" href="<?= request_escape(admin_request_url(['view' => 'templates'])) ?>">Open 3D Templates</a>
        <?php elseif ($stockSource !== 'templates' && CatalogAccess::allowed($conn, (int) $currentUser['user_id'])): ?>
            <a class="ui-btn--primary" href="<?= request_escape(catalog_workspace_url(['view' => 'products'])) ?>">Open Products</a>
        <?php endif; ?>
    </div>
    <?php else: ?>
    <?php if ($templateInventoryReady && $templateStockGroups): ?>
    <div class="inventory-products">
        <?php foreach ($templateStockGroups as $tplId => $tplGroup):
            $tplSizes = $tplGroup['sizes'];
            $tplPairs = (int) array_sum(array_column($tplSizes, 'stock_quantity'));
            $tplLow = count(array_filter($tplSizes, static fn ($r) => (int) $r['stock_quantity'] > 0 && (int) $r['stock_quantity'] <= 5));
            $tplEmpty = count(array_filter($tplSizes, static fn ($r) => (int) $r['stock_quantity'] === 0));
            $isTplTarget = $focusTemplate === $tplId;
            $openTpl = $isTplTarget || $stockSource === 'templates';
        ?>
            <details <?= $openTpl ? 'open' : '' ?> class="inventory-product<?= $isTplTarget ? ' is-stock-target' : '' ?>" data-inventory-template="<?= (int) $tplId ?>" <?= $isTplTarget ? 'data-stock-target-template="' . (int) $tplId . '"' : '' ?> aria-labelledby="stock-template-<?= (int) $tplId ?>">
                <summary class="inventory-product-heading">
                    <span class="inventory-product-thumbnail" aria-hidden="true"><img loading="lazy" src="<?= request_escape(app_url($tplGroup['preview'])) ?>" alt=""></span>
                    <div class="inventory-product-identity">
                        <div class="inventory-title-badges">
                            <?php if ($isTplTarget): ?><span class="inventory-focus-label">Selected template</span><?php endif; ?>
                            <span class="inventory-template-pill">3D Template</span>
                            <?php if (!$tplGroup['availableForNew']): ?><span class="inventory-template-pill is-paused">Paused</span><?php endif; ?>
                        </div>
                        <h2 id="stock-template-<?= (int) $tplId ?>"><?= request_escape($tplGroup['name']) ?></h2>
                        <div class="inventory-product-subrow">
                            <p><?= count($tplSizes) ?> <?= count($tplSizes) === 1 ? 'size' : 'sizes' ?><?= $stockSearch !== '' || $stockFilter !== 'all' ? ' matching filters' : '' ?></p>
                            <div class="inventory-stock-status">
                                <?php if ($tplPairs === 0): ?>
                                    <span class="inventory-status is-empty">Out of stock</span>
                                <?php else: ?>
                                    <?php if ($tplLow): ?><span class="inventory-status is-low"><?= $tplLow ?> low stock</span><?php endif; ?>
                                    <?php if ($tplEmpty): ?><span class="inventory-status is-empty"><?= $tplEmpty ?> out of stock</span><?php endif; ?>
                                    <?php if (!$tplLow && !$tplEmpty): ?><span class="inventory-status is-available">All in stock</span><?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="inventory-product-total">
                        <strong><?= $tplPairs ?></strong>
                        <span>pairs available</span>
                    </div>
                    <span class="inventory-disclosure">
                        <span class="inventory-when-closed">View sizes</span>
                        <span class="inventory-when-open">Hide sizes</span>
                        <span class="inventory-expand" aria-hidden="true"><?= customer_icon('chevron') ?></span>
                    </span>
                </summary>
                <section class="inventory-color-panel inventory-template-panel" aria-label="<?= request_escape($tplGroup['name'] . ' sizes') ?>">
                    <aside class="inventory-color-preview">
                        <div class="inventory-shoe-image">
                            <img loading="lazy" src="<?= request_escape(app_url($tplGroup['preview'])) ?>" alt="<?= request_escape($tplGroup['name']) ?>">
                        </div>
                        <div class="inventory-color-caption">
                            <h3>Blank 3D pair</h3>
                            <p class="inventory-color-caption-meta"><?= $tplPairs ?> <?= $tplPairs === 1 ? 'pair' : 'pairs' ?> available</p>
                            <?php if (AdminAccess::allowed($conn, (int) $currentUser['user_id'])): ?>
                                <a class="inventory-template-config-link" href="<?= request_escape(admin_request_url(['view' => 'templates']) . '&template_id=' . (int) $tplId . '#tpl-sec-stock') ?>">Open template settings →</a>
                            <?php endif; ?>
                        </div>
                    </aside>
                    <div class="inventory-size-wrap">
                        <header class="inventory-sizes-heading">
                            <h3>Sizes <span class="inventory-size-count"><?= count($tplSizes) ?></span></h3>
                            <p><?= $inventoryCanMove ? 'Choose a size to add or remove blank pairs.' : 'Available blank pairs by size.' ?></p>
                        </header>
                        <ul class="inventory-size-grid" aria-label="<?= request_escape($tplGroup['name'] . ' stock by size') ?>">
                            <?php foreach ($tplSizes as $row):
                                $quantity = (int) $row['stock_quantity'];
                                $euSize = (int) $row['eu_size'];
                                $tileState = $quantity === 0 ? 'is-empty' : ($quantity <= 5 ? 'is-low' : 'is-ok');
                            ?>
                            <li class="inventory-size-card <?= $tileState ?>">
                                <div class="inventory-size-card-top">
                                    <div class="inventory-size-number">
                                        <span class="sr-only">Size</span>
                                        <strong><?= $euSize ?></strong>
                                    </div>
                                    <span class="inventory-qty-pill <?= $tileState ?>" title="<?= $quantity ?> pairs available">
                                        <strong><?= $quantity ?></strong>
                                        <small><?= $quantity === 1 ? 'pair' : 'pairs' ?></small>
                                    </span>
                                </div>
                                <p class="inventory-size-status<?= $quantity > 5 ? ' is-normal' : '' ?>"><?= $quantity === 0 ? 'Out of stock' : ($quantity <= 5 ? 'Low stock' : '<span class="sr-only">In stock</span>') ?></p>
                                <?php if ($inventoryCanMove): ?>
                                <button type="button" class="inventory-adjust-link" data-template-stock-open data-template-id="<?= (int) $tplId ?>" data-eu-size="<?= $euSize ?>" data-stock="<?= $quantity ?>" data-label="<?= request_escape($tplGroup['name'] . ' · Size ' . $euSize) ?>" aria-label="<?= request_escape('Adjust stock for ' . $tplGroup['name'] . ' size ' . $euSize) ?>">
                                    <span class="sr-only">Adjust stock</span>
                                    <span class="inventory-adjust-arrow" aria-hidden="true"><?= customer_icon('edit') ?></span>
                                </button>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>
            </details>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($stockRows): ?>
    <div class="inventory-products">
    <?php $stockProductIndex = 0; foreach ($stockProducts as $productId => $stockProduct):
        $productRows = array_merge(...array_values($stockProduct['colors']));
        $pairs = array_sum(array_column($productRows, 'stock_quantity'));
        $low = count(array_filter($productRows, static fn ($r) => (int) $r['stock_quantity'] > 0 && (int) $r['stock_quantity'] <= 5));
        $empty = count(array_filter($productRows, static fn ($r) => (int) $r['stock_quantity'] === 0));
        $uniqueSizes = count(array_unique(array_column($productRows, 'size_id')));
        $firstColorId = array_key_first($stockProduct['colors']);
        $headerPhoto = $stockPhotos[$firstColorId];
        $headerImage = $headerPhoto['has_photo'] ? app_url('controllers/color_photo.php?id=' . (int) $firstColorId) : app_url($headerPhoto['original_image'] ?: Catalog::PLACEHOLDER);
        $headerImageStyle = !$headerPhoto['has_photo'] && $headerPhoto['sprite_row'] !== null ? 'position:absolute;max-width:none;width:300%;height:300%;object-fit:fill;left:' . (-100 * (int) $headerPhoto['sprite_column']) . '%;top:' . (-100 * (int) $headerPhoto['sprite_row']) . '%' : '';
    ?>
        <details <?= $focusStock ? (($productId === $focusProduct) ? 'open' : '') : ($stockProductIndex++ === 0 ? 'open' : '') ?> class="inventory-product<?= $focusStock && $productId === $focusProduct ? ' is-stock-target' : '' ?>" data-inventory-product="<?= (int) $productId ?>" <?= $focusStock && $productId === $focusProduct ? 'data-stock-target-color="' . (int) $focusStock['color_id'] . '"' : '' ?> aria-labelledby="stock-product-<?= (int) $productId ?>">
            <summary class="inventory-product-heading">
                <span class="inventory-product-thumbnail" aria-hidden="true"><img loading="lazy" src="<?= request_escape($headerImage) ?>" style="<?= request_escape($headerImageStyle) ?>" alt="" data-stock-thumbnail></span>
                <div class="inventory-product-identity">
                    <?php if ($focusStock && $productId === $focusProduct): ?><span class="inventory-focus-label">Selected product</span><?php endif; ?>
                    <h2 id="stock-product-<?= (int) $productId ?>"><?= request_escape($stockProduct['name']) ?></h2>
                    <div class="inventory-product-subrow">
                        <p><?= count($stockProduct['colors']) ?> <?= count($stockProduct['colors']) === 1 ? 'color' : 'colors' ?> <span aria-hidden="true">·</span> <?= $uniqueSizes ?> <?= $uniqueSizes === 1 ? 'size' : 'sizes' ?><?= $stockSearch !== '' || $stockFilter !== 'all' ? ' matching filters' : '' ?></p>
                        <div class="inventory-stock-status">
                            <?php if ($pairs === 0): ?>
                                <span class="inventory-status is-empty">Out of stock</span>
                            <?php else: ?>
                                <?php if ($low): ?><span class="inventory-status is-low" title="Color and size combinations with 1–5 pairs available"><?= $low ?> low stock<span class="sr-only"> color and size options</span></span><?php endif; ?>
                                <?php if ($empty): ?><span class="inventory-status is-empty" title="Color and size combinations with no pairs available"><?= $empty ?> out of stock<span class="sr-only"> color and size options</span></span><?php endif; ?>
                                <?php if (!$low && !$empty): ?><span class="inventory-status is-available">All in stock</span><?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="inventory-product-total">
                    <strong><?= (int) $pairs ?></strong>
                    <span>pairs available</span>
                </div>
                <span class="inventory-disclosure">
                    <span class="inventory-when-closed">View sizes</span>
                    <span class="inventory-when-open">Hide sizes</span>
                    <span class="inventory-expand" aria-hidden="true"><?= customer_icon('chevron') ?></span>
                </span>
            </summary>

            <div class="inventory-color-bar">
                <span class="inventory-color-bar__label">Color</span>
                <div class="inventory-color-options" role="group" aria-label="<?= request_escape('Choose color for ' . $stockProduct['name']) ?>">
                    <?php foreach ($stockProduct['colors'] as $colorId => $sizes):
                        $first = $sizes[0];
                        $swatch = preg_match('/^#[a-f0-9]{6}$/iD', $first['swatch_hex'] ?? '') ? $first['swatch_hex'] : '#eeeeea';
                        $colorPairs = array_sum(array_column($sizes, 'stock_quantity'));
                    ?>
                        <button type="button" class="inventory-color-option" data-stock-color="<?= (int) $colorId ?>" aria-controls="stock-color-<?= (int) $colorId ?>" aria-pressed="false">
                            <span class="inventory-color-dot" style="background:<?= request_escape($swatch) ?>" aria-hidden="true"></span>
                            <span class="inventory-color-label"><?= request_escape($first['color']) ?></span>
                            <span class="inventory-color-count"><?= (int) $colorPairs ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php foreach ($stockProduct['colors'] as $colorId => $sizes):
                $first = $sizes[0];
                $swatch = preg_match('/^#[a-f0-9]{6}$/iD', $first['swatch_hex'] ?? '') ? $first['swatch_hex'] : '#eeeeea';
                $photo = $stockPhotos[$colorId];
                $image = $photo['has_photo'] ? app_url('controllers/color_photo.php?id=' . (int) $colorId) : app_url($photo['original_image'] ?: Catalog::PLACEHOLDER);
                $photoStyle = !$photo['has_photo'] && $photo['sprite_row'] !== null ? 'position:absolute;max-width:none;width:300%;height:300%;object-fit:fill;left:' . (-100 * (int) $photo['sprite_column']) . '%;top:' . (-100 * (int) $photo['sprite_row']) . '%' : '';
                $colorPairs = (int) array_sum(array_column($sizes, 'stock_quantity'));
            ?>
            <section class="inventory-color-panel" id="stock-color-<?= (int) $colorId ?>" data-stock-color-panel="<?= (int) $colorId ?>" aria-label="<?= request_escape($first['color'] . ' sizes') ?>">
                <aside class="inventory-color-preview">
                    <div class="inventory-shoe-image">
                        <img loading="lazy" src="<?= request_escape($image) ?>" style="<?= request_escape($photoStyle) ?>" alt="<?= request_escape($stockProduct['name'] . ' in ' . $first['color']) ?>">
                    </div>
                    <div class="inventory-color-caption">
                        <h3><?= request_escape($first['color']) ?></h3>
                        <p class="inventory-color-caption-meta"><?= $colorPairs ?> <?= $colorPairs===1?'pair':'pairs' ?> available</p>
                    </div>
                </aside>
                <div class="inventory-size-wrap">
                    <header class="inventory-sizes-heading">
                        <h3>Sizes <span class="inventory-size-count"><?= count($sizes) ?></span></h3>
                        <p><?= $inventoryCanMove?'Choose a size to adjust stock.':'Available pairs by size.' ?></p>
                    </header>
                    <ul class="inventory-size-grid" aria-label="<?= request_escape($stockProduct['name'] . ' ' . $first['color'] . ' stock by size') ?>">
                        <?php foreach ($sizes as $row):
                            $quantity = (int) $row['stock_quantity'];
                            $tileState = $quantity === 0 ? 'is-empty' : ($quantity <= 5 ? 'is-low' : 'is-ok');
                        ?>
                        <li class="inventory-size-card <?= $tileState ?>">
                            <div class="inventory-size-card-top">
                                <div class="inventory-size-number">
                                    <span class="sr-only">Size</span>
                                    <strong><?= (int) $row['eu_size'] ?></strong>
                                </div>
                                <span class="inventory-qty-pill <?= $tileState ?>" title="<?= $quantity ?> pairs available">
                                    <strong><?= $quantity ?></strong>
                                    <small><?= $quantity === 1 ? 'pair' : 'pairs' ?></small>
                                </span>
                            </div>
                            <p class="inventory-size-status<?= $quantity>5?' is-normal':'' ?>"><?= $quantity === 0 ? 'Out of stock' : ($quantity <= 5 ? 'Low stock' : '<span class="sr-only">In stock</span>') ?></p>
                            <?php if($inventoryCanMove): ?><a class="inventory-adjust-link" href="<?= request_escape($stockLink(['variant' => $row['id'], 'direction' => 'in', 'focus_product' => (int) $row['product_id'], 'focus_color' => (int) $row['color_id']])) ?>#stock-adjustment" data-stock-open data-stock="<?= $quantity ?>" data-variant="<?= (int) $row['id'] ?>" data-label="<?= request_escape($row['name'] . ' · ' . $row['color'] . ' · Size ' . $row['eu_size']) ?>" aria-label="<?= request_escape('Adjust stock for ' . $row['name'] . ' ' . $row['color'] . ' size ' . $row['eu_size']) ?>">
                                <span class="sr-only">Adjust stock</span>
                                <span class="inventory-adjust-arrow" aria-hidden="true"><?= customer_icon('edit') ?></span>
                            </a><?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
            <?php endforeach; ?>
        </details>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($stockProductCount > 6 && $stockSource !== 'templates'): ?>
    <nav class="ui-pagination admin-pagination" aria-label="Stock pages">
        <?php if ($stockPage > 1): ?><a class="ui-btn--secondary" href="<?= request_escape($stockLink(['ip' => $stockPage - 1])) ?>">Previous</a><?php endif; ?>
        <span>Page <?= $stockPage ?> of <?= (int) ceil($stockProductCount / 6) ?></span>
        <?php if ($stockPage * 6 < $stockProductCount): ?><a class="ui-btn--secondary" href="<?= request_escape($stockLink(['ip' => $stockPage + 1])) ?>">Next</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</section>

<section class="ui-table-card inventory-history-view" <?= $inventoryTab !== 'history' ? 'hidden' : '' ?>>
    <header class="inventory-history-header">
        <div>
            <h2>Movement history</h2>
            <p><?= $stockSource === 'templates' ? 'Blank pair adjustments, opening stock, and 3D customizer order activity.' : 'Opening balances, initial stock, manual adjustments, and automatic order activity.' ?></p>
        </div>
        <span class="ui-table-card-meta"><strong><?= number_format($historyCount) ?></strong> entries</span>
    </header>
    <?php if (!$historyRows): ?>
    <div class="ui-table-card-empty">
        <h2>No movements found</h2>
        <p>Stock changes will appear here as soon as they are recorded.</p>
    </div>
    <?php else: ?>
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table inventory-table inventory-history-table">
            <caption class="sr-only">Inventory movement history</caption>
            <thead>
                <tr>
                    <th scope="col">Date &amp; account</th>
                    <th scope="col"><?= $stockSource === 'templates' ? 'Template &amp; size' : 'Product &amp; variant' ?></th>
                    <th scope="col">Change</th>
                    <th scope="col">Source &amp; reason</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($historyRows as $movement):
                $difference = (int) $movement['after_quantity'] - (int) $movement['before_quantity'];
                $deltaTone = $difference > 0 ? 'success' : ($difference < 0 ? 'danger' : 'neutral');
                $sourceLabel = ['opening' => 'Opening balance', 'initial' => 'Initial stock', 'manual' => 'Manual adjustment', 'order' => 'Order activity'][$movement['source']] ?? $movement['source'];
            ?>
                <tr>
                    <td>
                        <strong><?= request_escape(date('M j, Y · H:i', strtotime($movement['created_at']))) ?></strong>
                        <small><?= request_escape(trim(($movement['firstname'] ?? '') . ' ' . ($movement['lastname'] ?? '')) ?: 'System') ?></small>
                    </td>
                    <td>
                        <strong><?= request_escape($movement['name']) ?></strong>
                        <small><?php if (($movement['item_type'] ?? '') === 'template'): ?><span class="inventory-template-pill inventory-template-pill--sm">3D Template</span> · <?php else: ?><?= request_escape($movement['color']) ?> · <?php endif; ?>Size <?= (int) $movement['eu_size'] ?></small>
                    </td>
                    <td>
                        <span class="ui-badge ui-badge--<?= $deltaTone ?>"><?= $difference > 0 ? '+' . $difference : $difference ?></span>
                        <small><?= (int) $movement['before_quantity'] ?> → <?= (int) $movement['after_quantity'] ?> pairs</small>
                    </td>
                    <td>
                        <span class="ui-badge ui-badge--neutral"><?= request_escape($sourceLabel) ?></span>
                        <small><?= request_escape($movement['reason']) ?></small>
                        <?php if ($movement['order_id'] && (AdminAccess::allowed($conn, (int) $currentUser['user_id']) || $inventoryOps->query('SELECT 1 FROM admin_order_work WHERE order_kind=? AND order_id=? AND assignee=? AND confirmed_at IS NOT NULL', [$movement['order_kind'], $movement['order_id'], $currentUser['user_id']])->fetchColumn())): ?>
                            <a class="request-link" href="<?= request_escape(($currentUser['role'] ?? '') === 'staff' ? app_url('views/staff/workspace.php?kind=' . $movement['order_kind'] . '&order=' . (int) $movement['order_id']) : admin_request_url(['view' => $movement['order_kind'] === 'ready' ? 'ready' : 'requests'], (int) $movement['order_id'])) ?>">View order →</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php if ($historyCount > 20): ?>
    <nav class="ui-pagination admin-pagination" aria-label="Movement pages">
        <?php if ($historyPage > 1): ?><a class="ui-btn--secondary" href="<?= request_escape($stockLink(['hp' => $historyPage - 1])) ?>">Previous</a><?php endif; ?>
        <span>Page <?= $historyPage ?> of <?= (int) ceil($historyCount / 20) ?></span>
        <?php if ($historyPage * 20 < $historyCount): ?><a class="ui-btn--secondary" href="<?= request_escape($stockLink(['hp' => $historyPage + 1])) ?>">Next</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</section>
<script src="<?= request_escape(app_url('src/js/inventory.js?v=9')) ?>" defer></script>

<?php };
