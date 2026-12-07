<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var bool $adminArea
 * @var array $currentUser
 * @var array $events
 * @var int $id
 * @var array $images
 * @var array $order
 * @var array|null $quote
 */

require_once __DIR__ . '/request-status.php';
$status = $order['status'];
$own = $order['shoe_source'] === 'own';
$studio = $order['shoe_source'] === 'studio';
$catalog = $order['shoe_source'] === 'catalog';
$shoe = json_decode($order['shoe_snapshot'] ?? 'null', true);
if (!is_array($shoe)) $shoe = [];
if ($studio && !isset($shoe['name'], $shoe['template_name'], $shoe['eu_size'], $shoe['quantity'])) {
    ?>
    <section class="request-panel">
        <h2>Design details unavailable</h2>
        <p>The original design details could not be loaded. Use the order number when contacting VELTRA.</p>
    </section>
    <?php
    return;
}
$fixedStudio = $studio && StudioOrders::fixed($shoe);
$actionUrl = app_url('controllers/custom_request.php');
$context = $context ?? [];
$fields = static function () use ($id, $order, $adminArea, $context): void {
    ?>
    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
    <input type="hidden" name="request" value="<?= $id ?>">
    <input type="hidden" name="version" value="<?= (int) $order['version'] ?>">
    <?php if ($adminArea): ?>
        <input type="hidden" name="area" value="admin">
        <?php foreach ($context as $name => $value): ?>
            <input type="hidden" name="<?= request_escape($name) ?>" value="<?= request_escape($value) ?>">
        <?php endforeach; ?>
    <?php endif;
};
$buttonForm = static function (string $action, string $label, bool $primary = false) use ($fields, $actionUrl, $adminArea, $conn, $currentUser): void {
    $actor=(int)$currentUser['user_id'];
    if($adminArea&&AdminOperations::enabled($conn)&&!(new AdminOperations($conn))->can($actor,$action==='verify_payment'?'payments':'production'))return;
    ?>
    <form class="request-inline-form" action="<?= request_escape($actionUrl) ?>" method="post">
        <?php $fields(); if($action==='accept'): ?><label for="quote-payment-method">Payment method</label><select id="quote-payment-method" name="payment_method" required><?php foreach(ReadyPairOrders::checkoutMethods($conn) as $method=>$text): ?><option value="<?= request_escape($method) ?>"><?= request_escape($text) ?></option><?php endforeach; ?></select><?php endif; ?>
        <button name="action" value="<?= request_escape($action) ?>" class="<?= $primary ? 'request-primary' : 'request-secondary' ?>" <?= $adminArea ? 'data-admin-confirm disabled' : '' ?>><?= request_escape($label) ?></button>
    </form>
    <?php
};
?>
<?php if ($adminArea):
    require_once __DIR__ . '/../../admin/components/order-status-helper.php';
    ob_start();
    require __DIR__ . '/request-admin-actions.php';
    $opDeferWorkspace = true;
    $opDeferSecondary = true;
    require __DIR__ . '/order-operations.php';
    $adminActionPanel = ob_get_clean();
    $requestBadge = admin_order_status_badge([
        'kind' => 'request',
        'source' => $order['shoe_source'],
        'status' => $status,
        'fulfillment_status' => $opWork['fulfillment'] ?? 'unconfirmed',
        'payment_method' => $order['payment_method'] ?? 'card',
        'payment_verified' => $order['payment_verified'] ?? 0,
        'shoes_received' => $order['shoes_received'] ?? 0,
        'shoes_inspected' => $order['shoes_inspected'] ?? 0,
        'workflow_version' => $order['workflow_version'] ?? 0,
        'pending_payments' => $opPending ?? 0,
    ]);
