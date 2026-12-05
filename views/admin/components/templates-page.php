<?php
/**
 * View context supplied by the including page/controller.
 * @var string $actionUrl
 * @var Closure $settingsFields
 */

$catalogData = StudioCatalog::catalog();
$templateId = (int) ($_GET['template_id'] ?? 101);
$tpl = array_values(array_filter($catalogData['templates'], fn($t) => $t['id'] === $templateId))[0] ?? $catalogData['templates'][0];

$colorsById = [];
foreach ($catalogData['colors'] as $c) {
    $colorsById[(int) $c['id']] = $c;
}

$themeSwatches = [
    'ivory-stone' => [2107, 2111, 2102],
    'black-white' => [2102, 2101],
    'sand-cream'  => [2108, 2109, 2125],
    'navy-gray'   => [2105, 2111, 2101],
    'blush-ivory' => [2113, 2107, 2110],
];

$allowedThemes = $tpl['allowedThemes'] ?? array_keys(AdminSettings::THEMES);
$enabledThemesCount = count(array_intersect(array_keys(AdminSettings::THEMES), $allowedThemes));
$activeParts = array_values(array_filter($tpl['components'], fn($p) => empty($p['retired'])));
$enabledColorsCount = count(array_filter($catalogData['colors'], fn($c) => (bool) ($c['selectable'] ?? $c['enabled'])));
$tplAvailable = (bool) ($tpl['availableForNew'] ?? true);

$groupMeta = [
    'colors'   => ['label' => 'Colors', 'subtitle' => 'Palette availability', 'desc' => 'Choose which colors customers can select in the 3D customizer.'],
    'finishes' => ['label' => 'Materials', 'subtitle' => 'Availability & surcharges', 'desc' => 'Enable surface finishes and set optional per-part surcharges.'],
    'patterns' => ['label' => 'Patterns', 'subtitle' => 'Availability & surcharges', 'desc' => 'Enable surface patterns and set optional per-part surcharges.'],
];

