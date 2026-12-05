<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';
$claimGuest = ($_GET['from'] ?? '') === 'storefront';
$currentUser = authenticated_user($conn);
enforce_customer_role($currentUser);
if (!$currentUser) {
    auth_session_start();
    $_SESSION['cart_login_return'] = true;
    header('Location: ' . app_url('views/auth/login.php'));
    exit;
}
$flash = request_take_flash();
$additionalStyles = ['src/css/custom-request.css', 'src/css/cart.css?v=2'];
$activePage = 'cart';
$title = 'Your Cart';
ob_start();
?>
<main id="main-content" class="inner-page cart-page" <?= $claimGuest ? 'data-claim-guest-cart' : '' ?>>
    <?php render_customer_page_header(
        'VELTRA / CART',
        'Your cart',
        'Review the shoes you selected before continuing to checkout.'
    ); ?>
    <section class="cart-content">
        <div class="customer-container cart-layout">
            <div class="cart-items-panel">
                <?php if ($flash): ?><p class="request-notice" role="<?= $flash['error'] ? 'alert' : 'status' ?>"><?= request_escape($flash['message']) ?></p><?php endif; ?>
                <header><div><p class="overline">YOUR SELECTION</p><h2>A step closer to yours.</h2></div><span data-cart-heading-count>0 items</span></header>
                <div class="cart-items" data-cart-items aria-label="Shoes in your cart"></div>
                <div class="cart-empty" data-cart-empty hidden>
                    <span><?= customer_icon('cart') ?></span><h2>Your cart is empty.</h2><p>Explore the collection and choose a pair to order as shown.</p>
                    <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Explore collection <?= customer_icon('arrow') ?></a>
                </div>
            </div>
            <aside class="cart-summary" data-cart-summary>
                <p class="overline">THE NEXT STEP</p><h2>Order summary</h2>
                <dl><div data-cart-ready-line><dt>Ready-to-wear shoes</dt><dd data-cart-subtotal>&#8369;0</dd></div><div data-cart-custom-review hidden><dt>3D designs</dt><dd data-cart-custom-subtotal></dd></div><div><dt>Delivery</dt><dd>At checkout</dd></div></dl>
                <div class="cart-summary__estimate"><span>Estimated subtotal</span><strong data-cart-estimate>&#8369;0</strong></div>
                <form method="post" action="<?= request_escape(app_url('views/customer/checkout.php') . '?cart=1') ?>" enctype="multipart/form-data" data-cart-checkout-form>
                    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                    <input type="hidden" name="cart_payload">
                    <button class="button button--dark" type="submit" data-cart-checkout data-checkout-group="ready">Checkout ready-to-wear <?= customer_icon('arrow') ?></button>
                    <button class="button button--dark" type="submit" data-cart-design-checkout data-checkout-group="designs" hidden>Checkout next 3D design <?= customer_icon('arrow') ?></button>
                </form>
                <p data-cart-review-note>Check out one 3D design at a time, starting with the first design in your cart. Other items stay here. Ready-to-wear shoes use a separate checkout.</p>
                <a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Continue shopping <?= customer_icon('arrow') ?></a>
            </aside>
        </div>
    </section>
</main>
<?php
$activeCartVariantsJson = json_encode(
    (new Catalog($conn))->activeCartVariants(),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
);
?>
<script type="application/json" id="veltra-cart-variants"><?= $activeCartVariantsJson ?></script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
