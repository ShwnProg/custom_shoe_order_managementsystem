<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 * @var string $section
 * @var array $sections
 */
if(($currentUser['role']??'')==='staff'){
 $staffActive=!empty($orderId)?'tasks':(($section==='inventory'&&($_GET['source']??'')==='templates')?'template_inventory':$section);
 $staffGroups=[
  'Workspace'=>['dashboard'=>['Dashboard','dashboard',null],'tasks'=>['My Tasks','orders',null],'returns'=>['Returns & Refunds','request',null]],
  'Catalog'=>['products'=>['Products','products',null],'inventory'=>['Inventory','ready',['inventory'=>'Ready-to-wear','template_inventory'=>'3D Templates']]],
  'Account'=>['profile'=>['Profile','user',null],'audit'=>['Activity Log','audit',null]],
 ];
 foreach($staffGroups as $groupLabel=>$items){
  echo '<div class="admin-sidebar-section"><p class="admin-sidebar-section-label">'.request_escape($groupLabel).'</p>';
  foreach($items as $view=>$item){
   [$label,$icon,$children]=$item;
   if(is_array($children)){
    $expanded=array_key_exists($staffActive,$children);
    echo '<div class="admin-sidebar-group" data-nav-group="'.request_escape($view).'" data-nav-active="'.($expanded?'true':'false').'">';
    echo '<button type="button" class="admin-sidebar-group-toggle'.($expanded?' is-current-group':'').'" aria-expanded="'.($expanded?'true':'false').'" aria-controls="admin-submenu-'.request_escape($view).'">'.customer_icon($icon).'<span>'.request_escape($label).'</span>'.customer_icon('chevron','admin-sidebar-group-chevron').'</button>';
    echo '<div class="admin-sidebar-submenu" id="admin-submenu-'.request_escape($view).'"'.(!$expanded?' hidden':'').'>';
    foreach($children as $childView=>$childLabel){
     echo '<a href="'.request_escape(app_url('views/staff/workspace.php?view='.$childView)).'" '.($staffActive===$childView?'aria-current="page"':'').'><span>'.request_escape($childLabel).'</span></a>';
    }
    echo '</div></div>';
   }else{
    $active=$staffActive===$view;
    echo '<a href="'.request_escape(app_url('views/staff/workspace.php?view='.$view)).'" '.($active?'aria-current="page"':'').'>'.customer_icon($icon).'<span>'.request_escape($label).'</span></a>';
   }
  }
  echo '</div>';
 }
 echo '<noscript><style>.admin-sidebar-submenu[hidden]{display:block!important}.admin-sidebar-group-toggle{pointer-events:none}</style></noscript>';
 return;
}

$activeDestination=in_array($section,['production','fulfillment'],true)?'orders':(($section==='inventory'&&($_GET['source']??'')==='templates')?'template_inventory':$section);
if(!empty($id)&&in_array($section,['requests','studio','ready'],true)&&($context['from']??'')==='orders')$activeDestination='orders';
foreach(admin_sidebar_groups() as $groupLabel=>$groupItems):
?>
<div class="admin-sidebar-section"><p class="admin-sidebar-section-label"><?= request_escape($groupLabel) ?></p>
<?php foreach($groupItems as $key=>$children):
    if(!admin_section_allowed($conn,(int)$currentUser['user_id'],$key))continue;
    [$label,$icon]=$sections[$key];
    $allowedChildren=$children?array_values(array_filter($children,static fn($d)=>admin_section_allowed($conn,(int)$currentUser['user_id'],$d))):[];
    if(count($allowedChildren)>1):
        $expanded=in_array($activeDestination,$allowedChildren,true);
?>
<div class="admin-sidebar-group" data-nav-group="<?= request_escape($key) ?>" data-nav-active="<?= $expanded?'true':'false' ?>">
<button type="button" class="admin-sidebar-group-toggle<?= $expanded?' is-current-group':'' ?>" aria-expanded="<?= $expanded?'true':'false' ?>" aria-controls="admin-submenu-<?= request_escape($key) ?>"><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span><?= customer_icon('chevron','admin-sidebar-group-chevron') ?></button>
<div class="admin-sidebar-submenu" id="admin-submenu-<?= request_escape($key) ?>" <?= !$expanded?'hidden':'' ?>>
<?php foreach($allowedChildren as $destination):
    $childLabel=match($destination){
        'orders'=>'All orders',
        'products','inventory'=>'Ready-to-wear',
        'template_inventory'=>'3D Templates',
        'settings'=>'General',
        default=>$sections[$destination][0],
    };
?>
<a href="<?= request_escape(admin_request_url(['view'=>$destination])) ?>" <?= $activeDestination===$destination?'aria-current="page"':'' ?>><span><?= request_escape($childLabel) ?></span></a>
<?php endforeach; ?></div></div>
<?php else: $target=$allowedChildren[0]??$key; ?>
<a href="<?= request_escape(admin_request_url(['view'=>$target])) ?>" <?= $activeDestination===$target?'aria-current="page"':'' ?>><?= customer_icon($icon) ?><span><?= request_escape($label) ?></span></a>
<?php endif; endforeach; ?></div>
<?php endforeach; ?>
<noscript><style>.admin-sidebar-submenu[hidden]{display:block!important}.admin-sidebar-group-toggle{pointer-events:none}</style></noscript>
