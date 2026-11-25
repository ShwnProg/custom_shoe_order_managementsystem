<?php
$paymentState=static function(array $row):string {
 if($row['kind']==='ready'&&$row['status']==='cod_pending')return 'cod';
 if($row['kind']==='ready'?$row['status']==='paid':(bool)$row['payment_verified'])return 'verified';
 return 'awaiting';
};
$paymentOrders=array_values(array_filter($orderCards,static fn($row)=>$row['kind']==='ready'||in_array($row['status'],['accepted','in_production','quality_check','shipped','ready_for_pickup','completed'],true)));
$counts=['all'=>count($paymentOrders),'awaiting'=>0,'verified'=>0,'cod'=>0];
foreach($paymentOrders as $row){if(!in_array($row['status'],['cancelled','rejected','declined'],true))$counts[$paymentState($row)]++;}
$search=$context['q']??'';$selected=$context['status']??'';
$matches=array_values(array_filter($paymentOrders,static fn($row)=>($search===''||mb_stripos($row['number'].' '.$row['customer_name'],$search)!==false)&&($selected===''||(!in_array($row['status'],['cancelled','rejected','declined'],true)&&$paymentState($row)===$selected))));
$pages=max(1,(int)ceil(count($matches)/25));$page=min($page,$pages);
$paymentLabels=['awaiting'=>'Awaiting payment','verified'=>'Paid','cod'=>'Cash on delivery'];
?>
<section aria-label="Order payments">
 <div class="admin-section-heading admin-section-heading--split"><div><h2>Order payments</h2><p>Track card payments and cash-on-delivery orders.</p></div><a class="request-secondary" href="<?= request_escape(admin_request_url(['view'=>'payments','status'=>'entries'])) ?>">Review submitted entries <?= customer_icon('chevron') ?></a></div>
 <nav class="admin-filter-tabs" aria-label="Payment categories"><?php foreach([''=>'All payments','awaiting'=>'Awaiting payment','verified'=>'Paid','cod'=>'Cash on delivery'] as $key=>$label): ?><a href="<?= request_escape(admin_request_url(['view'=>'payments','status'=>$key,'q'=>$search])) ?>" <?= $selected===$key?'aria-current="page"':'' ?>><?= $label ?><span><?= $counts[$key===''?'all':$key] ?></span></a><?php endforeach; ?></nav>
 <form class="admin-filters" method="get"><input type="hidden" name="view" value="payments"><input type="hidden" name="status" value="<?= request_escape($selected) ?>"><div class="admin-field"><label for="payment-search">Search payments</label><div class="admin-search"><?= customer_icon('search') ?><input type="search" id="payment-search" name="q" maxlength="100" value="<?= request_escape($search) ?>" placeholder="Order number or customer name"></div></div><div class="admin-filter-actions"><button class="request-primary">Apply</button><?php if($search!==''): ?><a class="admin-text-link" href="<?= request_escape(admin_request_url(['view'=>'payments','status'=>$selected])) ?>">Clear search</a><?php endif; ?></div></form>
 <div class="admin-results-bar"><p><strong><?= count($matches) ?></strong> orders</p><p>Page <?= $page ?> of <?= $pages ?></p></div>
 <?php if(!$matches): ?><div class="admin-empty"><h2>No matching payments</h2><p>Payment orders appear after checkout or quote acceptance. Try another filter to view existing records.</p></div><?php else: ?>
 <div class="ops-table-wrap admin-payment-table" tabindex="0" aria-label="Payment orders"><table class="ops-table"><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Payment status</th><th scope="col" class="admin-number">Order total</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>
 <?php foreach(array_slice($matches,($page-1)*25,25) as $row): $state=$paymentState($row);$closed=in_array($row['status'],['cancelled','rejected','declined'],true);$url=admin_request_url(['view'=>$row['kind']==='ready'?'ready':($row['source']==='studio'?'studio':'requests')],(int)$row['id']); ?>
 <tr data-payment-order="<?= request_escape($row['number']) ?>"><td><a class="admin-order-reference" href="<?= request_escape($url) ?>"><?= request_escape($row['number']) ?></a><small><?= request_escape($row['type']) ?></small></td><td><?= request_escape($row['customer_name']) ?></td><td><span class="request-status" data-status="<?= $closed?'cancelled':($state==='verified'?'completed':'under_review') ?>"><?= $closed?'Cancelled / closed':($row['pending_payments']>0&&$state==='awaiting'?'Payment under review':$paymentLabels[$state]) ?></span></td><td class="admin-number"><?= $row['total_centavos']===null?'Awaiting quote':request_money((int)$row['total_centavos']) ?></td><td><?= date('M j, Y',strtotime($row['updated_at'])) ?></td><td><a class="admin-row-link" href="<?= request_escape($url) ?>" aria-label="View payment for <?= request_escape($row['number']) ?>">View <?= customer_icon('chevron') ?></a></td></tr>
 <?php endforeach; ?></tbody></table></div><?php endif; ?>
 <?php if($pages>1): ?><nav class="admin-pagination" aria-label="Payment pages"><?php if($page>1): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p'=>$page-1]+$context)) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if($page<$pages): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p'=>$page+1]+$context)) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
