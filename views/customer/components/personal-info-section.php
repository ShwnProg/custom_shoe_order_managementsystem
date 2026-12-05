<?php
/**
 * View context supplied by the including page/controller.
 * @var array $profileData
 * @var array $profileInput
 */

$personalFields = [
    ['name' => 'firstName', 'label' => 'First name', 'value' => $profileData['firstName'], 'autocomplete' => 'given-name', 'required' => true],
    ['name' => 'lastName', 'label' => 'Last name', 'value' => $profileData['lastName'], 'autocomplete' => 'family-name', 'required' => true],
    ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $profileData['email'], 'autocomplete' => 'email', 'readonly' => true, 'hint' => 'Your sign-in email. Contact the shop if it needs to change.'],
    ['name' => 'phone', 'label' => 'Contact number', 'type' => 'tel', 'value' => $profileData['phone'], 'placeholder' => 'Add a contact number', 'autocomplete' => 'tel'],
];
?>
<section class="profile-card" id="personal" data-profile-section>
    <header><div><p class="overline"><?= customer_icon('user') ?> PERSONAL INFORMATION</p><h2>Your details</h2><p>Keep your name and contact number up to date for your orders.</p></div><button class="button button--outline button--compact" type="button" data-edit-profile="personal"><?= customer_icon('edit') ?> Edit</button></header>
    <form class="profile-form" data-profile-form="personal" data-profile-reopen="<?= $profileInput ? 'true' : 'false' ?>" method="post" action="<?= htmlspecialchars(app_url('controllers/account_process.php'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="personal">
        <p class="profile-edit-notice" data-profile-edit-notice role="status" hidden><?= customer_icon('edit') ?> You’re editing your details. Save your changes when you’re done.</p>
        <div class="profile-form__grid"><?php foreach ($personalFields as $field) { render_profile_field($field); } ?></div>
        <?php $editSection = 'personal'; require __DIR__ . '/profile-edit-actions.php'; ?>
    </form>
</section>
