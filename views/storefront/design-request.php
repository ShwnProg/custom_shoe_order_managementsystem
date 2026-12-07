<?php

if (!defined('SOLEFORM_PUBLIC_ENTRY')) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/../customer/components/page-header.php';

auth_session_start();
header('Cache-Control: private, no-store');
$currentUser = $conn ? authenticated_user($conn) : null;
enforce_customer_role($currentUser);
auth_session_start();
$owner = $currentUser ? (int) $currentUser['user_id'] : null;
$requests = $conn ? new CustomDesignRequests($conn) : null;
$draftKey = is_string($_GET['draft'] ?? null) ? $_GET['draft'] : '';
$draft = $draftKey !== '' ? request_draft($draftKey) : null;
$revision = filter_var($_GET['revise'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$submitted = filter_var($_GET['submitted'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$activePage = 'templates';
$title = 'Customize Your Pair';
$additionalStyles = ['src/css/custom-request.css?v=multi-media-1'];
$flash = request_take_flash();
$state = 'form';
$catalog = [];
$request = null;
$existing = [];
$shoe = $draft['design']['shoe'] ?? null;
$requestContact = $draft['design']['shoe']['request_details'] ?? [];
$source = $draft['design']['source'] ?? (($_GET['source']??'')==='own'?'own':'catalog');
$notes = $draft['design']['notes'] ?? '';
$product = is_string($_GET['product'] ?? null) ? $_GET['product'] : '';
$studioUrl = $currentUser
    ? app_url('views/customer/customize.php') . '?mode=new&template=white-court'
    : storefront_url('customize', ['mode' => 'new', 'template' => 'white-court']);

try {
    if (!$requests) {
        throw new RuntimeException('Database unavailable.');
    }
    if ($submitted || $revision) {
        $request = $owner !== null ? $requests->find($submitted ?: $revision, $owner) : null;
        if (!$request || (!$submitted && $request['status'] !== 'changes_requested')) {
            http_response_code(404);
            $state = 'missing';
        } elseif ($submitted) {
            $state = 'success';
        } else {
            $shoe = json_decode($request['shoe_snapshot'] ?? 'null', true);
            $source = $request['shoe_source'];
            $notes = $request['notes'];
            $requestContact = $shoe['request_details'] ?? [];
            $existing = $requests->imageKinds($revision);
            $events = $requests->history($revision);
        }
    }
    if ($state === 'form') {
        $catalog = $requests->catalog();
    }
} catch (Throwable $error) {
    error_log('Custom request form unavailable: ' . $error->getMessage());
    http_response_code(503);
    $state = 'unavailable';
}

if ($draft && $state === 'form') {
    if ($owner !== null && $draft['owner'] === null) {
        $_SESSION['custom_request_draft']['owner'] = $owner;
    }
    $existing = array_keys($draft['design']['images']);
}
if (!$draft && $draftKey !== '' && $state === 'form') {
    $flash = ['error' => true, 'message' => 'This draft has expired. You can start a new request here.'];
}
// Product-page handoff is only a selection hint; availability and ownership of the
// variant are checked against the live catalog. Drafts/revisions take precedence.
if (!$draft && !$revision && !$submitted && $state === 'form' && isset($_GET['variant'])) {
    $handoffId=filter_var($_GET['variant'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $handoff=null;
    foreach($catalog as $candidate)if((int)$candidate['id']===$handoffId&&($product===''||$candidate['slug']===$product)){$handoff=$candidate;break;}
    if($handoff){$shoe=$handoff;$source='catalog';}
    else $flash=['error'=>true,'message'=>'That shoe option is no longer available. Please select an available color and size.'];
}
$product = $shoe['slug'] ?? $product;
$products = [];
foreach ($catalog as $variant) {
    $products[$variant['slug']][] = $variant;
}
$pickerCovers=[];
if($products)foreach((new Catalog($conn))->products() as $catalogProduct)$pickerCovers[$catalogProduct['slug']]=Catalog::coverPath($catalogProduct);
$upload = static function (string $kind) use ($existing, $revision, $draft, $draftKey): void {
    $label = CustomDesignRequests::imageLabel($kind);
    $kept = in_array($kind, $existing, true);
    $url = $kept ? request_image_url($kind, $revision, $draft ? $draftKey : '') : '';
    ?>
    <div class="request-upload" data-request-upload data-label="<?= request_escape($label) ?>">
        <label for="image-<?= $kind ?>"><span class="reference-upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg></span><?= request_escape($label) ?></label>
        <input type="file" name="<?= $kind ?>" id="image-<?= $kind ?>" accept="image/jpeg,image/png,image/webp" aria-describedby="help-<?= $kind ?>">
        <small id="help-<?= $kind ?>"><?= $kind === 'side' ? 'Photograph the pair from the side.' : 'Photograph the pair from above.' ?> JPG, PNG or WebP, up to 2 MB.</small>
        <input type="hidden" name="keep_<?= $kind ?>" value="<?= $kept ? '1' : '0' ?>">
        <figure class="request-upload-preview" <?= $kept ? '' : 'hidden' ?>>
            <button type="button" class="request-upload-zoom" data-image-preview aria-haspopup="dialog" aria-label="Preview <?= request_escape($label) ?> larger">
                <img <?= $kept ? 'src="' . request_escape($url) . '"' : '' ?> alt="<?= request_escape($label) ?>">
            </button>
            <figcaption><button type="button" class="request-link" data-replace>Replace</button> <button type="button" class="request-link" data-remove>Remove</button></figcaption>
        </figure>
    </div>
    <?php
};
$existingReferences = array_values(array_filter(
    $existing,
    static fn(string $kind): bool => CustomDesignRequests::isReferenceKind($kind)
));
$uploadReferences = static function () use ($existingReferences, $revision, $draft, $draftKey): void {
    $maxRefs = CustomDesignRequests::MAX_REFERENCE_IMAGES;
    $count = count($existingReferences);
    ?>
    <div class="request-upload request-upload--multi" data-reference-upload data-max="<?= $maxRefs ?>" data-label="Design reference">
        <div class="ref-upload-head">
            <label for="image-reference" class="ref-upload-label">
                <span class="reference-upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg></span>
                <span class="ref-upload-label-text">
                    <span class="ref-upload-title">Design reference</span>
                    <span class="ref-upload-subtitle">Upload up to <?= $maxRefs ?> photos, sketches, or angle views.</span>
                </span>
            </label>
            <span class="ref-upload-counter<?= $count > 0 ? ' is-filled' : '' ?>" data-reference-count aria-live="polite"><?= $count ?> / <?= $maxRefs ?></span>
        </div>

        <div class="ref-dropzone<?= $count > 0 ? ' is-compact' : '' ?><?= $count >= $maxRefs ? ' is-full' : '' ?>" data-reference-dropzone>
            <input
                type="file"
                name="reference[]"
                id="image-reference"
                class="ref-file-input"
                accept="image/jpeg,image/png,image/webp"
                multiple
                aria-describedby="help-reference"
            >
            <div class="ref-dropzone-inner">
                <div class="ref-dropzone-copy">
                    <strong data-dropzone-headline><?= $count >= $maxRefs ? 'Maximum ' . $maxRefs . ' reference images added' : ($count > 0 ? 'Add more reference angles' : 'Drop images here or browse your device') ?></strong>
                    <small id="help-reference">JPG, PNG or WebP · up to 2 MB each · first image is your primary reference.</small>
                </div>
                <button type="button" class="ref-add-btn" data-reference-add <?= $count >= $maxRefs ? 'disabled' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span data-reference-add-label><?= $count >= $maxRefs ? 'Limit reached' : ($count > 0 ? 'Add more' : 'Choose images') ?></span>
                </button>
            </div>
        </div>

        <input type="hidden" name="reference_managed" value="1">
        <div data-reference-hidden-inputs>
            <?php foreach ($existingReferences as $refKind): ?>
                <input type="hidden" name="keep_reference_kinds[]" value="<?= request_escape($refKind) ?>">
            <?php endforeach; ?>
        </div>

        <div class="ref-gallery" data-reference-gallery <?= $count > 0 ? '' : 'hidden' ?> aria-label="Uploaded photo previews">
            <?php foreach ($existingReferences as $index => $refKind):
                $refUrl = request_image_url($refKind, $revision, $draft ? $draftKey : '');
                $refLabel = CustomDesignRequests::imageLabel($refKind, $count);
            ?>
            <figure class="ref-card" data-existing-kind="<?= request_escape($refKind) ?>" data-src="<?= request_escape($refUrl) ?>" data-name="<?= request_escape($refLabel) ?>">
                <div class="ref-card-stage">
                    <span class="ref-card-badge<?= $index === 0 ? ' is-primary' : '' ?>"><?= $index === 0 ? 'Primary' : '#' . ($index + 1) ?></span>
                    <button type="button" class="ref-card-remove" data-ref-remove aria-label="Remove <?= request_escape($refLabel) ?>">&times;</button>
                    <button type="button" class="ref-card-zoom" data-image-preview aria-haspopup="dialog" aria-label="Preview <?= request_escape($refLabel) ?> larger">
                        <img src="<?= request_escape($refUrl) ?>" alt="<?= request_escape($refLabel) ?>">
                    </button>
                </div>
                <figcaption class="ref-card-footer">
                    <span class="ref-card-info">
                        <span class="ref-card-name"><?= request_escape($refLabel) ?></span>
                        <span class="ref-card-meta">Saved image</span>
                    </span>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};

ob_start();
?>
<main id="main-content" class="inner-page reference-request-page">
    <?php render_customer_page_header('VELTRA / CUSTOMIZATION', $title, 'Choose a pair and show us the design you have in mind.'); ?>
    <div class="customer-container request-shell">
        <?php if ($flash): ?><p class="request-notice" role="<?= $flash['error'] ? 'alert' : 'status' ?>"><?= request_escape($flash['message']) ?></p><?php endif; ?>
        <?php if ($state === 'success'): ?>
            <section class="request-panel">
                <h2>Design request submitted</h2>
                <p>Your request number is <strong><?= request_number($submitted) ?></strong>.</p>
                <p><strong><?= request_escape(CustomDesignRequests::STATUSES[$request['status']]) ?></strong></p>
                <p>You can check for updates and view your quote in My Orders.</p>
                <a class="request-primary" href="<?= request_escape(request_order_url($submitted)) ?>">View in My Orders</a>
            </section>
        <?php elseif ($state === 'missing' || $state === 'unavailable'): ?>
            <section class="request-panel"><h2><?= $state === 'missing' ? 'Request unavailable' : 'Customization is temporarily unavailable' ?></h2>
                <a class="request-link" href="<?= request_escape(storefront_url('shop')) ?>">Back to shop</a>
            </section>
        <?php else: ?>
            <?php if ($revision): ?><p class="request-notice"><strong>Changes for <?= request_number($revision) ?></strong><br><?= request_escape($events[0]['message'] ?? '') ?></p><?php endif; ?>
            <form class="request-panel request-wizard" novalidate data-request-wizard data-start="<?= $draft && $owner !== null ? '3' : '1' ?>" action="<?= request_escape(app_url('controllers/custom_request.php')) ?>" method="post" enctype="multipart/form-data">
                <div class="reference-intro"><p class="reference-eyebrow">MADE FROM YOUR INSPIRATION</p><h2>Your idea. Your next pair.</h2><p>Choose your shoes, share a reference, and let VELTRA bring your vision to life.</p></div>
                <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $revision ? 'revise' : 'submit' ?>">
                <input type="hidden" name="submission_key" value="<?= request_escape($draft ? $draftKey : bin2hex(random_bytes(16))) ?>">
                <?php if ($revision): ?>
                    <input type="hidden" name="request" value="<?= $revision ?>">
                    <input type="hidden" name="version" value="<?= (int) $request['version'] ?>">
                <?php endif; ?>
                <ol class="request-steps" aria-label="Request progress">
                    <li data-progress="1">Choose shoes</li><li data-progress="2">Upload design</li><li data-progress="3">Review</li>
                </ol>
                <div data-step="1">
                    <h2 tabindex="-1">Choose your shoes</h2>
                    <p class="reference-step-description">Start with a pair you own or find your fit in the VELTRA collection.</p>
                    <fieldset class="request-choices">
                        <legend class="sr-only">Shoe source</legend>
                        <label><input type="radio" name="shoe_source" value="own" <?= $source === 'own' ? 'checked' : '' ?>><span><strong>Use my own shoes</strong><small>A fresh look for a pair you already love.</small></span></label>
                        <label><input type="radio" name="shoe_source" value="catalog" <?= $source === 'catalog' ? 'checked' : '' ?>><span><strong>Choose a VELTRA pair</strong><small>A new pair, customized just for you.</small></span></label>
                    </fieldset>
                    <div class="request-fields" data-source="own">
                        <h3>Photos of Your Shoes</h3>
                        <div class="request-two-columns"><?php $upload('side'); $upload('top'); ?></div>
                    </div>
                    <div class="request-fields" data-source="catalog">
                        <?php if (!$products): ?><p>No VELTRA pairs are currently in stock. You can use your own shoes or check back later.</p><?php endif; ?>
                        <div class="reference-picker" data-shoe-picker hidden>
                            <fieldset class="reference-picker-group" data-style-picker tabindex="-1"><legend><span>01</span> Choose a style</legend><p>Tap a shoe to see its colors and available sizes.</p><div class="reference-shoe-grid">
                                <?php foreach($products as $slug=>$variants):$card=$variants[0];foreach($variants as $candidate)if($candidate['image']){$card=$candidate;break;}$sprite=$card['image']&&$card['sprite_column']!==null&&$card['sprite_row']!==null; ?>
                                <label class="reference-shoe-card"><input type="radio" name="shoe_choice" value="<?= request_escape($slug) ?>" data-shoe-choice <?= $product===$slug?'checked':'' ?>><span class="reference-shoe-card-content"><span class="reference-shoe-card-photo"><img src="<?= request_escape(app_url($card['image']?:($pickerCovers[$slug]??'images/products/placeholder.svg'))) ?>" alt="" loading="lazy" <?= $sprite?'style="position:absolute;max-width:none;width:300%;height:300%;left:'.(-100*(int)$card['sprite_column']).'%;top:'.(-100*(int)$card['sprite_row']).'%;object-fit:fill"':'' ?>></span><span class="reference-shoe-card-title"><?= request_escape($card['name']) ?></span><span class="reference-shoe-card-meta"><?= count(array_unique(array_column($variants,'color'))) ?> colors available</span><span class="reference-shoe-card-check" aria-hidden="true">✓</span></span></label>
                                <?php endforeach; ?>
                            </div></fieldset>
                            <fieldset class="reference-picker-group" data-color-picker tabindex="-1"><legend><span>02</span> Choose a color</legend><p data-color-picker-hint>Choose a shoe above to see its colors.</p><div class="reference-color-grid" data-color-choices></div></fieldset>
                            <fieldset class="reference-picker-group" data-size-picker tabindex="-1"><legend><span>03</span> Choose your size</legend><p data-size-picker-hint>Choose a color to see available sizes.</p><div class="reference-size-grid" data-size-choices></div></fieldset>
                            <p class="reference-selection-summary" data-selection-summary role="status" hidden></p>
                        </div>
                        <div class="request-field" data-product-field data-native-shoe-field hidden>
                            <label for="request-product">Shoe</label>
                            <select id="request-product" data-product>
                                <option value="">Choose a shoe</option>
                                <?php foreach ($products as $slug => $variants): ?>
                                    <option value="<?= request_escape($slug) ?>" <?= $product === $slug ? 'selected' : '' ?>><?= request_escape($variants[0]['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="request-field" data-native-shoe-field>
                            <label for="request-color">Color</label>
                            <select id="request-color" data-color aria-describedby="request-color-hint" disabled><option value="">Choose a shoe first</option></select>
                            <small id="request-color-hint">Select a shoe to see available colors.</small>
                        </div>
                        <div class="request-field" data-native-shoe-field>
                            <label for="request-variant">Size</label>
                            <select id="request-variant" name="variant_id" data-variant aria-describedby="request-variant-hint">
                                <option value="">Choose a color first</option>
                                <?php foreach ($products as $slug => $variants): ?>
                                    <optgroup label="<?= request_escape($variants[0]['name']) ?>">
                                        <?php foreach ($variants as $variant): ?>
                                            <option value="<?= (int) $variant['id'] ?>" data-product="<?= request_escape($slug) ?>" data-color="<?= request_escape($variant['color']) ?>" data-swatch="<?= request_escape($variant['swatch_hex']??'#d4d0c5') ?>" data-size="<?= (int) $variant['eu_size'] ?>" data-name="<?= request_escape($variant['name']) ?>" data-image="<?= request_escape(app_url($variant['image'] ?: 'images/products/placeholder.svg')) ?>" data-photo-available="<?= $variant['image'] ? '1' : '0' ?>" data-sprite-column="<?= request_escape((string) ($variant['sprite_column'] ?? '')) ?>" data-sprite-row="<?= request_escape((string) ($variant['sprite_row'] ?? '')) ?>" <?= (int) ($shoe['id'] ?? 0) === (int) $variant['id'] ? 'selected' : '' ?>>Size <?= (int) $variant['eu_size'] ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <small id="request-variant-hint" data-variant-hint>Select a color to see available sizes.</small>
                        </div>
                        <figure class="request-preview" data-product-preview hidden><span class="reference-shoe-frame"><img alt=""></span><figcaption aria-live="polite"></figcaption></figure>
                    </div>
                </div>
                <div data-step="2">
                    <h2 tabindex="-1">Share your inspiration</h2>
                    <p class="reference-step-description">Upload photos, sketches, or angles of the design you love. Multiple views help us capture every detail.</p>
                    <?php $uploadReferences(); ?>
                    <div class="request-field">
                        <label for="request-notes">Design notes <small>(optional)</small></label>
                        <textarea name="notes" id="request-notes" rows="4" maxlength="1500" placeholder="Use the blue pattern on the outer sides and keep the sole white."><?= request_escape($notes) ?></textarea>
                    </div>
                </div>
                <div data-step="3">
                    <h2 tabindex="-1">Review your request</h2>
                    <p class="reference-step-description">Check your shoes, reference images, and contact details before sending.</p>
                    <section class="request-review" data-review></section>
                    <?php require __DIR__ . '/../customer/components/request-contact-fields.php'; ?>
                    <p>VELTRA will review your design and send a quote before you pay.</p>
                    <?php if ($owner === null): ?><p>You’ll sign in before sending your request.</p><?php endif; ?>
                </div>
                <p class="request-error" data-request-error role="alert" hidden></p>
                <div class="request-actions">
                    <button type="button" class="request-secondary" data-back hidden>Back</button>
                    <button type="button" class="request-primary" data-next hidden>Continue</button>
                    <button type="submit" class="request-primary" data-submit><?= $revision ? 'Submit Revised Design' : 'Submit Design Request' ?></button>
                </div>
                <p class="reference-assurance"><span aria-hidden="true">✓</span> A quote first. Your approval before payment.</p>
            </form>
            <p class="request-alternate">Want to try colors and materials? <a href="<?= request_escape($studioUrl) ?>">Design in 3D</a></p>
            <script defer src="<?= request_escape(app_url('src/js/custom-request.js?v=image-preview-1')) ?>"></script>
        <?php endif; ?>
    </div>
</main>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/' . ($currentUser ? 'customer.php' : 'request.php');

