<?php
require_once __DIR__ . '/../../autoload.php';
require_once __DIR__ . '/../../config/auth_guard.php';
require_once __DIR__ . '/components/icon.php';
$currentUser = require_authenticated_user($conn);
$activePage = 'cart';
$title = 'Your Cart';
ob_start();
?>
<main id="main-content" class="inner-page cart-page">
    <section class="cart-page-header">
        <div class="customer-container"><p class="overline">YOUR SELECTION</p><div><h1>Your cart</h1><p>Review the shoes you selected before continuing to checkout.</p></div></div>
    </section>
    <section class="cart-content">
        <div class="customer-container cart-layout">
            <div class="cart-items-panel">
                <header><div><p class="overline">SELECTED SHOES</p><h2>Your pairs</h2></div><span data-cart-heading-count>0 items</span></header>
                <div class="cart-items" data-cart-items></div>
                <div class="cart-empty" data-cart-empty hidden>
                    <span><?= customer_icon('cart') ?></span><h2>Your cart is empty.</h2><p>Explore the collection and choose a pair to order as shown.</p>
                    <a class="button button--dark" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Explore collection <?= customer_icon('arrow') ?></a>
                </div>
            </div>
            <aside class="cart-summary" data-cart-summary>
                <p class="overline">ORDER SUMMARY</p><h2>Ready when you are.</h2>
                <dl><div><dt>Subtotal</dt><dd data-cart-subtotal>&#8369;0</dd></div><div><dt>Delivery</dt><dd>Calculated at checkout</dd></div></dl>
                <div class="cart-summary__total"><span>Estimated total</span><strong data-cart-total>&#8369;0</strong></div>
                <button class="button button--dark" type="button" data-cart-checkout>Continue to checkout <?= customer_icon('arrow') ?></button>
                <p>Taxes and delivery fees are calculated during checkout.</p>
                <a class="text-link" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>">Continue shopping <?= customer_icon('arrow') ?></a>
            </aside>
        </div>
    </section>
</main>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/customer.php'; ?>
