<?php
$personalFields = [
    ['name' => 'firstName', 'label' => 'First name', 'value' => $profileData['firstName'], 'autocomplete' => 'given-name', 'required' => true],
    ['name' => 'lastName', 'label' => 'Last name', 'value' => $profileData['lastName'], 'autocomplete' => 'family-name', 'required' => true],
    ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $profileData['email'], 'autocomplete' => 'email', 'required' => true, 'hint' => 'Used for account and order communication.'],
    ['name' => 'phone', 'label' => 'Contact number', 'type' => 'tel', 'value' => $profileData['phone'], 'placeholder' => 'Add a contact number', 'autocomplete' => 'tel'],
];
?>
<section class="profile-card" id="personal" data-profile-section>
    <header><div><p class="overline">PERSONAL INFORMATION</p><h2>Your details</h2><p>Keep the information connected to your account accurate.</p></div><button class="button button--outline button--compact" type="button" data-edit-profile="personal"><?= customer_icon('edit') ?> Edit</button></header>
    <form class="profile-form" data-profile-form="personal" novalidate>
        <div class="profile-form__grid"><?php foreach ($personalFields as $field) { render_profile_field($field); } ?></div>
        <?php $editSection = 'personal'; require __DIR__ . '/profile-edit-actions.php'; ?>
    </form>
</section>
