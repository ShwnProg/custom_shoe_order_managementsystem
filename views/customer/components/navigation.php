<?php
$navigationItems = [
    ['id' => 'templates', 'label' => 'Customize & Shop', 'icon' => 'grid', 'href' => 'views/customer/collection.php'],
    ['id' => 'orders', 'label' => 'My Orders', 'icon' => 'bag', 'href' => 'views/customer/orders.php'],
    ['id' => 'saved', 'label' => 'Saved Designs', 'icon' => 'heart', 'href' => 'views/customer/saved.php'],
    ['id' => 'profile', 'label' => 'Profile', 'icon' => 'user', 'href' => 'views/customer/profile.php'],
];
$mobileNavigationItems = [
    array_replace($navigationItems[0], ['label' => 'Customize']),
    $navigationItems[1],
    $navigationItems[2],
    ['id' => 'cart', 'label' => 'Cart', 'icon' => 'cart', 'href' => 'views/customer/cart.php'],
    $navigationItems[3],
];
$initials = strtoupper(substr($currentUser['firstname'] ?? 'S', 0, 1) . substr($currentUser['lastname'] ?? 'F', 0, 1));
?>
<header class="customer-header">
    <div class="customer-container container customer-header__inner">
        <a class="customer-logo" href="<?= htmlspecialchars(app_url('views/customer/collection.php'), ENT_QUOTES, 'UTF-8') ?>" aria-label="VELTRA customization and shop home">
            <span class="customer-logo__mark"><img src="<?= htmlspecialchars(app_url('assets/brand/veltra-logo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="VELTRA" width="2026" height="327"></span>
        </a>
        <nav class="desktop-nav" aria-label="Customer navigation">
            <?php foreach ($navigationItems as $item): ?>
                <a class="<?= $activePage === $item['id'] ? 'is-active' : '' ?>" href="<?= htmlspecialchars(app_url($item['href']), ENT_QUOTES, 'UTF-8') ?>" <?= $activePage === $item['id'] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="customer-header__actions">
            <button class="icon-button notification-button" type="button" aria-label="Notifications" aria-expanded="false" data-notification-toggle>
                <?= customer_icon('bell') ?><span aria-hidden="true"></span>
            </button>
            <a class="icon-button cart-button <?= $activePage === 'cart' ? 'is-active' : '' ?>" href="<?= htmlspecialchars(app_url('views/customer/cart.php'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Shopping cart">
                <?= customer_icon('cart') ?><span class="cart-count" data-cart-count hidden>0</span>
            </a>
            <button class="account-chip" type="button" aria-expanded="false" aria-controls="account-menu" data-account-toggle>
                <span class="account-chip__avatar"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                <span><strong><?= htmlspecialchars($currentUser['firstname'] ?? 'Member', ENT_QUOTES, 'UTF-8') ?></strong><small>Customer</small></span>
            </button>
        </div>
        <div class="notification-panel" data-notification-panel hidden>
            <div class="notification-panel__heading"><strong>Notifications</strong><span>2 new</span></div>
            <a href="<?= htmlspecialchars(app_url('views/customer/orders.php'), ENT_QUOTES, 'UTF-8') ?>"><span class="notification-panel__dot"></span><span><strong>Your order is in production</strong><small>Order SF-1048 moved to the workshop.</small></span></a>
            <a href="<?= htmlspecialchars(app_url('views/customer/saved.php'), ENT_QUOTES, 'UTF-8') ?>"><span class="notification-panel__dot"></span><span><strong>Your design is waiting</strong><small>Continue Quiet Contrast when you’re ready.</small></span></a>
        </div>
        <div class="account-menu" id="account-menu" data-account-menu hidden>
            <div><span class="account-chip__avatar"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span><p><strong><?= htmlspecialchars(($currentUser['firstname'] ?? '') . ' ' . ($currentUser['lastname'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($currentUser['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></small></p></div>
            <a href="<?= htmlspecialchars(app_url('views/customer/profile.php'), ENT_QUOTES, 'UTF-8') ?>"><?= customer_icon('user') ?> Profile settings</a>
            <form action="<?= htmlspecialchars(app_url('controllers/logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit"><?= customer_icon('logout') ?> Log out</button>
            </form>
        </div>
    </div>
</header>
<nav class="mobile-nav" aria-label="Mobile customer navigation">
    <?php foreach ($mobileNavigationItems as $item): ?>
        <a class="<?= $activePage === $item['id'] ? 'is-active' : '' ?>" href="<?= htmlspecialchars(app_url($item['href']), ENT_QUOTES, 'UTF-8') ?>" <?= $activePage === $item['id'] ? 'aria-current="page"' : '' ?>>
            <span class="mobile-nav__icon"><?= customer_icon($item['icon']) ?><?php if ($item['id'] === 'cart'): ?><i class="cart-count" data-cart-count hidden>0</i><?php endif; ?></span><span><?= htmlspecialchars($item['label'] === 'Saved Designs' ? 'Saved' : $item['label'], ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    <?php endforeach; ?>
</nav>
