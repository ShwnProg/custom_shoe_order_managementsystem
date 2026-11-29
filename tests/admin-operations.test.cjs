const test=require('node:test'),assert=require('node:assert/strict'),{execFileSync}=require('node:child_process'),{randomBytes}=require('node:crypto'),{pathToFileURL}=require('node:url'),path=require('node:path');
const {phpExecutable}=require('../tools/php-server.cjs');
test('operations transactions: partial payments, rejection, refund, QC/rework, COD, stock, settings and permissions',{timeout:120000},async()=>{
 const database='veltra_ops_test_'+randomBytes(5).toString('hex');const {defaultDesign}=await import(pathToFileURL(path.resolve('src/js/studio/state.js')));const config=defaultDesign(102);config.size=40;
 const output=execFileSync(phpExecutable(),['-r',`
 require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';
 $database=getenv('OPS_TEST_DB');$definition=$conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];
 $conn->exec('CREATE DATABASE '.$database.' CHARACTER SET utf8mb4');$conn->exec('USE '.$database);
 function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
 function denied($callback){try{$callback();}catch(DomainException $e){return;}throw new RuntimeException('Expected a rejected action.');}
 try{
  $conn->exec($definition);if($conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch())$conn->exec('ALTER TABLE users DROP COLUMN role');
  $conn->exec(file_get_contents('database/schema.sql'));
  foreach(['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations','023_product_deletion','024_variant_management'] as $m)$conn->exec(file_get_contents('database/migrations/'.$m.'.sql'));
  $s=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,'unused','09123456789','2000-01-01',?)");foreach(['customer','admin','production'] as $role)$s->execute([$role,$role.'@example.test',$role==='customer'?'customer':'admin']);
  $ids=$conn->query('SELECT user_id FROM users ORDER BY user_id')->fetchAll(PDO::FETCH_COLUMN);[$owner,$admin,$worker]=array_map('intval',$ids);
  $ops=new AdminOperations($conn);$settings=new AdminSettings($ops);$ops->query("INSERT INTO admin_staff_permissions VALUES(?,'production')",[$worker]);
  $requests=new CustomDesignRequests($conn);$ready=new ReadyPairOrders($conn);$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/veltra-street-pair-preview.png')];
  $id=$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>null,'notes'=>'Blue panels','images'=>['reference'=>$image]]);
  $change=function($action,$input=[])use($requests,$id,$admin,$owner){$r=$requests->find($id,null);$requests->change($id,in_array($action,['accept','decline'])?$owner:$admin,!in_array($action,['accept','decline']),$r['version'],$action,$input);};
  $act=function($kind,$id,$action,$in=[],$actor=null)use($ops,$admin){$r=$ops->order($kind,$id);$w=$ops->work($kind,$r);$ops->act($kind,$id,$actor??$admin,true,$action,['work_version'=>(string)$w['version']]+$in);};
  $entry=function($kind,$id,$amount,$type='payment',$ref='')use($act){$act($kind,$id,'payment_entry',['submission_key'=>bin2hex(random_bytes(16)),'amount'=>$amount,'entry_kind'=>$type,'method'=>$ref?'bank':'cash','reference'=>$ref,'payment_date'=>date('Y-m-d'),'reason'=>'Recorded with supporting shop records']);};
  $review=function($kind,$id,$accept=true)use($act,$ops){$pid=$ops->query("SELECT MAX(id) FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'",[$kind,$id])->fetchColumn();$act($kind,$id,$accept?'payment_verify':'payment_reject',['payment_id'=>(string)$pid,'reason'=>$accept?'Matched to the actual collection':'Reference mismatch','refund_date'=>date('Y-m-d'),'refund_method'=>'cash']);};
  $change('quote',['customization_cost'=>'100','delivery_cost'=>'20','payment_instructions'=>'Pay at shop','shoe_instructions'=>'Drop off']);$change('accept');
  denied(fn()=>$change('verify_payment'));
  $stale=$ops->work('request',$ops->order('request',$id))['version'];$key=bin2hex(random_bytes(16));$once=['work_version'=>(string)$stale,'submission_key'=>$key,'amount'=>'1','method'=>'cash','payment_date'=>date('Y-m-d')];$ops->act('request',$id,$admin,true,'payment_entry',$once);$ops->act('request',$id,$admin,true,'payment_entry',$once);check((int)$ops->query('SELECT COUNT(*) FROM admin_payments WHERE submission_key=?',[$key])->fetchColumn()===1,'Duplicate key is idempotent');denied(fn()=>$ops->act('request',$id,$admin,true,'work_save',['work_version'=>(string)$stale]));$review('request',$id,false);
  $entry('request',$id,'50');$review('request',$id);check($ops->totals('request',$id)['received']===5000,'Partial credit');check(!$requests->find($id,null)['payment_verified'],'Partial payment must not unlock production');
  $entry('request',$id,'70','payment','ref-retry');$review('request',$id,false);$entry('request',$id,'70','payment','ref-retry');$review('request',$id);
  check($requests->find($id,null)['payment_verified']==1,'Full balance unlocks payment flag');denied(fn()=>$entry('request',$id,'1'));
  $act('request',$id,'work_save',['receipt_notes'=>'Both shoes received; light wear','internal_notes'=>'Blue panels only','due_date'=>date('Y-m-d')]);
  $change('receive');$change('inspect');$change('produce');$change('quality_check');denied(fn()=>$change('shipped'));
  $act('request',$id,'qc_fail',['checks'=>['size'],'qc_notes'=>'Finish needs correction']);$act('request',$id,'rework',['checks'=>[],'qc_notes'=>'Reapply finish']);$change('quality_check');
  denied(fn()=>$act('request',$id,'qc_pass',['checks'=>['size'],'qc_notes'=>'Incomplete']));
  $act('request',$id,'qc_pass',['checks'=>array_keys(AdminOperations::QC),'qc_notes'=>'All checks passed']);$change('ready_for_pickup',['message'=>'Collect at shop']);$change('complete');
  $entry('request',$id,'20','refund','refund-001');$review('request',$id);check($ops->totals('request',$id)['refunded']===2000,'Refund ledger');denied(fn()=>$entry('request',$id,'101','refund','refund-too-much'));
  $input=['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Customer','contact_phone'=>'09123456789','delivery_address'=>'Shop test address'];
  $stock=(int)$ops->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn();
  $rid=$ready->createLines($owner,[10036=>1],[10036=>'820000'],$input,12500);check((int)$ops->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===$stock-1,'COD reserves once');
  $act('ready',$rid,'ready_stage',['stage'=>'confirmed']);$act('ready',$rid,'ready_stage',['stage'=>'packing']);$act('ready',$rid,'ready_stage',['stage'=>'shipped','courier'=>'Local courier','tracking'=>'SHIP-1']);
  denied(fn()=>$act('ready',$rid,'cancel',['reason'=>'Too late']));denied(fn()=>$ready->cancel($owner,$rid,'Too late'));
  denied(fn()=>$act('ready',$rid,'ready_stage',['stage'=>'completed']));$entry('ready',$rid,'8325');$review('ready',$rid);$act('ready',$rid,'ready_stage',['stage'=>'completed']);
  $input['checkout_key']=bin2hex(random_bytes(16));$rid2=$ready->createLines($owner,[10036=>1],[10036=>'820000'],$input,12500);$act('ready',$rid2,'cancel',['reason'=>'Customer changed their mind']);denied(fn()=>$act('ready',$rid2,'cancel',['reason'=>'Repeated']));check((int)$ops->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===$stock-1,'Cancellation releases exactly once');
  denied(fn()=>$act('ready',$rid2,'work_save',[], $owner));denied(fn()=>$act('ready',$rid,'payment_entry',['amount'=>'1'],$worker));
  $settings->shop($admin,['settings_version'=>'0','delivery_fee'=>'150','payment_instructions'=>'Verified shop transfer instructions','contact'=>'Contact shop','pickup'=>'Shop pickup']);check(ready_delivery_fee()===15000,'Settings fee');
  denied(fn()=>$settings->shop($worker,['settings_version'=>'1','delivery_fee'=>'1']));denied(fn()=>$settings->staff($admin,['staff_id'=>(string)$admin,'staff_role'=>'customer']));
  denied(fn()=>$settings->staff($admin,['staff_id'=>(string)$worker,'staff_role'=>'review']));check(!$ops->can($worker,'payments')&&!$ops->can($worker,'review'),'Legacy staff never gain admin access');
  $base=json_decode(file_get_contents('assets/models/studio-catalog.json'),true);$tpl=$base['templates'][1];$form=['themes'=>array_keys(AdminSettings::THEMES),'template_id'=>'102','template_name'=>$tpl['name'],'available'=>'1','base_price'=>'2500','settings_version'=>'0'];
  foreach(['colors','finishes','patterns'] as $group)foreach($base[$group] as $o){$form[$group.'_'.$o['id']]='1';if($group!=='colors')$form[$group.'_'.$o['id'].'_price']=number_format(($o['surchargeCentavos']??0)/100,2,'.','');}
  foreach($tpl['components'] as $p)if(empty($p['retired']))$form['default_color_'.$p['id']]=(string)(($p['defaultColorOffset']??101)===100?2101:2000+($p['defaultColorOffset']??101));
  $settings->templates($admin,$form);$cfg=json_decode(getenv('OPS_TEST_CONFIG'),true);$snapshot=StudioCatalog::snapshot($cfg,1);check($snapshot['pricing']['baseCentavos']===250000,'Authoritative catalog override');
  $balances=(new AdminReports($ops))->rows('balances',date('Y-m-01'),date('Y-m-d'));check(count($balances)===2,'Balance report excludes cancelled orders');
  $conn->exec(file_get_contents('database/migrations/020_admin_operations.sql'));check($ops->totals('request',$id)['received']===12000,'Additive migration can rerun without rewriting ledger');
  $counts=$ops->query('SELECT COUNT(*) FROM admin_audit')->fetchColumn();check($counts>15,'Audit entries');check($ops->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn()>0,'In-app updates');
  check(request_money(12345)==="\\u{20B1}123.45"||str_contains(request_money(12345),'123.45'),'Currency amount');
  $report=(new AdminReports($ops))->financial(date('Y-m-01'),date('Y-m-d'));check((int)$report['collected']===844500&&(int)$report['refunded']===2000,'Collections independent from quotes and line items');
  echo json_encode(['checks'=>'payments,refunds,QC,rework,COD,stock,permissions,settings,catalog,audit,reports','audit_count'=>(int)$counts]);
 }finally{if($conn->inTransaction())$conn->rollBack();if(!preg_match('/^veltra_ops_test_[a-f0-9]{10}$/D',$database))exit(1);$conn->exec('DROP DATABASE '.$database);}
 `],{env:{...process.env,OPS_TEST_DB:database,OPS_TEST_CONFIG:JSON.stringify(config)},encoding:'utf8',windowsHide:true});
 assert(JSON.parse(output).audit_count>15);
});
