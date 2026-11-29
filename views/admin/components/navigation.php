<?php
// Product setup and stock movements have distinct destinations.
foreach(['dashboard','orders','products','inventory','reports','settings'] as $key):
    if(!admin_section_allowed($conn,(int)$currentUser['user_id'],$key))continue;
    [$label,$icon]=$sections[$key];
    $selected=$section===$key||($key==='orders'&&in_array($section,['requests','studio','ready','payments','production','fulfillment'],true))||($key==='settings'&&in_array($section,['templates','audit','security'],true));
?>
<a href="<?= request_escape(admin_request_url(['view'=>$key])) ?>" <?= $selected?'aria-current="page"':'' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
<?php endforeach; ?>