$templateSwatches = static function (array $template) use ($colorsById): array {
    $hexes = [];
    foreach ($template['components'] ?? [] as $part) {
        if (!empty($part['retired'])) continue;
        $cid = ($part['defaultColorOffset'] ?? 101) + 2000;
        $hex = $colorsById[$cid]['hex'] ?? null;
        if ($hex && !in_array($hex, $hexes, true)) $hexes[] = $hex;
        if (count($hexes) >= 6) break;
    }
    return $hexes;
};
?>
<div class="tpl-workspace">
    <div class="admin-template-cards" role="navigation" aria-label="Available templates">
        <?php foreach ($catalogData['templates'] as $choice):
            $isCurrent = $choice['id'] === $tpl['id'];
            $isAvailable = $choice['availableForNew'] ?? true;
            $choicePartsCount = count(array_filter($choice['components'] ?? [], fn($p) => empty($p['retired'])));
            $choiceSwatches = $templateSwatches($choice);
        ?>
        <a class="admin-template-card" href="<?= request_escape(admin_request_url(['view' => 'templates']) . '&template_id=' . (int) $choice['id'] . '#template-editor') ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
            <div class="tpl-card-thumb">
                <img src="<?= request_escape(app_url($choice['preview'])) ?>" alt="" width="112" height="84">
            </div>
            <div class="tpl-card-body">
                <div class="tpl-card-top">
                    <strong><?= request_escape($choice['name']) ?></strong>
                    <span class="tpl-badge<?= $isAvailable ? ' is-available' : ' is-paused' ?>"><?= $isAvailable ? 'Available' : 'Unavailable' ?></span>
                </div>
                <span class="tpl-card-price"><?= request_money((int) $choice['basePriceCentavos']) ?> <small>base · <?= $choicePartsCount ?> parts</small></span>
                <div class="tpl-card-footer-row">
                    <?php if ($choiceSwatches): ?>
                    <span class="tpl-card-swatches" aria-hidden="true">
                        <?php foreach ($choiceSwatches as $hex): ?><span class="tpl-swatch-dot tpl-swatch-dot--sm" style="background:<?= request_escape($hex) ?>"></span><?php endforeach; ?>
                    </span>
                    <?php endif; ?>
                    <span class="tpl-card-state<?= $isCurrent ? ' is-editing' : '' ?>">
                        <?= $isCurrent ? customer_icon('check') . 'Editing' : 'Switch ' . customer_icon('chevron') ?>
                    </span>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <section class="request-panel admin-form-panel admin-template-editor" aria-labelledby="template-editor">
        <header class="tpl-editor-header">
            <div class="tpl-editor-identity">
                <img src="<?= request_escape(app_url($tpl['preview'])) ?>" alt="" width="64" height="50">
                <div>
                    <p class="tpl-eyebrow">Template configuration</p>
                    <h2 id="template-editor" tabindex="-1"><?= request_escape($tpl['name']) ?></h2>
                    <div class="tpl-header-pills">
                        <span class="tpl-badge<?= $tplAvailable ? ' is-available' : ' is-paused' ?>" data-tpl-avail-badge><?= $tplAvailable ? 'Accepting orders' : 'Paused' ?></span>
                        <span class="tpl-meta-chip"><?= request_money((int) $tpl['basePriceCentavos']) ?> base</span>
                        <span class="tpl-meta-chip"><?= count($activeParts) ?> parts</span>
                        <span class="tpl-meta-chip"><?= $enabledColorsCount ?> / <?= count($catalogData['colors']) ?> colors</span>
                    </div>
                </div>
            </div>
            <details class="tpl-help">
                <summary><?= customer_icon('info') ?><span>How availability works</span></summary>
                <p>Unavailable options remain readable in existing saved designs. Customers can only submit new orders using enabled options.</p>
            </details>
        </header>

        <nav class="tpl-quick-nav" aria-label="Configuration sections">
            <div class="tpl-quick-nav-links">
                <a class="tpl-jump-pill" href="#tpl-sec-basics" data-tpl-jump="tpl-sec-basics">Basics</a>
                <?php if ($tpl['id'] === 102): ?><a class="tpl-jump-pill" href="#tpl-sec-themes" data-tpl-jump="tpl-sec-themes">Themes</a><?php endif; ?>
                <a class="tpl-jump-pill" href="#tpl-sec-parts" data-tpl-jump="tpl-sec-parts">Starting colors</a>
                <a class="tpl-jump-pill" href="#tpl-sec-colors" data-tpl-jump="tpl-sec-colors">Colors</a>
                <a class="tpl-jump-pill" href="#tpl-sec-finishes" data-tpl-jump="tpl-sec-finishes">Materials</a>
                <a class="tpl-jump-pill" href="#tpl-sec-patterns" data-tpl-jump="tpl-sec-patterns">Patterns</a>
            </div>
            <button type="button" class="tpl-expand-btn" data-tpl-expand-all aria-pressed="false">Expand all</button>
        </nav>

        <form class="tpl-form" action="<?= request_escape($actionUrl) ?>" method="post" data-tpl-dirty-form>
            <?php $settingsFields('templates'); ?>
            <input type="hidden" name="template_id" value="<?= (int) $tpl['id'] ?>">

            <div class="tpl-section tpl-section--basics" id="tpl-sec-basics">
                <div class="tpl-section-label">
                    <h3>Template basics</h3>
                    <span class="tpl-scope-tag">This template</span>
                </div>
                <div class="request-two-columns tpl-basics-grid">
                    <div class="request-field">
                        <label for="template-name">Template name</label>
                        <input id="template-name" name="template_name" maxlength="100" value="<?= request_escape($tpl['name']) ?>" required>
                    </div>
                    <div class="request-field">
                        <label for="base-price">Base pair price (PHP)</label>
                        <div class="tpl-price-input">
                            <span aria-hidden="true">PHP</span>
                            <input id="base-price" name="base_price" type="number" min="0" max="99999999" step=".01" value="<?= number_format($tpl['basePriceCentavos'] / 100, 2, '.', '') ?>" required>
                        </div>
                    </div>
                </div>
                <label class="tpl-availability-card">
                    <span class="tpl-availability-copy">
                        <strong>Available for new orders</strong>
                        <small>Customers can start and submit new 3D customizer orders with this template.</small>
                    </span>
                    <span class="tpl-switch">
                        <input type="checkbox" name="available" value="1" data-tpl-avail-toggle <?= $tplAvailable ? 'checked' : '' ?>>
                        <span class="tpl-switch-track" aria-hidden="true"></span>
                    </span>
                </label>
            </div>

            <div class="tpl-accordions">
                <?php if ($tpl['id'] === 102): ?>
                <details class="request-admin-form tpl-accordion" id="tpl-sec-themes" data-tpl-count-group>
                    <summary>
                        <span class="tpl-accordion-title">
                            <strong>Color themes</strong>
                            <small>Preset color palettes for this template</small>
                        </span>
                        <span class="tpl-accordion-meta">
                            <span class="tpl-scope-tag">This template</span>
                            <span class="tpl-count-pill" data-tpl-count><?= $enabledThemesCount ?> / <?= count(AdminSettings::THEMES) ?> active</span>
                            <?= customer_icon('chevron', 'tpl-accordion-chevron') ?>
                        </span>
                    </summary>
                    <div class="tpl-accordion-body">
                        <p class="tpl-accordion-note">Themes change colors only. Themes using unavailable colors are automatically omitted from the 3D editor.</p>
                        <div class="tpl-theme-grid">
                            <?php foreach (AdminSettings::THEMES as $key => $label):
                                $checked = in_array($key, $allowedThemes, true);
                                $swatches = $themeSwatches[$key] ?? [];
                            ?>
                            <label class="tpl-choice-tile tpl-theme-tile">
                                <input type="checkbox" name="themes[]" value="<?= request_escape($key) ?>" <?= $checked ? 'checked' : '' ?>>
                                <span class="tpl-theme-info">
                                    <span class="tpl-choice-name"><?= request_escape($label) ?></span>
                                    <?php if ($swatches): ?>
                                    <span class="tpl-theme-swatches" aria-hidden="true">
                                        <?php foreach ($swatches as $cid): $hex = $colorsById[$cid]['hex'] ?? '#d8d8d0'; ?>
                                        <span class="tpl-swatch-dot" style="background:<?= request_escape($hex) ?>"></span>
                                        <?php endforeach; ?>
                                    </span>
                                    <?php endif; ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>
                <?php endif; ?>

                <details class="request-admin-form tpl-accordion" id="tpl-sec-parts">
                    <summary>
                        <span class="tpl-accordion-title">
                            <strong>Starting colors</strong>
                            <small>Default color for each shoe part when a customer starts designing</small>
                        </span>
                        <span class="tpl-accordion-meta">
                            <span class="tpl-scope-tag">This template</span>
                            <span class="tpl-count-pill"><?= count($activeParts) ?> parts</span>
                            <?= customer_icon('chevron', 'tpl-accordion-chevron') ?>
                        </span>
                    </summary>
                    <div class="tpl-accordion-body">
                        <div class="tpl-parts-grid">
                            <?php foreach ($activeParts as $part):
                                $selectedColorId = ($part['defaultColorOffset'] ?? 101) + 2000;
                                $selectedHex = $colorsById[$selectedColorId]['hex'] ?? '#ffffff';
                            ?>
                            <div class="request-field tpl-part-field">
                                <label for="default-<?= (int) $part['id'] ?>"><?= request_escape($part['name']) ?></label>
                                <div class="tpl-color-select">
                                    <span class="tpl-swatch-dot tpl-swatch-dot--lg" data-part-swatch="default-<?= (int) $part['id'] ?>" style="background:<?= request_escape($selectedHex) ?>" aria-hidden="true"></span>
                                    <select id="default-<?= (int) $part['id'] ?>" name="default_color_<?= (int) $part['id'] ?>" data-tpl-color-select>
                                        <?php foreach ($catalogData['colors'] as $color): ?>
                                        <option value="<?= (int) $color['id'] ?>" data-hex="<?= request_escape($color['hex'] ?? '#ffffff') ?>" <?= $selectedColorId === (int) $color['id'] ? 'selected' : '' ?>><?= request_escape($color['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </details>

                <?php foreach (['colors', 'finishes', 'patterns'] as $group):
                    $meta = $groupMeta[$group];
                    $items = $catalogData[$group];
                    $enabledCount = count(array_filter($items, fn($c) => (bool) ($c['selectable'] ?? $c['enabled'])));
                ?>
                <details class="request-admin-form tpl-accordion" id="tpl-sec-<?= request_escape($group) ?>" data-tpl-count-group>
                    <summary>
                        <span class="tpl-accordion-title">
                            <strong><?= request_escape($meta['label']) ?></strong>
                            <small><?= request_escape($meta['subtitle']) ?></small>
                        </span>
                        <span class="tpl-accordion-meta">
                            <span class="tpl-scope-tag tpl-scope-tag--shared">All templates</span>
                            <span class="tpl-count-pill" data-tpl-count><?= $enabledCount ?> / <?= count($items) ?> active</span>
                            <?= customer_icon('chevron', 'tpl-accordion-chevron') ?>
                        </span>
                    </summary>
                    <div class="tpl-accordion-body">
                        <p class="tpl-accordion-note"><?= request_escape($meta['desc']) ?></p>
                        <?php if ($group === 'colors'): ?>
                        <div class="tpl-palette-toolbar">
                            <div class="admin-search tpl-color-search">
                                <?= customer_icon('search') ?>
                                <input type="search" placeholder="Filter palette colors..." aria-label="Filter palette colors" data-tpl-color-filter>
                            </div>
                            <div class="tpl-palette-actions">
                                <button type="button" class="tpl-mini-btn" data-tpl-bulk="all">Enable all</button>
                                <button type="button" class="tpl-mini-btn" data-tpl-bulk="none">Disable all</button>
                            </div>
                        </div>
                        <div class="tpl-color-grid">
                            <?php foreach ($items as $choice):
                                $key = $group . '_' . $choice['id'];
                                $checked = (bool) ($choice['selectable'] ?? $choice['enabled']);
                                $hex = $choice['hex'] ?? '#e5e5de';
                            ?>
                            <label class="tpl-choice-tile tpl-color-tile" data-color-name="<?= request_escape(mb_strtolower($choice['name'])) ?>">
                                <input name="<?= request_escape($key) ?>" type="checkbox" value="1" <?= $checked ? 'checked' : '' ?>>
                                <span class="tpl-swatch-dot" style="background:<?= request_escape($hex) ?>" aria-hidden="true"></span>
                                <span class="tpl-choice-name"><?= request_escape($choice['name']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="tpl-option-list">
                            <?php foreach ($items as $choice):
                                $key = $group . '_' . $choice['id'];
                                $checked = (bool) ($choice['selectable'] ?? $choice['enabled']);
                                $isBase = in_array((int) $choice['id'], [2201, 2401], true);
                            ?>
                            <div class="tpl-option-row">
                                <label class="tpl-option-toggle">
                                    <input name="<?= request_escape($key) ?>" type="checkbox" value="1" <?= $checked ? 'checked' : '' ?>>
                                    <span class="tpl-choice-name"><?= request_escape($choice['name']) ?></span>
                                    <?php if ($isBase): ?><span class="tpl-base-pill">Default base</span><?php endif; ?>
                                </label>
                                <div class="request-field tpl-option-price">
                                    <label for="<?= request_escape($key) ?>-price"><?= request_escape($choice['name']) ?> surcharge (PHP)</label>
                                    <div class="tpl-price-input">
                                        <span aria-hidden="true">PHP</span>
                                        <input id="<?= request_escape($key) ?>-price" name="<?= request_escape($key) ?>_price" type="number" min="0" max="999999" step=".01" value="<?= number_format(($choice['surchargeCentavos'] ?? 0) / 100, 2, '.', '') ?>" required>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </details>
                <?php endforeach; ?>
            </div>

            <footer class="tpl-editor-footer">
                <div class="tpl-footer-status">
                    <span class="tpl-dirty-pill" data-tpl-dirty-badge hidden>Unsaved changes</span>
                    <p><?= customer_icon('info') ?><span>Colors, materials, and patterns apply to all templates. Starting colors and base price apply to this template.</span></p>
                </div>
                <button class="request-primary" name="action" value="catalog_settings"><?= customer_icon('check') ?><span>Save template settings</span></button>
            </footer>
        </form>
    </section>
</div>
