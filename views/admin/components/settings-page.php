<?php $shop=$settings->get('shop',[]); ?>
<nav class="request-panel" aria-label="Related settings"><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'templates'])) ?>">Templates &amp; Options</a> · <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'security'])) ?>">Account security</a> · <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'audit'])) ?>">Activity log</a></nav>
<section class="request-panel admin-form-panel">
    <p class="admin-context-note">Changes apply to new checkouts. Existing order totals stay unchanged.</p>
    <form action="<?= request_escape($actionUrl) ?>" method="post">
        <?php $settingsFields('settings'); ?>
        <fieldset class="admin-form-section"><legend>Delivery</legend>
            <div class="request-field"><label for="delivery-fee">Standard delivery fee (PHP)</label><input id="delivery-fee" name="delivery_fee" type="number" min="0" max="10000" step=".01" value="<?= number_format(($shop['delivery_centavos']??(ready_delivery_fee()??10000))/100,2,'.','') ?>" required><small>Applies to new delivery orders paid by card or COD. Store pickup has no delivery charge.</small></div>
            <div class="request-field"><label for="setting-pickup">Pickup address and instructions</label><textarea id="setting-pickup" name="pickup" maxlength="1500" rows="3"><?= request_escape($shop['pickup']??'') ?></textarea></div>
        </fieldset>
        <fieldset class="admin-form-section"><legend>Payments and contact</legend>
            <details class="payment-message-guide" data-payment-guide>
                <summary><?= customer_icon('payments') ?><span>How payments work</span><?= customer_icon('chevron') ?></summary>
                <div data-payment-guide-copy>
                    <p><strong>Card payments</strong><br>Customers pay securely through Stripe in My Orders. Successful payments are confirmed automatically.</p>
                    <p><strong>Cash on Delivery</strong><br>Available for eligible ready-to-wear delivery orders. Record and verify the collection before completing the order.</p>
                </div>
            </details>
            <div class="request-field"><label for="setting-contact">Shop contact information</label><textarea id="setting-contact" name="contact" maxlength="500" rows="3"><?= request_escape($shop['contact']??'') ?></textarea></div>
        </fieldset>
        <div class="admin-form-actions"><button class="request-primary" name="action" value="shop_settings">Save settings</button></div>
    </form>
</section>
