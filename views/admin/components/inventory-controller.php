<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 */
$inventoryCanMove=CatalogAccess::allowed($conn,(int)$currentUser['user_id']);
$inventoryBase=($currentUser['role']??'')==='staff'?app_url('views/staff/workspace.php'):app_url('views/admin/customization-requests.php');
$inventoryUrl=$inventoryBase.'?view=inventory';$inventoryError=null;
$stockSearch=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,100)):'';
$stockFilter=in_array($_GET['stock']??'',['low','out'],true)?$_GET['stock']:'all';
$focusProduct=filter_var($_GET['focus_product']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$focusColor=filter_var($_GET['focus_color']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:0;
$inventoryTab=($_GET['tab']??'stock')==='history'?'history':'stock';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$inventoryCanMove){http_response_code(403);exit('Active Admin or Staff access is required to adjust stock.');}
    try{
        if(!csrf_is_valid(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)){http_response_code(403);throw new DomainException('This form expired. Reload before changing stock.');}
        (new Inventory($conn))->move((int)$currentUser['user_id'],$_POST);
        request_flash('Stock movement recorded. Available quantities are up to date.');
        header('Location: '.catalog_workspace_url(['view'=>'inventory','q'=>$stockSearch,'stock'=>$stockFilter,'ip'=>max(1,min(10000,(int)($_GET['ip']??1))),'focus_product'=>$focusProduct,'focus_color'=>$focusColor]),true,303);exit;
    }catch(DomainException $e){$inventoryError=$e->getMessage();}
    catch(Throwable $e){error_log('Inventory adjustment: '.$e->getMessage());$inventoryError='Stock could not be updated. Reload to check its status before retrying.';}
}

$stockPage=max(1,min(10000,(int)($_GET['ip']??1)));$historyPage=max(1,min(10000,(int)($_GET['hp']??1)));
$inventoryOps=new AdminOperations($conn);
$joins=' FROM product_variants v JOIN products p ON p.id=v.product_id JOIN product_colors c ON c.id=v.color_id JOIN sizes s ON s.id=v.size_id';
$where='p.deleted_at IS NULL AND v.deleted_at IS NULL';$args=[];
if($stockSearch!==''){$where.=" AND LOCATE(?,CONCAT_WS(' ',p.name,c.name,s.eu_size,v.sku))>0";$args[]=$stockSearch;}
if($stockFilter==='low')$where.=' AND v.stock_quantity BETWEEN 1 AND 5';
if($stockFilter==='out')$where.=' AND v.stock_quantity=0';
$stockCount=(int)$inventoryOps->query('SELECT COUNT(*)'.$joins.' WHERE '.$where,$args)->fetchColumn();
$stockProductCount=(int)$inventoryOps->query('SELECT COUNT(DISTINCT p.id)'.$joins.' WHERE '.$where,$args)->fetchColumn();
$focusStock=$focusProduct?$inventoryOps->query('SELECT p.id,p.name,c.id AS color_id,c.name AS color'.$joins.' WHERE '.$where.' AND p.id=? AND (?=0 OR c.id=?) ORDER BY c.name LIMIT 1',array_merge($args,[$focusProduct,$focusColor,$focusColor]))->fetch(PDO::FETCH_ASSOC):null;
if($focusStock&&!isset($_GET['ip'])){
    $before=(int)$inventoryOps->query('SELECT COUNT(DISTINCT p.id)'.$joins.' WHERE '.$where.' AND (p.name<? OR (p.name=? AND p.id<?))',array_merge($args,[$focusStock['name'],$focusStock['name'],$focusProduct]))->fetchColumn();
    $stockPage=(int)floor($before/6)+1;
}
$stockPage=min($stockPage,max(1,(int)ceil($stockProductCount/6)));$offset=($stockPage-1)*6;
$stockProductIds=$inventoryOps->query('SELECT p.id'.$joins.' WHERE '.$where.' GROUP BY p.id,p.name ORDER BY p.name,p.id LIMIT 6 OFFSET '.$offset,$args)->fetchAll(PDO::FETCH_COLUMN);
$stockRows=$stockProductIds?$inventoryOps->query('SELECT v.*,p.name,p.is_active,c.name AS color,c.swatch_hex,s.eu_size'.$joins.' WHERE '.$where.' AND p.id IN ('.implode(',',array_fill(0,count($stockProductIds),'?')).') ORDER BY p.name,p.id,c.name,s.eu_size',array_merge($args,$stockProductIds))->fetchAll(PDO::FETCH_ASSOC):[];
$stockProducts=[];
foreach($stockRows as $row){$stockProducts[$row['product_id']]['name']=$row['name'];$stockProducts[$row['product_id']]['colors'][$row['color_id']][]=$row;}
$stockPhotos=[];
foreach($stockProductIds as $productId){foreach((new ProductVariants($conn))->colors((int)$productId) as $color){$stockPhotos[$color['id']]=$color;}}
$stockSummary=$inventoryOps->query('SELECT COUNT(*) AS variants,COALESCE(SUM(v.stock_quantity),0) AS quantity,SUM(v.stock_quantity=0) AS empty_count'.$joins.' WHERE '.$where,$args)->fetch(PDO::FETCH_ASSOC);
$selectedId=$inventoryCanMove?(int)($inventoryError?($_POST['variant_id']??0):($_GET['variant']??0)):0;
$selectedStock=$selectedId?$inventoryOps->query('SELECT v.*,p.name,c.name AS color,s.eu_size'.$joins.' WHERE v.id=? AND p.deleted_at IS NULL AND v.deleted_at IS NULL',[$selectedId])->fetch(PDO::FETCH_ASSOC):null;
$stockDirection=($inventoryError?($_POST['direction']??'in'):($_GET['direction']??'in'))==='out'?'out':'in';
if($selectedStock){
    if((int)$selectedStock['stock_quantity']===0)$stockDirection='in';
    elseif((int)$selectedStock['stock_quantity']>=99999)$stockDirection='out';
}
$historyRows=[];$historyCount=0;
if(Inventory::installed($conn)){
    $historyWhere=$stockSearch!==''?" WHERE LOCATE(?,CONCAT_WS(' ',p.name,c.name,s.eu_size,v.sku,m.reason))>0":'';
    $historyArgs=$stockSearch!==''?[$stockSearch]:[];
    $historyJoin=' FROM inventory_movements m JOIN product_variants v ON v.id=m.variant_id JOIN products p ON p.id=v.product_id JOIN product_colors c ON c.id=v.color_id JOIN sizes s ON s.id=v.size_id LEFT JOIN users u ON u.user_id=m.actor_id';
    $historyCount=(int)$inventoryOps->query('SELECT COUNT(*)'.$historyJoin.$historyWhere,$historyArgs)->fetchColumn();
    $historyPage=min($historyPage,max(1,(int)ceil($historyCount/20)));$historyOffset=($historyPage-1)*20;
    $historyRows=$inventoryOps->query('SELECT m.*,p.name,c.name AS color,s.eu_size,u.firstname,u.lastname'.$historyJoin.$historyWhere.' ORDER BY m.id DESC LIMIT 20 OFFSET '.$historyOffset,$historyArgs)->fetchAll(PDO::FETCH_ASSOC);
}
$stockLink=static fn(array $extra=[])=>$inventoryBase.'?'.http_build_query(['view'=>'inventory']+$extra+['q'=>$stockSearch,'stock'=>$stockFilter,'tab'=>$inventoryTab,'ip'=>$stockPage,'focus_product'=>$focusProduct,'focus_color'=>$focusColor]);