?>
<div class="order-workspace-grid">
    <div class="order-workspace-main">
        <section class="request-panel order-items-card" id="order-design">
            <div class="request-summary">
                <h2><?= $studio ? '3D design details' : 'Design details' ?></h2>
                <span class="order-source-chip"><?= $studio ? '3D design' : ($own ? 'Customer-owned pair' : 'VELTRA pair') ?></span>
            </div>
            <div class="order-design-body">
                <?php
                    $hasBaseThumb = $catalog && !empty($shoe['image']);
                    $hasSprite = $hasBaseThumb && isset($shoe['sprite_column'], $shoe['sprite_row']) && $shoe['sprite_column'] !== '' && $shoe['sprite_row'] !== '' && $shoe['sprite_column'] !== null && $shoe['sprite_row'] !== null;
                    $spriteStyle = $hasSprite
                        ? 'position:absolute;max-width:none;width:300%;height:300%;left:' . (-100 * (int) $shoe['sprite_column']) . '%;top:' . (-100 * (int) $shoe['sprite_row']) . '%;object-fit:fill;border:0;'
                        : '';
                ?>
                <div class="order-shoe-strip">
                    <?php if ($hasBaseThumb): ?>
                    <figure class="order-design-thumb<?= $hasSprite ? ' is-sprite' : '' ?>">
                        <img src="<?= request_escape(app_url($shoe['image'])) ?>" alt="<?= request_escape($shoe['name'] ?? 'Selected shoe') ?>" <?= $spriteStyle !== '' ? 'style="' . request_escape($spriteStyle) . '"' : '' ?>>
                    </figure>
                    <?php endif; ?>
                    <div class="order-design-info">
                        <?php if ($studio): ?>
                            <p class="order-design-title"><strong><?= request_escape($shoe['name']) ?></strong><span><?= request_escape($shoe['template_name']) ?> &middot; Size <?= (int) $shoe['eu_size'] ?> &middot; Qty <?= (int) $shoe['quantity'] ?></span></p>
                            <?php if (!$quote && isset($shoe['pricing'])): ?>
                                <p class="order-design-estimate"><?= $fixedStudio ? 'Design subtotal' : 'Calculated design price' ?>: <strong><?= request_money((int) $shoe['pricing']['lineCentavos']) ?></strong> <small>(<?= request_money((int) $shoe['pricing']['unitCentavos']) ?> &times; <?= (int) $shoe['quantity'] ?>)</small></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="order-design-title"><strong><?= $own ? 'Customer-owned shoes' : request_escape($shoe['name'] ?? 'Custom shoe design') ?></strong><?php if (!$own && !empty($shoe['color'])): ?><span><?= request_escape($shoe['color'] . ' · Size ' . (int) ($shoe['eu_size'] ?? 0)) ?></span><?php endif; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($order['notes'] !== ''): ?>
                <div class="order-design-notes">
                    <h3>Design notes</h3>
                    <p class="request-text"><?= nl2br(request_escape($order['notes'])) ?></p>
                </div>
                <?php endif; ?>

                <?php if ($images): $referenceTotal = CustomDesignRequests::referenceCount($images); ?>
                <div class="order-design-media">
                    <div class="order-media-head">
                        <h3><?= $studio ? 'Design preview' : 'Submitted references' ?> <span class="order-media-count"><?= count($images) ?></span></h3>
                        <span class="order-media-hint">Click to enlarge</span>
                    </div>
                    <div class="request-review-images">
                        <?php foreach ($images as $kind): ?>
                            <?php $url = request_image_url($kind, $id); $imgLabel = CustomDesignRequests::imageLabel($kind, $referenceTotal); ?>
                            <a data-image-preview aria-haspopup="dialog" href="<?= request_escape($url) ?>" <?= $studio && $kind === 'reference' ? 'data-studio-reference-preview' : '' ?>><img src="<?= request_escape($url) ?>" alt="<?= request_escape($imgLabel) ?>"><span><?= request_escape($imgLabel) ?></span></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($studio && !empty($shoe['components'])): ?>
            <details class="order-inline-disclosure">
                <summary><span>Design choices (<?= count($shoe['components']) ?> parts)</span><?= customer_icon('chevron', 'order-disclosure-chevron') ?></summary>
                <ul class="order-spec-grid">
                    <?php foreach ($shoe['components'] as $part): ?>
                        <li><strong><?= request_escape($part['component']) ?></strong><span><?= request_escape(($part['color'] ?? $part['colorOptionId']) . ' / ' . ($part['finish'] ?? $part['finishOptionId']) . ' / ' . ($part['pattern'] ?? $part['patternOptionId'])) ?><?php if (isset($part['patternToneMode'])): ?> &middot; <?= request_escape(ucfirst($part['patternToneMode'])) ?> tone<?php endif; ?></span></li>
                    <?php endforeach; ?>
                    <?php foreach (($shoe['accessories'] ?? []) as $accessory): ?><li><strong>Accessory</strong><span><?= request_escape($accessory) ?></span></li><?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
            <?php if ($studio && isset($shoe['configuration'])): ?>
                <?php $order3dId=$id; require __DIR__.'/order-design-3d.php'; ?>
                <script type="application/json" data-studio-request-preview><?= json_encode(['config' => $shoe['configuration'], 'version' => $shoe['presentation_version'] ?? null], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
                <script type="module" src="<?= request_escape(app_url('src/js/studio/request-preview.js')) ?>"></script>
            <?php endif; ?>
        </section>

        <?php if (isset($opRules)): ?>
            <?php require __DIR__ . '/order-payment-records.php'; ?>
            <?php require __DIR__ . '/order-workspace.php'; ?>
        <?php endif; ?>

        <section class="request-panel order-history-card" id="order-history">
            <details class="order-inline-disclosure" open>
                <summary><span>Status timeline (<?= count($events) ?>)</span><?= customer_icon('chevron', 'order-disclosure-chevron') ?></summary>
                <ol class="order-timeline-list">
                    <?php foreach ($events as $event): ?>
                        <li>
                            <div class="order-timeline-head"><strong><?= request_escape($event['label']) ?></strong><time><?= request_escape(date('M j, Y · g:i a', strtotime($event['created_at']))) ?></time></div>
                            <?php if ($event['message'] !== ''): ?><p class="request-text"><?= request_escape($event['message']) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </details>
        </section>

        <?php if (isset($opRules)): ?>
            <?php require __DIR__ . '/delivery-cancellation.php'; ?>
        <?php endif; ?>
    </div>

    <aside class="order-workspace-rail" aria-label="Order action, customer, and payment summary">
        <?= $adminActionPanel ?>
        <section class="request-panel order-rail-card">
            <h2>Customer &amp; delivery</h2>
            <?php
                $customerFullName = trim($order['firstname'] . ' ' . $order['lastname']);
                $requestContact = !empty($shoe['request_details']) ? $shoe['request_details'] : null;
                $sameRecipient = $requestContact && strcasecmp(trim((string) ($requestContact['contact_name'] ?? '')), $customerFullName) === 0;
            ?>
            <div class="order-rail-section">
                <p class="order-rail-person">
                    <strong><?= request_escape($customerFullName) ?></strong>
                    <span><?= request_escape($order['email']) ?></span>
                    <?php if ($sameRecipient && !empty($requestContact['contact_phone'])): ?>
                        <span><?= request_escape($requestContact['contact_phone']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($requestContact): ?>
            <dl class="order-rail-meta">
                <?php if (!$sameRecipient): ?>
                <div><dt>Recipient</dt><dd><?= request_escape($requestContact['contact_name']) ?><br><?= request_escape($requestContact['contact_phone']) ?></dd></div>
                <?php endif; ?>
                <div><dt><?= $requestContact['fulfillment'] === 'pickup' ? 'Fulfillment' : 'Delivery address' ?></dt><dd><?= $requestContact['fulfillment'] === 'pickup' ? 'Store pickup' : (!empty($requestContact['delivery_address']) ? nl2br(request_escape($requestContact['delivery_address'])) : 'Delivery') ?></dd></div>
            </dl>
            <?php endif; ?>
            <?php if ($quote && $own && trim((string) $quote['shoe_instructions']) !== ''): ?>
            <div class="order-rail-section">
                <h3>Shipping your shoes to VELTRA</h3>
                <p class="request-text"><?= nl2br(request_escape($quote['shoe_instructions'])) ?></p>
            </div>
            <?php endif; ?>
        </section>

        <?php if ($quote): ?>
        <section class="request-panel order-rail-card request-quote-panel" id="order-quote">
            <div class="order-rail-heading">
                <h2><?= $studio ? 'Payment summary' : 'Quote summary' ?></h2>
                <span class="ui-badge ui-badge--<?= $order['payment_verified'] ? 'success' : (($order['payment_method'] ?? 'card') === 'cod' ? 'warning' : 'neutral') ?>"><?= $order['payment_verified'] ? 'Paid' : (($order['payment_method'] ?? 'card') === 'cod' ? 'COD' : 'Awaiting payment') ?></span>
            </div>
            <dl class="request-pricing">
                <div><dt><?= $studio ? 'Shoe &amp; customization (' . (int) $shoe['quantity'] . ((int) $shoe['quantity'] === 1 ? ' pair)' : ' pairs)') : 'Customization' ?></dt><dd><?= request_money((int) $quote['customization_centavos']) ?></dd></div>
                <?php if ($catalog): ?><div><dt>VELTRA shoe</dt><dd><?= request_money((int) $quote['shoe_centavos']) ?></dd></div><?php endif; ?>
                <div><dt>Delivery</dt><dd><?= request_money((int) $quote['delivery_centavos']) ?></dd></div>
                <div><dt>Total</dt><dd><?= request_money((int) $quote['customization_centavos'] + (int) $quote['shoe_centavos'] + (int) $quote['delivery_centavos']) ?></dd></div>
            </dl>
            <?php if ($quote['message'] !== '' && $quote['message'] !== 'Fixed 3D catalog price confirmed at checkout.'): ?>
            <div class="order-rail-section">
                <h3>Quote note</h3>
                <p class="request-text"><?= nl2br(request_escape($quote['message'])) ?></p>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </aside>
</div>
<?php return; endif; ?>
<div class="request-details-layout">
<section class="request-panel request-details-overview" id="order-design">
    <div class="request-summary">
        <h2><?= $adminArea?'Customer &amp; design':'Your design' ?></h2>
        <?php render_request_status($status,$order['shoe_source']); ?>
    </div>
    <?php if(!$adminArea): ?><div class="customer-design-body"><div class="customer-design-copy"><?php endif; ?>
    <?php if ($adminArea): ?><p class="request-text"><strong><?= request_escape(trim($order['firstname'] . ' ' . $order['lastname'])) ?></strong><br><?= request_escape($order['email']) ?></p><?php endif; ?>
    <?php if ($studio): ?>
        <p class="customer-design-heading"><strong><?= request_escape($shoe['name']) ?></strong><span><?= request_escape($shoe['template_name']) ?> &middot; Size <?= (int) $shoe['eu_size'] ?> &middot; Qty <?= (int) $shoe['quantity'] ?></span></p>
        <details>
            <summary>Design choices</summary>
            <ul class="request-list">
                <?php foreach ($shoe['components'] as $part): ?>
                    <li><?= request_escape($part['component']) ?>: <?= request_escape(($part['color'] ?? $part['colorOptionId']) . ' / ' . ($part['finish'] ?? $part['finishOptionId']) . ' / ' . ($part['pattern'] ?? $part['patternOptionId'])) ?><?php if (isset($part['patternToneMode'])): ?> &middot; <?= request_escape(ucfirst($part['patternToneMode'])) ?> tone<?php endif; ?></li>
                <?php endforeach; ?>
                <?php foreach (($shoe['accessories'] ?? []) as $accessory): ?><li><?= request_escape($accessory) ?></li><?php endforeach; ?>
            </ul>
        </details>
        <?php if (isset($shoe['pricing'])&&($adminArea||!$fixedStudio)): ?>
            <p class="request-text"><?= $fixedStudio?'Design subtotal':'Calculated design price' ?>: <strong><?= request_money((int) $shoe['pricing']['lineCentavos']) ?></strong><br><small><?= request_money((int) $shoe['pricing']['unitCentavos']) ?> per pair &times; <?= (int) $shoe['quantity'] ?>. <?= $fixedStudio?'Confirmed at checkout.':'Review the current price at checkout.' ?></small></p>
        <?php elseif(isset($shoe['pricing'])&&$fixedStudio): ?><p class="order-design-unit-note"><?= request_money((int)$shoe['pricing']['unitCentavos']) ?> per pair &middot; Price confirmed at checkout.</p><?php endif; ?>
    <?php else: ?>
        <div class="customer-design-source">
            <span class="customer-design-source__label">Shoe source</span>
            <strong><?= $own ? 'Customer-owned shoes' : request_escape($shoe['name'] ?? 'VELTRA shoe') ?></strong>
            <?php if (!$own && !empty($shoe['color'])): ?><span class="customer-design-source__meta"><?= request_escape($shoe['color'] . ' · Size ' . (int) ($shoe['eu_size'] ?? 0)) ?></span><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($shoe['request_details'])&&($adminArea||!AdminOperations::enabled($conn)||in_array($status,['under_review','changes_requested','quoted','declined','cancelled','rejected'],true))): $requestContact=$shoe['request_details']; ?>
        <dl class="order-info-grid"><div><dt>Contact</dt><dd><strong><?= request_escape($requestContact['contact_name']) ?></strong><span><?= request_escape($requestContact['contact_phone']) ?></span></dd></div><div><dt>Fulfillment</dt><dd><strong><?= request_escape($requestContact['fulfillment']==='pickup'?'Store pickup':'Delivery') ?></strong><?php if(!empty($requestContact['delivery_address'])): ?><span><?= request_escape($requestContact['delivery_address']) ?></span><?php endif; ?></dd></div></dl>
    <?php endif; ?>
    <?php if ($order['notes'] !== ''): ?>
        <div class="customer-design-notes">
            <h3>Design notes</h3>
            <p class="request-text"><?= request_escape($order['notes']) ?></p>
        </div>
    <?php endif; ?>
    <?php if(!$adminArea): ?></div><div class="customer-design-visuals"><?php endif; ?>
    <?php if ($catalog && !empty($shoe['image'])): ?>
        <figure class="request-preview"><img src="<?= request_escape(app_url($shoe['image'])) ?>" alt="<?= request_escape($shoe['name']) ?>"></figure>
    <?php endif; ?>
    <?php if ($images): $referenceTotal = CustomDesignRequests::referenceCount($images); ?><h3 class="my-orders-files-heading"><?= !$adminArea&&$studio?'Design preview':(count($images) > 1 ? 'Submitted images (' . count($images) . ')' : 'Submitted images') ?></h3><?php endif; ?>
    <div class="request-review-images">
        <?php foreach ($images as $kind): ?>
            <?php $url = request_image_url($kind, $id); $imgLabel = CustomDesignRequests::imageLabel($kind, $referenceTotal ?? 1); ?>
            <a data-image-preview aria-haspopup="dialog" href="<?= request_escape($url) ?>" <?= $studio && $kind === 'reference' ? 'data-studio-reference-preview' : '' ?>><span class="customer-design-thumb"><img src="<?= request_escape($url) ?>" alt="<?= request_escape($imgLabel) ?>"></span><span class="customer-design-thumb-label"><?= request_escape($imgLabel) ?></span></a>
        <?php endforeach; ?>
    </div>
    <?php if ($studio && isset($shoe['configuration'])): ?>
        <script type="application/json" data-studio-request-preview><?= json_encode(['config' => $shoe['configuration'], 'version' => $shoe['presentation_version'] ?? null], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        <script type="module" src="<?= request_escape(app_url('src/js/studio/request-preview.js')) ?>"></script>
    <?php endif; ?>
    <?php if(!$adminArea): ?></div></div><?php endif; ?>
    <?php if (!$adminArea && $status === 'changes_requested'): ?>
        <?php $revisionFeedback = $events[0]['message'] ?? ''; if ($revisionFeedback !== ''): ?><div class="request-notice" data-revision-feedback><strong>Changes requested</strong><p><?= request_escape($revisionFeedback) ?></p></div><?php endif; ?>
        <?php if ($studio && AdminOperations::enabled($conn)): ?>
            <p><a class="request-primary" href="<?= request_escape(app_url('views/customer/customize.php?template='.$shoe['template_slug'].'&mode=new&revisionRequest='.$id)) ?>">Edit requested revision in 3D</a></p>
            <p>The original submission is kept. Review the updated design and continue through checkout when it is ready.</p>
        <?php elseif ($studio): ?>
            <form method="post" action="<?= request_escape($actionUrl) ?>">
                <?php $fields(); ?>
                <div class="request-field"><label for="studio-revision">Describe the changes for VELTRA</label><textarea id="studio-revision" name="notes" maxlength="1500" rows="3" required></textarea></div>
                <button class="request-primary" name="action" value="revise_studio">Send changes for review</button>
            </form>
        <?php else: ?>
            <a class="request-primary" href="<?= request_escape(request_form_url(['revise' => $id])) ?>">Revise Request</a>
        <?php endif; ?>
    <?php endif; ?>
</section>
<div class="request-details-side">
<?php if($studio && !$adminArea && in_array($status,['under_review','quoted','declined'],true)): ?><section class="request-panel" id="order-checkout"><p class="overline">3D DESIGN · CHECKOUT</p><h2>Your design is ready.</h2><p>Confirm the calculated price and choose pickup or delivery. No separate quote is needed.</p><a class="request-primary" href="<?= request_escape(app_url('views/customer/checkout.php?studio_request='.$id)) ?>">Continue to checkout <?= customer_icon('arrow') ?></a></section><?php endif; ?>
<?php if ($quote&&($adminArea||!$fixedStudio||!AdminOperations::enabled($conn))): ?>
<section class="request-panel request-quote-panel">
    <h2 id="order-quote"><?= $studio?'Price breakdown':(!$adminArea&&$status==='quoted'?'Your quote is ready':(!$adminArea&&$status==='accepted'?'Accepted quote':'Quote')) ?></h2>
    <?php if(!$adminArea&&$status==='quoted'): ?><p class="quote-lead">Review the breakdown below. Accept the quote to continue to payment, or decline if it doesn’t suit your request.</p><?php endif; ?>
    <div class="quote-summary-grid">
        <dl class="request-pricing">
            <div><dt><?= $studio ? 'Shoe and customization ('.(int)$shoe['quantity'].((int)$shoe['quantity']===1?' pair)':' pairs)') : 'Customization' ?></dt><dd><?= request_money((int) $quote['customization_centavos']) ?></dd></div>
            <?php if ($catalog): ?><div><dt>VELTRA shoe</dt><dd><?= request_money((int) $quote['shoe_centavos']) ?></dd></div><?php endif; ?>
            <div><dt>Delivery</dt><dd><?= request_money((int) $quote['delivery_centavos']) ?></dd></div>
            <div><dt>Total</dt><dd><?= request_money((int) $quote['customization_centavos'] + (int) $quote['shoe_centavos'] + (int) $quote['delivery_centavos']) ?></dd></div>
        </dl>
        <?php if ($quote['message'] !== '' || ($own && !$adminArea && $status === 'quoted')): ?>
        <div class="quote-notes-stack">
            <?php if ($quote['message'] !== ''): ?><div class="quote-note-box"><strong>Message from VELTRA</strong><p class="request-text"><?= request_escape($quote['message']) ?></p></div><?php endif; ?>
            <?php if($own&&!$adminArea&&$status==='quoted'): ?><div class="quote-note-box quote-note-box--shipping"><h3>Shipping your shoes to VELTRA</h3><p><?= nl2br(request_escape($quote['shoe_instructions'])) ?></p></div><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php if (!$studio && !$adminArea && $status === 'quoted'): ?>
        <?php $quoteAddresses = new CustomerAddress($conn); $quoteNeedsAddress = DeliveryWorkflow::managed($order) && $quoteAddresses->installed() && $quoteAddresses->saved((int)$currentUser['user_id']) === ''; ?>
        <div class="request-actions quote-response-bar">
            <?php if ($quoteNeedsAddress): ?>
                <a class="request-primary" href="<?= request_escape(CustomerAddress::profileUrl('quote:'.$id)) ?>">Add delivery address to accept quote</a>
            <?php else: ?>
            <form class="quote-accept-form" action="<?= request_escape($actionUrl) ?>" method="post">
                <?php $fields(); ?>
                <div class="quote-payment-field">
                    <label for="quote-payment-method">Payment method</label>
                    <select id="quote-payment-method" name="payment_method" required>
                        <?php foreach (ReadyPairOrders::checkoutMethods($conn) as $method => $text): ?>
                            <option value="<?= request_escape($method) ?>"><?= request_escape($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button name="action" value="accept" class="request-primary quote-btn-accept">Accept Quote</button>
            </form>
            <?php endif; ?>
            <form class="quote-decline-form" action="<?= request_escape($actionUrl) ?>" method="post">
                <?php $fields(); ?>
                <button name="action" value="decline" class="request-secondary quote-btn-decline">Decline Quote</button>
            </form>
        </div>
    <?php endif; ?>
    <?php if ($adminArea || in_array($status, ['accepted', 'in_production', 'quality_check', 'shipped', 'ready_for_pickup', 'completed'], true)): ?>
        <h3><?= $order['payment_verified'] ? 'Payment verified' : (($order['payment_method']??'card')==='cod'?'Cash on Delivery':'Card payment via Stripe') ?></h3>
        <?php if(!$order['payment_verified']&&($order['payment_method']??'card')!=='cod'): ?><p><?= $adminArea?'The customer pays in My Orders after accepting the quote. Stripe confirms successful payments automatically.':'Complete your card payment in Payments below. Confirmation is automatic.' ?></p><?php endif; ?>
        <?php if ($own): ?><h3>Shipping your shoes to VELTRA</h3><p class="request-text"><?= nl2br(request_escape($quote['shoe_instructions'])) ?></p><?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($adminArea): require __DIR__ . '/request-admin-actions.php'; endif; ?>
    <?php $opDeferWorkspace=$adminArea; require __DIR__ . '/order-operations.php'; ?>
<?php if($adminArea): ?></div></div><div class="admin-order-secondary"><?php if(isset($opRules)): require __DIR__ . '/order-payment-records.php'; require __DIR__ . '/order-workspace.php'; endif; endif; ?>

<details class="request-panel request-history" id="order-history"><summary><span>Request history <small>(<?= count($events) ?>)</small></span><?= customer_icon('chevron', 'order-disclosure-chevron') ?></summary>
    <h2>Request history</h2>
    <ol class="request-list">
        <?php foreach ($events as $event): ?>
            <li><strong><?= request_escape($event['label']) ?></strong><br><small><?= request_escape(date('M j, Y · g:i a', strtotime($event['created_at']))) ?></small>
                <?php if ($event['message'] !== ''): ?><p class="request-text"><?= request_escape($event['message']) ?></p><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</details>

</div>
<?php if(!$adminArea): ?></div><?php endif; ?>

