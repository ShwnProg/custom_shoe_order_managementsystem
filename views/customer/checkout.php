<?php

require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/../../config/ready_orders.php';
require_once __DIR__ . '/components/icon.php';

header('Cache-Control: private, no-store');
$cartMode = ($_GET['cart'] ?? '') === '1';
$cartUrl = app_url('views/customer/cart.php');
$cartCheckoutUrl = app_url('views/customer/checkout.php') . '?cart=1';
$variant = filter_var($_GET['variant'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$quantity = filter_var($_GET['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99999]]) ?: 0;
$currentUser = authenticated_user($conn);
if (!$currentUser) {
    auth_session_start();
    if ($cartMode) {
        $_SESSION['cart_login_return'] = true;
    } elseif ($variant && $quantity) {
        $_SESSION['ready_checkout_return'] = ['variant' => $variant, 'quantity' => $quantity];
    }
    header('Location: ' . app_url('views/auth/login.php'));
    exit;
}

if (isset($_GET['studio_request'])) {
    try {
        $legacyId=filter_var($_GET['studio_request'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$legacyId) throw new DomainException('Choose a valid 3D order.');
        $_SESSION['cart_checkout_draft']=StudioOrders::legacyDraft($conn,(int)$currentUser['user_id'],$legacyId);
        header('Location: '.app_url('views/customer/checkout.php?cart=1'),true,303);
    } catch(DomainException $failure) { request_flash($failure->getMessage(),true); header('Location: '.request_order_url(),true,303); }
    exit;
}

$title = 'Checkout';
$activePage = 'templates';
$additionalStyles = ['src/css/custom-request.css', 'src/css/ready-checkout.css'];
$checkout = new ReadyPairOrders($conn);
$userId = (int) $currentUser['user_id'];
$deliveryFee = ready_delivery_fee();
$stripeAvailable = StripeCardPayments::available($conn);
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
$error = null;
$selection = null;
$lines = [];
$designs = [];
$draft = $cartMode ? ($_SESSION['cart_checkout_draft'] ?? null) : null;
if (($draft['user'] ?? null) !== $userId) $draft = null;

if ($cartMode && array_key_exists('cart_payload', $input)) {
    try {
        $csrf = $input['csrf_token'] ?? null;
        if (!csrf_is_valid(is_string($csrf) ? $csrf : null) || !is_string($input['cart_payload'])) {
            throw new DomainException('This cart session expired. Reload the cart and try again.');
        }
        $newDraft = CartCheckout::draft($input['cart_payload']);
        if ($newDraft['designs'] && $newDraft['quantities']) throw new DomainException('Check out 3D designs and ready-to-wear shoes separately using the two checkout buttons in your cart.');
        if (count($newDraft['designs'])>1) throw new DomainException('Check out one 3D design at a time. Your other designs stay in the cart.');
        $checkout->selections($newDraft['quantities']);
        $_SESSION['cart_checkout_draft'] = $newDraft + ['user' => $userId];
        header('Location: ' . $cartCheckoutUrl, true, 303);
    } catch (DomainException $failure) {
        request_flash($failure->getMessage(), true);
        header('Location: ' . $cartUrl, true, 303);
    }
    exit;
}

if (($input['card_action']??'')==='prepare') {
    header('Content-Type: application/json'); $preparedId=0; $preparedKind='ready';
    try {
        if (!csrf_is_valid(is_string($input['csrf_token']??null)?$input['csrf_token']:null)) {http_response_code(403);throw new DomainException('This checkout expired. Reload before paying.');}
        if (!$stripeAvailable || ($input['payment_method']??'')!=='card') throw new DomainException('Card payment is unavailable.');
        $key=(string)($input['checkout_key']??'');
        if (!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new DomainException('Reopen checkout before paying.');
        $fingerprint=hash('sha256',json_encode(['variant'=>$variant,'quantity'=>$quantity,'cart'=>$draft['quantities']??null,'input'=>array_intersect_key($input,array_flip(['contact_name','contact_phone','fulfillment','delivery_address','unit_centavos','delivery_centavos','prices','design_prices']))],JSON_THROW_ON_ERROR));
        if (isset($_SESSION['card_checkout_forms'][$key]) && $_SESSION['card_checkout_forms'][$key]!==$fingerprint) throw new DomainException('Payment has already started for the original order details. Open My Orders to continue that payment.');
        if ($cartMode) {
            if (!$draft || $draft['key']!==$key) throw new DomainException('Return to your cart and reopen checkout.');
            if ($draft['designs']) {
                if (count($draft['designs'])!==1 || $draft['quantities']) throw new DomainException('Place these designs first, then pay for each order from My Orders.');
                $preparedKind='request';
                $preparedId=StudioOrders::place($conn,$userId,$draft,$input,$deliveryFee)[0];
            } else $preparedId=$checkout->createLines($userId,$draft['quantities'],(array)($input['prices']??[]),$input,$deliveryFee);
            $_SESSION['cart_checkout_receipt']=['user'=>$userId,'items'=>$draft['receipt']];
        } else $preparedId=$checkout->create($userId,$variant,$quantity,$input,$deliveryFee);
        $_SESSION['card_checkout_forms'][$key]=$fingerprint;
        $_SESSION['card_checkout_forms']=array_slice($_SESSION['card_checkout_forms'],-20,null,true);
        echo json_encode((new StripeCardPayments($conn))->start($preparedKind,$preparedId,$userId));
    } catch(DomainException $e) {if(http_response_code()<400)http_response_code(422);echo json_encode(['error'=>$e->getMessage(),'order_url'=>$preparedId?($preparedKind==='request'?request_order_url($preparedId):ready_order_url($preparedId)):null]);}
    catch(Throwable $e) {error_log('Card checkout preparation failed: '.get_class($e));http_response_code(503);echo json_encode(['error'=>'Card payment could not be prepared. Please retry.','order_url'=>$preparedId?($preparedKind==='request'?request_order_url($preparedId):ready_order_url($preparedId)):null]);}
    exit;
}

try {
    if ($input) {
        $csrf = $input['csrf_token'] ?? null;
        if (!csrf_is_valid(is_string($csrf) ? $csrf : null)) {
            http_response_code(403);
            $error = 'This checkout expired. Review the order and try again.';
        } else {
            try {
                if (($input['payment_method']??'')==='card') throw new DomainException('Enter your card details below and use Pay now to complete checkout.');
                if ($cartMode) {
                    if (!$draft) throw new DomainException('Your cart checkout expired. Return to your cart to start again.');
                    if ($draft['designs']) {
                        $ids=StudioOrders::place($conn,$userId,$draft,$input,$deliveryFee);
                        unset($_SESSION['cart_checkout_draft']);
                        $_SESSION['cart_checkout_receipt']=['user'=>$userId,'items'=>$draft['receipt']];
                        request_flash(count($ids)>1?'Your 3D orders were placed. Complete payment for each order in My Orders.':'Your 3D order was placed at the confirmed price. Continue to payment below.');
                        header('Location: '.request_order_url(count($ids)===1?$ids[0]:0),true,303); exit;
                    }
                    CartCheckout::place($conn, $userId, $draft, $input, $deliveryFee);
                    unset($_SESSION['cart_checkout_draft']);
                    $_SESSION['cart_checkout_receipt'] = ['user' => $userId, 'items' => $draft['receipt']];
                    request_flash('Your ready-to-wear order was placed.');
                    header('Location: ' . request_order_url(), true, 303);
                    exit;
                }
                $id = $checkout->create($userId, $variant, $quantity, $input, $deliveryFee);
                request_flash('Order placed. You can track it here.');
                header('Location: ' . ready_order_url($id), true, 303);
                exit;
            } catch (DomainException $failure) {
                http_response_code(422);
                $error = $failure->getMessage();
            }
        }
    }
    if ($cartMode && $draft) {
        try {
            $lines = $checkout->selections($draft['quantities']);
            $designs = $draft['designs'];
            foreach ($designs as &$design) {
                $fresh=StudioCatalog::snapshot($design['shoe']['configuration'],(int)$design['shoe']['quantity']);
                $design['shoe']=array_replace($design['shoe'],$fresh);
            }
            unset($design);
        } catch (DomainException $failure) {
            http_response_code(422);
            $error = $failure->getMessage();
        }
    }
    $selection = !$cartMode && $variant ? $checkout->selection($variant) : null;
    if ($selection) {
        $lines = [$variant => $selection + ['quantity' => $quantity]];
        $cover = (new Catalog($conn))->products(false, (int) $selection['product_id'])[0] ?? null;
    }
} catch (PDOException $failure) {
    error_log('Ready-to-wear checkout unavailable: ' . $failure->getMessage());
    http_response_code(503);
    $error = 'Checkout is temporarily unavailable. Please try again.';
    $selection = null;
    $lines = $designs = [];
}

$available = $cartMode ? (bool) ($lines || $designs) : $selection && $quantity > 0 && $quantity <= (int) $selection['stock_quantity'];
$paymentsAvailable = $stripeAvailable || $deliveryFee !== null || (!$lines && $designs);
if (!$paymentsAvailable) $available = false;
$productUrl = $cartMode ? $cartUrl : ($selection
    ? app_url('views/customer/product.php?slug=' . rawurlencode($selection['slug']))
    : app_url('views/customer/collection.php'));
$fulfillment = ($input['fulfillment'] ?? '') === 'delivery' && $deliveryFee !== null ? 'delivery' : 'pickup';
$payment = $input['payment_method'] ?? '';
$studioOnly = (bool)$designs && !$lines;
$draftDetails = $studioOnly ? (reset($designs)['shoe']['request_details']??[]) : [];
if (!$input && $studioOnly) $fulfillment=($draftDetails['fulfillment']??'pickup')==='delivery' && $deliveryFee!==null ? 'delivery' : 'pickup';
if ($stripeAvailable && !$input) $payment='card';
if (!$stripeAvailable && $deliveryFee !== null && !$input && !$studioOnly) { $fulfillment='delivery'; $payment='cod'; }
if ($studioOnly && (!$stripeAvailable || count($designs)>1)) $payment='';
$checkoutKey = $input['checkout_key'] ?? '';
if (!is_string($checkoutKey) || !preg_match('/^[a-f0-9]{32}$/D', $checkoutKey)) {
    $checkoutKey = bin2hex(random_bytes(16));
}
$checkoutKey = $draft['key'] ?? $checkoutKey;
$value = static fn (string $field, string $fallback = '') => request_escape(is_string($input[$field] ?? null) ? $input[$field] : $fallback);

ob_start();
?>
<main id="main-content" class="customer-container ready-checkout<?= $studioOnly?' studio-order-checkout':'' ?>">
    <a class="ready-back" href="<?= request_escape($productUrl) ?>"><?= customer_icon('arrow') ?><?= $cartMode ? 'Back to cart' : ($selection ? 'Back to product' : 'Back to shop') ?></a>
    <h1>Checkout</h1>
    <?php if($available): ?><div class="flow-checkout-intro"><strong>Review your <?= $studioOnly?'custom design':'pair' ?> before placing the order.</strong>Confirm the size, quantity, contact details and fulfillment method. Your total below includes the selected delivery charge. <?= $studioOnly?'Your 3D price is calculated from your design options.':'Card payments and delivery cash on delivery have different payment steps.' ?></div><?php endif; ?>
    <?php if($studioOnly): ?><ol class="studio-checkout-steps" aria-label="Checkout progress"><li>01 · Your design</li><li aria-current="step">02 · Checkout</li><li>03 · Payment</li></ol><?php endif; ?>
    <?php if($studioOnly): ?><p class="ready-payment-note">Your 3D design price is calculated from your selected options. No separate quote is needed.</p><?php endif; ?>
    <?php if ($error): ?><p class="request-notice" role="alert"><?= request_escape($error) ?></p><?php endif; ?>
    <?php if (!$available): ?>
        <section class="request-panel">
            <h2><?= $paymentsAvailable?'Selection unavailable':'Checkout temporarily unavailable' ?></h2>
            <p><?= $paymentsAvailable?'Return to the shop to choose an available pair and quantity.':'Please contact VELTRA before placing a ready-to-wear order. You can still submit custom designs for review.' ?></p>
            <a class="request-primary" href="<?= request_escape($productUrl) ?>"><?= $cartMode ? 'Review your cart' : 'Choose a pair' ?></a>
        </section>
    <?php else:
        $subtotal = array_sum(array_map(static fn (array $line) => $line['unit_centavos'] * $line['quantity'], $lines)) + array_sum(array_map(static fn(array $d)=>(int)$d['shoe']['pricing']['lineCentavos'],$designs));
        $shipping = $fulfillment === 'delivery' ? $deliveryFee : 0;
    ?>
        <form method="post" class="ready-checkout-grid" data-ready-checkout <?= $studioOnly?'data-studio-checkout':'' ?> data-stripe-key="<?= request_escape(StripeCardPayments::publishableKey()) ?>" data-subtotal="<?= $subtotal ?>" data-delivery-fee="<?= $deliveryFee ?? 0 ?>">
            <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
            <input type="hidden" name="checkout_key" value="<?= request_escape($checkoutKey) ?>">
            <?php if ($cartMode): ?>
                <?php foreach ($lines as $line): ?><input type="hidden" name="prices[<?= (int) $line['id'] ?>]" value="<?= $line['unit_centavos'] ?>"><?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="unit_centavos" value="<?= $selection['unit_centavos'] ?>">
            <?php endif; ?>
            <input type="hidden" name="delivery_centavos" value="<?= $deliveryFee ?? 0 ?>">
            <?php foreach($designs as $designKey=>$design): ?><input type="hidden" name="design_prices[<?= request_escape($designKey) ?>]" value="<?= (int)$design['shoe']['pricing']['lineCentavos'] ?>"><?php endforeach; ?>
            <?php if ($lines || $designs): ?><section class="request-panel">
                <h2>Contact and fulfillment</h2>
                <div class="request-two-columns">
                    <div class="request-field"><label for="ready-name">Full name</label><input id="ready-name" name="contact_name" autocomplete="name" maxlength="120" required value="<?= $value('contact_name', $draftDetails['contact_name']??trim($currentUser['firstname'] . ' ' . $currentUser['lastname'])) ?>"></div>
                    <div class="request-field"><label for="ready-phone">Contact number</label><input id="ready-phone" name="contact_phone" type="tel" autocomplete="tel" maxlength="32" required value="<?= $value('contact_phone', $draftDetails['contact_phone']??($currentUser['contact'] ?? '')) ?>"></div>
                </div>
                <?php if ($deliveryFee !== null): ?>
                    <div class="request-field">
                        <label for="ready-fulfillment">Fulfillment method</label>
                        <select id="ready-fulfillment" name="fulfillment">
                            <option value="pickup" <?= $fulfillment === 'pickup' ? 'selected' : '' ?>>Store pickup</option>
                            <option value="delivery" <?= $fulfillment === 'delivery' ? 'selected' : '' ?>>Delivery</option>
                        </select>
                    </div>
                    <div class="request-field" data-delivery-address><label for="ready-address">Delivery address</label><textarea id="ready-address" name="delivery_address" autocomplete="street-address" maxlength="400" rows="3"><?= $value('delivery_address',$draftDetails['delivery_address']??'') ?></textarea></div>
                <?php else: ?>
                    <input type="hidden" name="fulfillment" value="pickup">
                    <h3>Store pickup</h3>
                    <p>Pick up your order once VELTRA confirms it is ready.</p>
                <?php endif; ?>
                <fieldset class="ready-payment-methods">
                    <legend>Payment method</legend>
                    <?php foreach ($studioOnly ? ($stripeAvailable && count($designs)===1 ? ['card'=>'Credit or debit card'] : []) : ReadyPairOrders::checkoutMethods($conn) as $key => $label): ?>
                        <label>
                            <input type="radio" name="payment_method" value="<?= $key ?>" required
                                <?= $payment === $key && ($key !== 'cod' || $fulfillment === 'delivery') ? 'checked' : '' ?>
                                <?= $key === 'cod' && $deliveryFee === null ? 'disabled' : '' ?>>
                            <span><?= request_escape($label) ?>
                                <?php if ($key === 'cod'): ?><small><?= $deliveryFee === null ? 'Available when delivery is enabled.' : 'Available for delivery orders.' ?></small><?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <div class="ready-card-fields" data-card-fields hidden><h3>Card details</h3><div data-card-element></div><p class="ready-payment-note">Your card details are handled securely by Stripe.</p></div>
                <p class="request-error" data-card-error role="alert" hidden></p>
            </section><?php endif; ?>
            <section class="request-panel ready-order-summary" aria-labelledby="ready-summary">
                <h2 id="ready-summary">Order summary</h2>
                <?php if(!$studioOnly): ?><p class="ready-payment-note">Stock is reserved when you place the order. For card orders, complete payment within one hour. An unfinished payment is checked before stock is released.</p><?php endif; ?>
                <?php foreach ($lines as $line): ?>
                    <div class="ready-product">
                        <?php if (!empty($cover)): ?><img width="88" height="66" src="<?= request_escape(app_url(Catalog::coverPath($cover))) ?>" alt=""><?php endif; ?>
                        <div><strong><?= request_escape($line['name']) ?></strong><small><?= request_escape($line['color']) ?> &middot; Size <?= (int) $line['eu_size'] ?> &middot; Qty <?= $line['quantity'] ?></small></div>
                    </div>
                <?php endforeach; ?>
                <?php if ($designs): ?>
                    <div class="ready-review-items">
                        <h3>3D designs</h3>
                        <?php foreach ($designs as $design): ?>
                            <div class="ready-product"><img src="<?= request_escape('data:'.$design['images']['reference']['mime'].';base64,'.base64_encode($design['images']['reference']['content'])) ?>" alt="<?= request_escape($design['shoe']['name']) ?>" width="88" height="66"><div><strong><?= request_escape($design['shoe']['name']) ?></strong><small><?= request_escape($design['shoe']['template_name']) ?> · Size <?= (int)$design['shoe']['eu_size'] ?> · Qty <?= (int)$design['shoe']['quantity'] ?></small><strong><?= request_money($design['shoe']['pricing']['lineCentavos']) ?></strong></div></div>
                        <?php endforeach; ?>
                        <p class="ready-payment-note">Production starts after payment is confirmed.<?= count($designs)>1?' Each design becomes a separate order with its own payment. Delivery is charged once for this checkout.':'' ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($lines || $designs): ?>
                <dl class="request-pricing">
                    <div><dt>Subtotal</dt><dd><?= request_money($subtotal) ?></dd></div>
                    <div><dt>Delivery</dt><dd data-ready-delivery><?= request_money($shipping) ?></dd></div>
                    <div><dt>Total</dt><dd data-ready-total aria-live="polite"><?= request_money($subtotal + $shipping) ?></dd></div>
                </dl>
                <p class="ready-payment-note" data-ready-payment-note aria-live="polite"><?= $studioOnly && $payment!=='card' ? 'Place your order, then continue payment from My Orders.' : ($payment === 'cod' && $fulfillment === 'delivery' ? 'Pay in cash when your order is delivered.' : 'Enter your card details to complete payment securely.') ?></p>
                <?php endif; ?>
                <button type="submit" class="request-primary" data-checkout-submit><?= $payment==='card'?'Pay now':($studioOnly?'Place 3D order':'Place order') ?></button>
            </section>
        </form>
        <script src="<?= request_escape(app_url('src/js/card-payment.js?v=journey-2')) ?>" defer></script>
        <script src="<?= request_escape(app_url('src/js/ready-checkout.js')) ?>" defer></script>
    <?php endif; ?>
</main>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/customer.php';

