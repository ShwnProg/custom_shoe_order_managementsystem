<?php
/** @var PDO $conn @var array $currentUser */
require_once __DIR__ . '/../admin/components/order-status-helper.php';
$refundActor=(int)$currentUser['user_id'];$refundAdmin=AdminAccess::allowed($conn,$refundActor);
$refundBase=$refundAdmin?admin_request_url(['view'=>'returns']):app_url('views/staff/workspace.php?view=returns');
if(!RefundRequests::installed($conn)): ?>
<section class="request-panel"><h2>Returns &amp; refunds unavailable</h2><p>Apply database migration 033 to enable requests.</p></section>
<?php return;endif;
$refundService=new RefundRequests($conn);$refundId=max(0,(int)($_GET['refund']??0));
if($refundId){
    try{$refundRecord=$refundService->access($refundId,$refundActor);}catch(DomainException){http_response_code(404);echo '<section class="request-panel"><h2>Request not found</h2><p>This request may not be assigned to you.</p></section>';return;}
    echo '<a class="admin-back" href="'.request_escape($refundBase).'">'.customer_icon('arrow').'Back to returns &amp; refunds</a>';
    require __DIR__.'/refund-detail.php';return;
}
$refundSearch=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
$refundFilter=is_string($_GET['filter']??null)?$_GET['filter']:'all';
if(!in_array($refundFilter,array_merge(['all','open'],array_keys(RefundRequests::STATES)),true))$refundFilter='all';
$refundType=is_string($_GET['type']??null)?$_GET['type']:'all';
$refundTypes=['all'=>'All types','return'=>'Return & refund','cancellation'=>'Cancellation & refund'];
if(!isset($refundTypes[$refundType]))$refundType='all';
$refundPage=$refundService->listing($refundActor,$refundSearch,$refundFilter,max(1,(int)($_GET['p']??1)),$refundType);
$refundCounts=$refundPage['counts']??['all_count'=>0,'open_count'=>0,'refunded_count'=>0,'rejected_count'=>0];
$refundListUrl=static function(array $overrides=[])use($refundBase,$refundSearch,$refundFilter,$refundType):string{
    $params=[];
    $nextFilter=array_key_exists('filter',$overrides)?$overrides['filter']:$refundFilter;
    $nextType=array_key_exists('type',$overrides)?$overrides['type']:$refundType;
    $nextQ=array_key_exists('q',$overrides)?$overrides['q']:$refundSearch;
    $nextP=(int)($overrides['p']??1);
    if($nextFilter!==''&&$nextFilter!=='all')$params['filter']=$nextFilter;
    if($nextType!==''&&$nextType!=='all')$params['type']=$nextType;
    if($nextQ!=='')$params['q']=$nextQ;
    if($nextP>1)$params['p']=$nextP;
    return $refundBase.($params?'&'.http_build_query($params):'');
};
$refundTabs=[
    ['key'=>'all','label'=>'All','count'=>$refundCounts['all_count'],'attention'=>false],
    ['key'=>'open','label'=>'Open','count'=>$refundCounts['open_count'],'attention'=>true],
    ['key'=>'refunded','label'=>'Refunded','count'=>$refundCounts['refunded_count'],'attention'=>false],
    ['key'=>'rejected','label'=>'Rejected','count'=>$refundCounts['rejected_count'],'attention'=>false],
];
$hasRefundFilters=$refundSearch!==''||$refundFilter!=='all'||$refundType!=='all';
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/refunds.css?v=3')) ?>">
<section class="ui-table-card order-directory refund-order-directory" aria-label="Returns and refunds">
    <div class="ui-table-card-head">
        <nav class="ui-stage-tabs" aria-label="Filter return and refund requests by status">
            <?php foreach($refundTabs as $tab): $isCurrent=$refundFilter===$tab['key']; $hasAttention=!empty($tab['attention'])&&$tab['count']>0; ?>
            <a class="ui-stage-tab" href="<?= request_escape($refundListUrl(['filter'=>$tab['key'],'p'=>1])) ?>"<?= $isCurrent?' aria-current="page"':'' ?><?= $hasAttention?' data-attention="true"':'' ?>>
                <span><?= request_escape($tab['label']) ?></span>
                <span class="ui-stage-count"><?= (int)$tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="ui-table-card-tools">
            <form method="get" class="ui-auto-search" data-auto-search role="search" aria-label="Search return and refund requests">
                <input type="hidden" name="view" value="returns">
                <label class="sr-only" for="refund-search">Search return and refund requests</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="refund-search" type="search" name="q" value="<?= request_escape($refundSearch) ?>" placeholder="Search RF #, order #, or customer..." maxlength="100" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $refundSearch===''?'hidden':'' ?>><?= customer_icon('x') ?></button>
                </div>
                <label class="sr-only" for="refund-filter">Status</label>
                <select id="refund-filter" name="filter" class="order-type-select" aria-label="Filter by status" onchange="this.form.submit()">
                    <option value="all" <?= $refundFilter==='all'?'selected':'' ?>>All statuses</option>
                    <option value="open" <?= $refundFilter==='open'?'selected':'' ?>>Open requests</option>
                    <?php foreach(RefundRequests::STATES as $key=>$label): ?>
                        <option value="<?= request_escape($key) ?>" <?= $refundFilter===$key?'selected':'' ?>><?= request_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="sr-only" for="refund-type">Request type</label>
                <select id="refund-type" name="type" class="order-type-select" aria-label="Filter by request type" onchange="this.form.submit()">
                    <?php foreach($refundTypes as $tKey=>$tLabel): ?>
                        <option value="<?= request_escape($tKey) ?>" <?= $refundType===$tKey?'selected':'' ?>><?= request_escape($tLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <div class="order-tools-right">
                <?php if($hasRefundFilters): ?><a class="ui-btn--ghost" href="<?= request_escape($refundBase) ?>">Reset</a><?php endif; ?>
                <span class="order-tools-summary"><?= number_format((int)$refundPage['total']) ?> <?= (int)$refundPage['total']===1?'request':'requests' ?></span>
            </div>
        </div>
    </div>

    <?php if(!$refundPage['rows']): ?>
    <div class="ui-table-card-empty" role="status">
        <h2><?= $hasRefundFilters?'No matching requests':($refundAdmin?'No requests yet':'No assigned requests') ?></h2>
        <p><?= $hasRefundFilters?'Try another search term or clear your active filter.':($refundAdmin?'Customer cancellation and return requests will appear here, newest first.':'Cancellation and return requests for your assigned orders will appear here.') ?></p>
        <?php if($hasRefundFilters): ?><a class="ui-btn--secondary" href="<?= request_escape($refundBase) ?>">Clear filters</a><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="admin-queue">
        <div class="ui-table-wrap ops-table-wrap order-table-wrap">
            <table class="ui-table ops-table order-table refund-order-table" role="table">
                <caption class="sr-only">Returns and refunds</caption>
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Request</th>
                        <th scope="col" role="columnheader">Order &amp; type</th>
                        <th scope="col" role="columnheader">Customer</th>
                        <th scope="col" role="columnheader">Requested</th>
                        <th scope="col" role="columnheader">Status</th>
                        <th scope="col" role="columnheader">Next step</th>
                        <th scope="col" role="columnheader"><span class="sr-only">Details</span></th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach($refundPage['rows'] as $refundRow):
                    $rfNumber='RF-'.str_pad((string)$refundRow['id'],5,'0',STR_PAD_LEFT);
                    $rfOrderNumber=($refundRow['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$refundRow['order_id'],5,'0',STR_PAD_LEFT);
                    $rfTarget=$refundBase.'&refund='.$refundRow['id'];
                    $rfSnapshot=json_decode((string)($refundRow['item_snapshot']??'null'),true) ?: [];
                    $rfItemName=$rfSnapshot['name'] ?? (($refundRow['shoe_source']??'')==='own'?'Customer-owned shoes':'Custom shoe order');
                    $rfTypeLabel=$refundRow['request_type']==='return'?'Return & refund':'Cancellation & refund';
                    $rfCustomer=trim(($refundRow['firstname']??'').' '.($refundRow['lastname']??'')) ?: 'Customer';
                    $rfStep=RefundRequests::step($refundRow);
                    $rfTone=match($rfStep){
                        'under_review','decision','approved'=>'warning',
                        'failed'=>'danger',
                        'refunded'=>'success',
                        'rejected'=>'danger',
                        default=>'info',
                    };
                    $rfNeedsAction=in_array($rfStep,['under_review','inspecting','decision','approved','failed'],true);
                    $rfClosed=in_array($refundRow['status'],['refunded','rejected'],true);
                    $rfRowClass=$rfNeedsAction?'ui-row--attention':($rfClosed?'ui-row--muted':'');
                    $rfNext=match($refundRow['status']){
                        'under_review'=>'Review request',
                        'awaiting_return'=>'Wait for return parcel',
                        'inspecting'=>trim((string)$refundRow['inspection'])===''?'Inspect returned shoes':'Decide refund',
                        'approved'=>'Process refund payout',
                        'processing'=>'Check refund status',
                        'failed'=>'Resolve failed refund',
                        'refunded'=>'Refund completed',
                        'rejected'=>'Request declined',
                        default=>'View request',
                    };
                    $rfMetaParts=[];
                    if(!empty($refundRow['amount_centavos']))$rfMetaParts[]=request_money((int)$refundRow['amount_centavos']);
                    if($refundAdmin)$rfMetaParts[]='Handler: '.(!empty($refundRow['handler_name'])?$refundRow['handler_name']:'Admin');
                    elseif(!empty($refundRow['reason']))$rfMetaParts[]=RefundRequests::REASONS[$refundRow['reason']]??$refundRow['reason'];
                    $rfCreatedTs=strtotime((string)$refundRow['created_at']);
                ?>
                    <tr role="row" class="<?= $rfRowClass ?>" data-refund-number="<?= request_escape($rfNumber) ?>" data-row-href="<?= request_escape($rfTarget) ?>">
                        <th scope="row" role="rowheader" class="order-table-id"><?= request_escape($rfNumber) ?></th>
                        <td role="cell" class="order-table-product"><strong><?= request_escape($rfOrderNumber.' · '.$rfItemName) ?></strong><small><?= request_escape($rfTypeLabel) ?></small></td>
                        <td role="cell" class="order-table-customer"><span class="order-table-label" aria-hidden="true">Customer</span><?= request_escape($rfCustomer) ?></td>
                        <td role="cell" class="ui-col-date order-table-date order-table-assigned"><span class="order-table-label" aria-hidden="true">Requested</span><time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$rfCreatedTs)) ?>"><?= request_escape(date('M j, Y',$rfCreatedTs)) ?></time><small><?= request_escape(date('g:i a',$rfCreatedTs)) ?></small></td>
                        <td role="cell" class="order-table-status"><?php admin_render_status_badge(['label'=>RefundRequests::statusLabel($refundRow),'tone'=>$rfTone]); ?></td>
                        <td role="cell" class="order-table-next"><span class="order-table-label" aria-hidden="true">Next step</span><strong><?= request_escape($rfNext) ?></strong><?php if($rfMetaParts): ?><small><?= request_escape(implode(' · ',$rfMetaParts)) ?></small><?php endif; ?></td>
                        <td role="cell" class="ui-num order-table-action"><a class="order-table-open" href="<?= request_escape($rfTarget) ?>" aria-label="View request <?= request_escape($rfNumber) ?>">View request <?= customer_icon('chevron') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if($refundPage['pages']>1): ?>
    <div class="ui-table-card-footer">
        <span>Showing page <?= (int)$refundPage['page'] ?> of <?= (int)$refundPage['pages'] ?> · <?= number_format((int)$refundPage['total']) ?> total</span>
        <nav class="admin-pagination" aria-label="Return request pages">
            <?php if($refundPage['page']>1): ?><a class="ui-btn--secondary" href="<?= request_escape($refundListUrl(['p'=>$refundPage['page']-1])) ?>">Previous</a><?php endif; ?>
            <?php if($refundPage['page']<$refundPage['pages']): ?><a class="ui-btn--secondary" href="<?= request_escape($refundListUrl(['p'=>$refundPage['page']+1])) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
