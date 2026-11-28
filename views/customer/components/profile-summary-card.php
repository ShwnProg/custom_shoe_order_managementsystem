<?php
/** @var array $profileData */
?>
<section class="profile-summary-card" aria-labelledby="profile-summary-name">
    <span class="profile-summary-card__avatar" aria-hidden="true"><?= htmlspecialchars($profileData['initials'], ENT_QUOTES, 'UTF-8') ?></span>
    <div><p class="overline">VELTRA MEMBER</p><h2 id="profile-summary-name"><?= htmlspecialchars($profileData['fullName'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($profileData['email'], ENT_QUOTES, 'UTF-8') ?></p></div>
    <a class="button button--outline button--compact" href="<?= htmlspecialchars(app_url('views/customer/orders.php'), ENT_QUOTES, 'UTF-8') ?>"><?= customer_icon('bag') ?> View my orders</a>
</section>
