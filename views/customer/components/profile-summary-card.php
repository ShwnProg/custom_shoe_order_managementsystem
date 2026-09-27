<?php
/** @var array $profileData */
?>
<section class="profile-summary-card" aria-labelledby="profile-summary-name">
    <span class="profile-summary-card__avatar"><?= htmlspecialchars($profileData['initials'], ENT_QUOTES, 'UTF-8') ?></span>
    <div><p class="overline">SOLEFORM MEMBER</p><h2 id="profile-summary-name"><?= htmlspecialchars($profileData['fullName'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($profileData['email'], ENT_QUOTES, 'UTF-8') ?></p></div>
    <button class="button button--outline button--compact" type="button" data-edit-profile="personal"><?= customer_icon('edit') ?> Edit profile</button>
</section>
