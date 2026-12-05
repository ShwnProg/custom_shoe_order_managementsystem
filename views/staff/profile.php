<?php
/**
 * View context supplied by the including page/controller.
 * @var array{error:bool,message:string}|null $flash
 */

require_once __DIR__.'/../../config/admin_requests.php';
$section='profile';$title='Profile';$context=[];$id=0;
ob_start();if($flash): ?><p class="request-notice" hidden data-admin-message="<?= $flash['error']?'error':'success' ?>" role="<?= $flash['error']?'alert':'status' ?>"><?= request_escape($flash['message']) ?></p><noscript><p class="request-notice"><?= request_escape($flash['message']) ?></p></noscript><?php endif; ?>
<div class="profile-page"><div class="profile-sections">
<?php require __DIR__.'/../customer/components/personal-info-section.php';require __DIR__.'/../customer/components/security-section.php'; ?>
</div></div>
<?php $content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
