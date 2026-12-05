<?php
/**
 * View context supplied by the including page/controller.
 * @var array $profileData
 */

$deliveryFields = [
    ['name' => 'addressLine', 'label' => 'Address line', 'value' => $profileData['delivery']['addressLine'], 'placeholder' => 'Add a street address', 'autocomplete' => 'street-address'],
    ['name' => 'city', 'label' => 'City', 'value' => $profileData['delivery']['city'], 'placeholder' => 'Add a city', 'autocomplete' => 'address-level2'],
    ['name' => 'province', 'label' => 'Province / region', 'value' => $profileData['delivery']['province'], 'placeholder' => 'Add a province or region', 'autocomplete' => 'address-level1'],
    ['name' => 'postalCode', 'label' => 'Postal code', 'value' => $profileData['delivery']['postalCode'], 'placeholder' => 'Add a postal code', 'autocomplete' => 'postal-code'],
];
?>
<section class="profile-card" id="delivery" data-profile-section>
    <header><div><p class="overline">DELIVERY DETAILS</p><h2>Where your pair arrives</h2><p>Prepare a preferred address for future custom orders.</p></div><button class="button button--outline button--compact" type="button" data-edit-profile="delivery"><?= customer_icon('edit') ?> Edit</button></header>
    <form class="profile-form" data-profile-form="delivery" novalidate>
        <div class="profile-form__grid"><?php foreach ($deliveryFields as $field) { render_profile_field($field); } ?></div>
        <?php $editSection = 'delivery'; require __DIR__ . '/profile-edit-actions.php'; ?>
    </form>
</section>
