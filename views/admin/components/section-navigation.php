<?php
$sectionFamilies=[
    'Settings'=>['settings'=>'General','templates'=>'Templates & options','security'=>'Account security','audit'=>'Activity log'],
    'Orders'=>['orders'=>'All orders','requests'=>'Reference requests','studio'=>'3D designs','ready'=>'Ready-to-wear','payments'=>'Payments','production'=>'Production','fulfillment'=>'Fulfillment'],
];
foreach($sectionFamilies as $family=>$destinations):
    if(!isset($destinations[$section]))continue;
?>
<nav class="admin-section-navigation" aria-label="<?= request_escape($family.' sections') ?>">
<?php foreach($destinations as $destination=>$label): ?>
<a href="<?= request_escape(admin_request_url(['view'=>$destination])) ?>" <?= $section===$destination?'aria-current="page"':'' ?>><?= request_escape($label) ?></a>
<?php endforeach; ?>
</nav>
<?php endforeach; ?>
