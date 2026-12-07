<?php
/**
 * View context supplied by the including page/controller.
 * @var array{error:bool,message:string}|null $flash
 * @var PDO $conn
 * @var array $profileData
 * @var array $profileInput
 * @var bool $hasLocalPassword
 */

require_once __DIR__.'/../../config/admin_requests.php';
$section='profile';$title='Profile';$context=[];$id=0;
ob_start();if($flash): ?><p class="request-notice" hidden data-admin-message="<?= $flash['error']?'error':'success' ?>" role="<?= $flash['error']?'alert':'status' ?>"><?= request_escape($flash['message']) ?></p><noscript><p class="request-notice"><?= request_escape($flash['message']) ?></p></noscript><?php endif; ?>
<div class="profile-page"><div class="profile-sections">
<?php require __DIR__.'/../customer/components/personal-info-section.php';require __DIR__.'/../customer/components/security-section.php'; ?>
<?php $staffShopAddress = AdminSettings::shippingAddress($conn); ?>
<section class="profile-card" aria-labelledby="staff-shop-address">
    <header><div><h2 id="staff-shop-address">Shop shipping address</h2><p>Use this address when customers need to send their own shoes to VELTRA.</p></div></header>
    <p><?= $staffShopAddress !== '' ? nl2br(request_escape($staffShopAddress)) : 'Ask Admin to add the shop shipping address in General Settings.' ?></p>
</section>
</div></div>
<?php $content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
