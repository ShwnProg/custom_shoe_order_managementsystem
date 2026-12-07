<?php
/** @var bool $profileCanSaveAddress */
$profileNavigation = [
    ['id' => 'personal', 'label' => 'Personal information', 'icon' => 'user'],
    ...(!empty($profileCanSaveAddress) ? [['id' => 'delivery-address', 'label' => 'Delivery address', 'icon' => 'location']] : []),
    ['id' => 'security', 'label' => 'Password & security', 'icon' => 'lock'],
];
?>
<nav class="profile-section-nav" aria-label="Profile settings sections">
    <p>Account settings</p>
    <?php foreach ($profileNavigation as $index => $item): ?>
        <a class="<?= $index === 0 ? 'is-active' : '' ?>" href="#<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>" data-profile-nav><?= customer_icon($item['icon']) ?><span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span></a>
    <?php endforeach; ?>
    <form class="profile-logout" action="<?= htmlspecialchars(app_url('controllers/logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit"><?= customer_icon('logout') ?><span>Log out</span></button>
    </form>
</nav>
