<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/../../config/custom_requests.php';
require_once __DIR__ . '/components/icon.php';
require_once __DIR__ . '/components/page-header.php';
$claimGuest = ($_GET['from'] ?? '') === 'storefront';
$currentUser = authenticated_user($conn);
if (!$currentUser) {
    auth_session_start();
    $_SESSION['cart_login_return'] = true;
    header('Location: ' . app_url('views/auth/login.php'));
    exit;
}
$flash = request_take_flash();
$additionalStyles = ['src/css/custom-request.css'];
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
                <header><div><p class="overline">SELECTED SHOES</p><h2>Your pairs</h2></div><span data-cart-heading-count>0 items</span></header>
                <div class="cart-items" data-cart-items></div>
                <div class="cart-empty" data-cart-empty hidden>
                    <span><?= customer_icon('cart') ?></span><h2>Your cart is empty.</h2><p>Explore the collection and choose a pair to order as shown.</p>
                    <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Explore collection <?= customer_icon('arrow') ?></a>
                </div>
            </div>
            <aside class="cart-summary" data-cart-summary>
                <p class="overline">ORDER SUMMARY</p><h2>Ready when you are.</h2>
                <dl><div><dt>Ready pairs subtotal</dt><dd data-cart-subtotal>&#8369;0</dd></div><div data-cart-custom-review hidden><dt>Custom pairs</dt><dd>Quoted after review</dd></div><div><dt>Delivery</dt><dd>Calculated at checkout</dd></div></dl>
                <form method="post" action="<?= request_escape(app_url('views/customer/checkout.php') . '?cart=1') ?>" enctype="multipart/form-data" data-cart-checkout-form>
                    <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>">
                    <input type="hidden" name="cart_payload">
                    <button class="button button--dark" type="submit" data-cart-checkout>Continue to checkout <?= customer_icon('arrow') ?></button>
                </form>
                <p>Checkout is for ready-made pairs. For an older custom design in this cart, choose Continue customization to submit it for review.</p>
                <a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Continue shopping <?= customer_icon('arrow') ?></a>
            </aside>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
