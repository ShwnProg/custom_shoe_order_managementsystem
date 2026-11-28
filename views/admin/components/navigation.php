<?php
$navigationGroups=[
    'Overview'=>['dashboard'],
    'Order operations'=>['orders','payments','production'],
    'Catalog'=>['products','templates'],
    'Reports'=>['reports'],
    'Administration'=>['security','audit','settings','staff'],
];
$navigationAvailable=static function(string $key)use($conn,$currentUser,$operationsAvailable):bool{
    if(!$operationsAvailable&&in_array($key,['templates','reports','audit','settings','staff'],true))return false;
    return admin_section_allowed($conn,(int)$currentUser['user_id'],$key);
};
foreach($navigationGroups as $group=>$items):
    $items=array_values(array_filter($items,$navigationAvailable));if(!$items)continue;
    $groupId='admin-nav-'.strtolower(str_replace(' ','-',$group));
    $secondary=$group==='Administration';
?>
<?php if($secondary): ?><details class="admin-nav-group" <?= in_array($section,$items,true)?'open':'' ?>><summary>Administration</summary><?php else: ?><section class="admin-nav-group" aria-labelledby="<?= $groupId ?>"><h2 class="admin-nav-group-label" id="<?= $groupId ?>"><?= request_escape($group) ?></h2><?php endif; ?>
<?php foreach($items as $key):
    [$label,$icon]=$sections[$key];
    $selected=$section===$key||($key==='orders'&&in_array($section,['requests','studio','ready'],true))||($key==='production'&&$section==='fulfillment');
    $destination=['view'=>$key];
?>
<a href="<?= request_escape(admin_request_url($destination)) ?>" <?= $selected?'aria-current="page"':'' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
<?php endforeach; ?>
<?php if($secondary): ?></details><?php else: ?></section><?php endif; ?>
<?php endforeach; ?>
