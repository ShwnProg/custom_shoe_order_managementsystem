<?php
require_once __DIR__.'/../../config/admin_requests.php';
$section='profile';$title='Profile';$context=[];$id=0;
ob_start();if($flash): ?><p hidden data-admin-message="<?= $flash['error']?'error':'success' ?>"><?= request_escape($flash['message']) ?></p><?php endif; ?>
<div class="profile-page"><div class="profile-sections">
<?php require __DIR__.'/../customer/components/personal-info-section.php';require __DIR__.'/../customer/components/security-section.php'; ?>
</div></div>
<?php $content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
