<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';

$currentUser = require_authenticated_user($conn);
$savedItems = require __DIR__ . '/data/designs.php';
$draftId = trim((string) ($_GET['draft'] ?? ''));
$draft = null;

foreach ($savedItems as $savedItem) {
    if (($savedItem['type'] ?? '') === 'customization_draft'
        && ($savedItem['customizationStatus'] ?? '') === 'draft'
        && hash_equals((string) ($savedItem['customizationId'] ?? ''), $draftId)) {
        $draft = $savedItem;
        break;
    }
}

if ($draft === null) {
    http_response_code(404);
    $activePage = 'saved';
    $title = 'Design Not Found';
    ob_start();
    ?>
    <main id="main-content" class="design-editor-page">
        <section class="design-editor-state customer-container">
            <p class="overline">SOLEFORM / DESIGN STUDIO</p>
            <h1>Design not found.</h1>
            <p>This saved customization is unavailable or has already been removed.</p>
            <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/customer/saved.php'), ENT_QUOTES, 'UTF-8') ?>">Back to saved designs <?= customer_icon('arrow') ?></a>
        </section>
    </main>
    <?php
    $content = ob_get_clean();
    require __DIR__ . '/../layouts/customer.php';
    exit;
}

$options = [
    'material' => ['Canvas', 'Premium leather', 'Suede'],
    'baseColor' => ['Cloud white', 'Sand', 'Black'],
    'accentColor' => ['Graphite', 'Stone', 'Forest'],
    'sole' => ['Natural gum', 'White rubber', 'Black rubber'],
];
$labels = ['material' => 'Upper material', 'baseColor' => 'Base color', 'accentColor' => 'Accent color', 'sole' => 'Sole finish'];
$activePage = 'saved';
$title = 'Continue ' . $draft['name'];
ob_start();
?>
<main id="main-content" class="design-editor-page">
    <div class="customer-container design-editor__back"><a href="<?= htmlspecialchars(app_url('views/customer/saved.php'), ENT_QUOTES, 'UTF-8') ?>">&larr; Saved designs</a></div>
    <section class="design-editor">
        <div class="customer-container design-editor__layout">
            <div class="design-editor__visual"><img src="<?= htmlspecialchars(app_url($draft['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($draft['name'], ENT_QUOTES, 'UTF-8') ?> shoe preview"></div>
            <div class="design-editor__panel">
                <p class="overline">DRAFT / <?= htmlspecialchars($draft['productName'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1><?= htmlspecialchars($draft['name'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Continue from your saved materials, colors, and finishes.</p>
                <form data-customization-form data-customization-id="<?= htmlspecialchars($draft['customizationId'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php foreach ($options as $name => $choices): ?>
                        <label><span><?= htmlspecialchars($labels[$name], ENT_QUOTES, 'UTF-8') ?></span><select name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"><?php foreach ($choices as $choice): ?><option value="<?= htmlspecialchars($choice, ENT_QUOTES, 'UTF-8') ?>" <?= $draft['customization'][$name] === $choice ? 'selected' : '' ?>><?= htmlspecialchars($choice, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                    <?php endforeach; ?>
                    <button class="button button--dark" type="submit">Save draft <?= customer_icon('arrow') ?></button>
                </form>
            </div>
        </div>
    </section>
</main>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';
?>
