<?php $shop=$settings->get('shop',[]); ?>
<section class="request-panel admin-form-panel">
    <h2>Shop and delivery settings</h2><p>Changes apply to new checkouts. Existing order totals stay unchanged.</p>
    <form action="<?= request_escape($actionUrl) ?>" method="post">
        <?php $settingsFields('settings'); ?>
        <fieldset class="admin-form-section"><legend>Delivery</legend>
            <div class="request-field"><label for="delivery-fee">Standard delivery fee (PHP)</label><input id="delivery-fee" name="delivery_fee" type="number" min="0" max="10000" step=".01" value="<?= number_format(($shop['delivery_centavos']??(ready_delivery_fee()??10000))/100,2,'.','') ?>" required><small>Applies to new delivery orders paid by card or COD. Store pickup has no delivery charge.</small></div>
            <div class="request-field"><label for="setting-pickup">Pickup address and instructions</label><textarea id="setting-pickup" name="pickup" maxlength="1500" rows="3"><?= request_escape($shop['pickup']??'') ?></textarea></div>
        </fieldset>
        <fieldset class="admin-form-section"><legend>Payments and contact</legend>
            <div class="request-field"><label for="setting-payment_instructions">Internal payment notes</label><textarea id="setting-payment_instructions" name="payment_instructions" maxlength="1500" rows="3" aria-describedby="payment-setting-help"><?= request_escape($shop['payment_instructions']??'') ?></textarea><small id="payment-setting-help">Staff reference for historical collections. Customers use card payment or delivery COD.</small></div>
            <div class="request-field"><label for="setting-contact">Shop contact information</label><textarea id="setting-contact" name="contact" maxlength="500" rows="3"><?= request_escape($shop['contact']??'') ?></textarea></div>
        </fieldset>
        <div class="admin-form-actions"><button class="request-primary" name="action" value="shop_settings">Save settings</button></div>
    </form>
</section>
