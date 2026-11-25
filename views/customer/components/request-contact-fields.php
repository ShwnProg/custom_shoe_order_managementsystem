<?php
$requestContact = $requestContact ?? [];
$contactValue = static fn(string $key, string $fallback = ''): string => request_escape(is_string($requestContact[$key] ?? null) ? $requestContact[$key] : $fallback);
?>
<div class="request-two-columns">
    <div class="request-field"><label for="request-contact-name">Full contact name</label><input id="request-contact-name" name="contact_name" maxlength="120" autocomplete="name" required value="<?= $contactValue('contact_name', trim(($currentUser['firstname']??'').' '.($currentUser['lastname']??''))) ?>"></div>
    <div class="request-field"><label for="request-contact-phone">Contact number</label><input id="request-contact-phone" name="contact_phone" type="tel" maxlength="32" autocomplete="tel" required value="<?= $contactValue('contact_phone', $currentUser['contact']??'') ?>"></div>
</div>
<div class="request-field"><label for="request-fulfillment">Pickup or delivery</label><select id="request-fulfillment" name="fulfillment"><option value="pickup">Store pickup</option><option value="delivery" <?= ($requestContact['fulfillment']??'')==='delivery'?'selected':'' ?>>Delivery — fee confirmed in quote</option></select></div>
<div class="request-field"><label for="request-delivery-address">Delivery address <small>(required for delivery)</small></label><textarea id="request-delivery-address" name="delivery_address" autocomplete="street-address" rows="2" maxlength="400"><?= $contactValue('delivery_address') ?></textarea></div>
