<?php
$navigationGroups=[
    'Overview'=>['dashboard'],
    'Order operations'=>['requests','payments','production','fulfillment'],
    'Catalog'=>['products','templates'],
    'Administration'=>['reports','audit','settings','staff'],
];
$navigationAvailable=static function(string $key)use($conn,$currentUser,$operationsAvailable):bool{
    if(!$operationsAvailable&&in_array($key,['templates','reports','audit','settings','staff'],true))return false;
    return admin_section_allowed($conn,(int)$currentUser['user_id'],$key);
};
foreach($navigationGroups as $group=>$items):
    $items=array_values(array_filter($items,$navigationAvailable));if(!$items)continue;
    $groupId='admin-nav-'.strtolower(str_replace(' ','-',$group));
?>
<section class="admin-nav-group" aria-labelledby="<?= $groupId ?>">
    <h2 class="admin-nav-group-label" id="<?= $groupId ?>"><?= request_escape($group) ?></h2>
    <?php foreach($items as $key): [$label,$icon]=$sections[$key];if($key==='requests'): ?>
    <div class="admin-order-menu" data-order-active="<?= $orderMenuActive?'true':'false' ?>">
        <button type="button" class="admin-order-toggle <?= $orderMenuActive?'is-active':'' ?>" aria-expanded="<?= $orderMenuActive?'true':'false' ?>" aria-controls="admin-order-submenu"><?= customer_icon('bag') ?><span>Manage Orders</span><?= customer_icon('chevron','admin-order-chevron') ?></button>
        <div id="admin-order-submenu" class="admin-order-submenu" <?= $orderMenuActive?'':'hidden' ?>>
            <?php foreach(['studio','ready','requests'] as $child):if(!$navigationAvailable($child))continue; ?>
            <a href="<?= request_escape(admin_request_url(['view'=>$child])) ?>" <?= $orderMenuView===$child?'aria-current="page"':'' ?>><?= request_escape($sections[$child][0]) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <a href="<?= request_escape(admin_request_url(['view'=>$key])) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
    <?php endif;endforeach; ?>
</section>
<?php endforeach; ?>
