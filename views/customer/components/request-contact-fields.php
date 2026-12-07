<?php
$requestContact = $requestContact ?? [];
$defaultRequestAddress = empty($currentUser) ? '' : (new CustomerAddress($conn))->saved((int)$currentUser['user_id']);
$contactValue = static fn(string $key, string $fallback = ''): string => request_escape(is_string($requestContact[$key] ?? null) ? $requestContact[$key] : $fallback);
?>
<div class="request-two-columns">
    <div class="request-field"><label for="request-contact-name">Full contact name</label><input id="request-contact-name" name="contact_name" maxlength="120" autocomplete="name" required value="<?= $contactValue('contact_name', trim(($currentUser['firstname']??'').' '.($currentUser['lastname']??''))) ?>"></div>
    <div class="request-field"><label for="request-contact-phone">Contact number</label><input id="request-contact-phone" name="contact_phone" type="tel" maxlength="32" autocomplete="tel" required value="<?= $contactValue('contact_phone', $currentUser['contact']??'') ?>"></div>
</div>
<input id="request-fulfillment" type="hidden" name="fulfillment" value="delivery"><p>Delivery — charges are included in your quote. If you provide your shoes, the quote will explain shipping them to VELTRA.</p>
<div class="request-field"><label for="request-delivery-address">Return delivery address</label><textarea id="request-delivery-address" name="delivery_address" autocomplete="street-address" rows="2" maxlength="400" required aria-describedby="request-delivery-address-help"><?= $contactValue('delivery_address', $defaultRequestAddress) ?></textarea><small id="request-delivery-address-help">We’ll deliver the finished shoes to this address.</small></div>
