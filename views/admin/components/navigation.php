<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 * @var string $section
 * @var array $sections
 */
if(($currentUser['role']??'')==='staff'){
 $staffGroups=[
  'Workspace'=>['dashboard'=>['Dashboard','dashboard'],'tasks'=>['My Tasks','orders'],'returns'=>['Returns & Refunds','request']],
  'Catalog'=>['products'=>['Products','products'],'inventory'=>['Inventory','ready']],
  'Account'=>['profile'=>['Profile','user']],
 ];
 foreach($staffGroups as $groupLabel=>$items){
  echo '<div class="admin-sidebar-section"><p class="admin-sidebar-section-label">'.request_escape($groupLabel).'</p>';
  foreach($items as $view=>$item){
   $active=(!empty($orderId)?$view==='tasks':$section===$view);
   echo '<a href="'.request_escape(app_url('views/staff/workspace.php?view='.$view)).'" '.($active?'aria-current="page"':'').'>'.customer_icon($item[1]).'<span>'.request_escape($item[0]).'</span></a>';
  }
  echo '</div>';
 }
 return;
}

$activeDestination=in_array($section,['production','fulfillment'],true)?'orders':$section;
if(!empty($id)&&in_array($section,['requests','studio','ready'],true)&&($context['from']??'')==='orders')$activeDestination='orders';
foreach(admin_sidebar_groups() as $groupLabel=>$groupItems):
?>
<div class="admin-sidebar-section"><p class="admin-sidebar-section-label"><?= request_escape($groupLabel) ?></p>
<?php foreach($groupItems as $key=>$children):
    if(!admin_section_allowed($conn,(int)$currentUser['user_id'],$key))continue;
    [$label,$icon]=$sections[$key];
    if($children):
        $expanded=in_array($activeDestination,$children,true);
?>
<div class="admin-sidebar-group" data-nav-group="<?= request_escape($key) ?>" data-nav-active="<?= $expanded?'true':'false' ?>">
<button type="button" class="admin-sidebar-group-toggle<?= $expanded?' is-current-group':'' ?>" aria-expanded="<?= $expanded?'true':'false' ?>" aria-controls="admin-submenu-<?= request_escape($key) ?>"><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span><?= customer_icon('chevron','admin-sidebar-group-chevron') ?></button>
<div class="admin-sidebar-submenu" id="admin-submenu-<?= request_escape($key) ?>" <?= !$expanded?'hidden':'' ?>>
<?php foreach($children as $destination): if(!admin_section_allowed($conn,(int)$currentUser['user_id'],$destination))continue;
    $childLabel=$destination==='orders'?'All orders':($destination==='settings'?'General':$sections[$destination][0]);
?>
<a href="<?= request_escape(admin_request_url(['view'=>$destination])) ?>" <?= $activeDestination===$destination?'aria-current="page"':'' ?>><span><?= request_escape($childLabel) ?></span></a>
<?php endforeach; ?></div></div>
<?php else: ?>
<a href="<?= request_escape(admin_request_url(['view'=>$key])) ?>" <?= $activeDestination===$key?'aria-current="page"':'' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
<?php endif; endforeach; ?></div>
<?php endforeach; ?>
<noscript><style>.admin-sidebar-submenu[hidden]{display:block!important}.admin-sidebar-group-toggle{pointer-events:none}</style></noscript>
