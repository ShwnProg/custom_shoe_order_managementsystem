<?php
/**
 * View context supplied by the including page/controller.
 * @var string $actionUrl
 * @var int $actor
 * @var array $currentUser
 * @var AdminSettings $settings
 */

$shop=$settings->get('shop',[]);
$personalInput=$_SESSION['profile_input']??[];unset($_SESSION['profile_input']);
$shopInput=$_SESSION['shop_settings_input']??[];unset($_SESSION['shop_settings_input']);
if(($shopInput['actor']??0)!==$actor)$shopInput=[];
$personalValue=static function(string $key,string $fallback)use($personalInput):string{return request_escape(is_string($personalInput[$key]??null)?$personalInput[$key]:$fallback);};
$shopValue=static function(string $key,string $fallback)use($shopInput):string{return request_escape(is_string($shopInput[$key]??null)?$shopInput[$key]:$fallback);};
?>
<p class="general-settings-intro">Manage your personal details and the shop’s delivery information.</p>
<div class="general-settings-grid">
<section class="ui-card general-settings-card" aria-labelledby="admin-personal-title" id="personal-details">
    <header class="general-settings-heading"><span class="general-settings-icon" aria-hidden="true"><?= customer_icon('user') ?></span><div><h2 id="admin-personal-title">Personal details</h2><p>Your name and contact information.</p></div></header>
    <form action="<?= request_escape(app_url('controllers/account_process.php')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="action" value="personal">
        <div class="general-settings-fields">
            <div class="request-two-columns">
                <div class="request-field"><label for="admin-first-name">First name</label><input id="admin-first-name" name="firstName" autocomplete="given-name" maxlength="50" required value="<?= $personalValue('firstName',$currentUser['firstname']) ?>"></div>
                <div class="request-field"><label for="admin-last-name">Last name</label><input id="admin-last-name" name="lastName" autocomplete="family-name" maxlength="50" required value="<?= $personalValue('lastName',$currentUser['lastname']) ?>"></div>
            </div>
            <div class="request-field"><label for="admin-contact">Contact number <span class="general-settings-optional">Optional</span></label><input id="admin-contact" name="phone" type="tel" autocomplete="tel" maxlength="32" placeholder="e.g. 0912 345 6789" value="<?= $personalValue('phone',$currentUser['contact']??'') ?>"></div>
            <div class="request-field"><label for="admin-email">Sign-in email</label><input id="admin-email" type="email" autocomplete="email" readonly value="<?= request_escape($currentUser['email']) ?>" aria-describedby="admin-email-help"><small id="admin-email-help">This email identifies your account and stays unchanged.</small></div>
        </div>
        <footer class="general-settings-footer"><button class="ui-btn--primary" type="submit" data-submitting-label="Saving…">Save personal details</button></footer>
    </form>
</section>
<section class="ui-card general-settings-card" aria-labelledby="admin-shop-title" id="shop-details">
    <header class="general-settings-heading"><span class="general-settings-icon" aria-hidden="true"><?= customer_icon('fulfillment') ?></span><div><h2 id="admin-shop-title">Shop settings</h2><p>Delivery pricing and customer contact details.</p></div></header>
    <form action="<?= request_escape($actionUrl) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="view" value="settings"><input type="hidden" name="settings_version" value="<?= (int)($shopInput['settings_version']??$settings->version('shop')) ?>">
        <div class="general-settings-fields">
            <div class="request-field"><label for="delivery-fee">Delivery fee (PHP)</label><input id="delivery-fee" name="delivery_fee" type="number" min="0" max="10000" step=".01" value="<?= $shopValue('delivery_fee',number_format(($shop['delivery_centavos']??(ready_delivery_fee()??10000))/100,2,'.','')) ?>" required aria-describedby="delivery-fee-help"><small id="delivery-fee-help">Applies to new orders. Existing order totals stay unchanged.</small></div>
            <div class="request-field"><label for="setting-contact">Shop contact information</label><textarea id="setting-contact" name="contact" maxlength="500" rows="3" placeholder="Shop phone number or contact instructions" aria-describedby="shop-contact-help"><?= $shopValue('contact',$shop['contact']??'') ?></textarea><small id="shop-contact-help">Shown to customers who need help with an order.</small></div>
            <div class="request-field"><label for="shop-shipping-address">Shop shipping address</label><textarea id="shop-shipping-address" name="shipping_address" autocomplete="street-address" maxlength="400" rows="3" aria-describedby="shop-shipping-address-help"><?= $shopValue('shipping_address', $shop['shipping_address']??'') ?></textarea><small id="shop-shipping-address-help">Customers use this address to send their own shoes or return items to VELTRA. Include the recipient, complete address and postal code.</small></div>
            <details class="payment-message-guide" data-payment-guide>
                <summary><?= customer_icon('payments') ?><span>How payments work</span><?= customer_icon('chevron') ?></summary>
                <div data-payment-guide-copy>
                    <p><strong>Card payments</strong><br>Customers pay securely through Stripe. Successful payments are confirmed automatically.</p>
                    <p><strong>Cash on Delivery</strong><br>Assigned Staff records the collection and verifies receipt of the remittance before completing the order. Admin can assist as backup.</p>
                </div>
            </details>
        </div>
        <footer class="general-settings-footer"><button class="ui-btn--primary" type="submit" name="action" value="shop_settings" data-submitting-label="Saving…">Save shop settings</button></footer>
    </form>
</section>
</div>
