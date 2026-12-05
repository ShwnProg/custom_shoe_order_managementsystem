<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 * @var string $section
 */
if(!AdminOperations::enabled($conn)){ ?><section class="admin-empty"><h2>Operations setup required</h2><p>Apply migration 020 after backing up the database. Existing orders remain unchanged.</p></section><?php return; }
$ops=new AdminOperations($conn);$settings=new AdminSettings($ops);$actor=(int)$currentUser['user_id'];$actionUrl=app_url('controllers/admin_operations.php');

$reportColumnLabel=static function(string $key):string{
    $labels=['id'=>'ID','created_at'=>'Submitted on','verified_at'=>'Reviewed on','payment_date'=>'Transaction date','source'=>'Order type','order_kind'=>'Order type','order_id'=>'Order ID','entry_kind'=>'Entry type','quoted_or_order_centavos'=>'Quote / order total (PHP)','amount_centavos'=>'Amount (PHP)','recorded_collections_centavos'=>'Recorded collections (PHP)','outstanding_centavos'=>'Outstanding (PHP)','due_centavos'=>'Order total (PHP)'];
    return $labels[$key]??ucfirst(str_replace('_',' ',$key));
};
$reportCell=static function(string $key,mixed $value):string{
    if($value===null)return 'Not recorded';
    if(str_ends_with($key,'_centavos'))return request_money((int)$value);
    if(in_array($key,['created_at','verified_at','payment_date'],true))return date($key==='payment_date'?'M j, Y':'M j, Y, g:i a',strtotime($value));
    if($key==='status')return (CustomDesignRequests::STATUSES+ReadyPairOrders::STATUSES+['pending'=>'Pending','verified'=>'Verified'])[$value]??ucfirst(str_replace('_',' ',$value));
    if($key==='entry_kind')return ucfirst($value);
    if($key==='order_kind')return ['request'=>'Customization','ready'=>'Ready-to-wear'][$value]??$value;
    if($key==='method')return ['gcash'=>'GCash','bank'=>'Bank transfer','card'=>'Card','cash'=>'Cash','cod'=>'Cash on delivery'][$value]??$value;
    return (string)$value;
};
$settingsFields=static function(string $view)use($settings):void{ ?><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="view" value="<?= $view ?>"><input type="hidden" name="settings_version" value="<?= $settings->version($view==='templates'?'catalog':'shop') ?>"><?php };
?>
<?php if($section==='accounts'): require __DIR__.'/staff-accounts.php'; ?>
<?php elseif($section==='settings'): require __DIR__ . '/settings-page.php'; ?>
<?php elseif($section==='templates'): require __DIR__ . '/templates-page.php'; ?>
<?php elseif($section==='notifications'): require __DIR__ . '/notifications-page.php'; ?>
<?php elseif($section==='audit'): require __DIR__ . '/audit-page.php'; ?>
<?php elseif($section==='reports'): ?>
<section class="request-panel" aria-label="Report filters and results"><?php try{[$from,$to]=AdminReports::dates($_GET);$type=is_string($_GET['type']??null)?$_GET['type']:'orders';$reports=new AdminReports($ops);$reportRows=$reports->rows($type,$from,$to);$financial=$reports->financial($from,$to); ?>
<form method="get" class="admin-filters"><input type="hidden" name="view" value="reports"><div class="admin-field"><label for="report-type">Report</label><select name="type" id="report-type"><?php foreach(['orders'=>'Submitted orders','payments'=>'Payment and refund entries','balances'=>'Order balances and reconciliation','inventory'=>'Inventory adjustments'] as $key=>$label): ?><option value="<?= $key ?>" <?= $type===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div><div class="admin-field"><label for="report-from">From</label><input id="report-from" type="date" name="from" value="<?= $from ?>" required></div><div class="admin-field"><label for="report-to">To</label><input id="report-to" type="date" name="to" value="<?= $to ?>" required></div><div class="admin-filter-actions"><button class="request-primary">Apply</button><a class="admin-text-link" href="<?= request_escape(admin_request_url(['view'=>'reports'])) ?>">Reset filters</a></div></form>
<div class="admin-report-totals"><p>Verified collections<strong><?= request_money((int)$financial['collected']) ?></strong></p><p>Completed refunds<strong><?= request_money((int)$financial['refunded']) ?></strong></p><p>Net collections<strong><?= request_money((int)$financial['collected']-(int)$financial['refunded']) ?></strong></p></div><details class="admin-help"><summary>How totals work</summary><p>Collections and refunds use verification dates. Net collections means verified collections minus completed refunds; it is not profit. Quotes and historical flags without recorded amounts are excluded.</p></details>
<p class="admin-toolbar"><a class="request-link" aria-label="Export CSV (amounts in centavos)" href="<?= request_escape(app_url('controllers/admin_export.php?'.http_build_query(['type'=>$type,'from'=>$from,'to'=>$to]))) ?>"><?= customer_icon('download') ?>Export CSV</a><small>Amounts on screen are in PHP. CSV amounts are in centavos (100 centavos = PHP 1).</small></p>
<div class="ops-table-wrap"><table class="ops-table"><?php if($reportRows): ?><thead><tr><?php foreach(array_keys($reportRows[0]) as $key): ?><th scope="col" class="<?= str_ends_with($key,'_centavos')?'admin-number':'' ?>"><?= request_escape($reportColumnLabel($key)) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach(array_slice($reportRows,0,200) as $row): ?><tr><?php foreach($row as $key=>$value): ?><td class="<?= str_ends_with($key,'_centavos')?'admin-number':'' ?>"><?= request_escape($reportCell($key,$value)) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody><?php else: ?><caption>No matching records.</caption><?php endif; ?></table></div><?php if(count($reportRows)>200): ?><p>Showing the first 200 records. Narrow the dates or export the full matching range.</p><?php endif; ?>
<?php }catch(DomainException $e){ ?><p role="alert"><?= request_escape($e->getMessage()) ?></p><?php } ?></section>
<?php endif; ?>
