<?php
require_once __DIR__.'/../autoload.php';require_once __DIR__.'/../config/custom_requests.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
function revision_response(int $status,array $data): never {http_response_code($status);echo json_encode($data,JSON_THROW_ON_ERROR);exit;}
$user=authenticated_user($conn);if(!$user)revision_response(401,['error'=>'Sign in to revise your order.']);
enforce_customer_role($user,true);
if(!AdminOperations::enabled($conn))revision_response(503,['error'=>'Design revisions need the admin operations migration.']);
$ops=new AdminOperations($conn);$owner=(int)$user['user_id'];
try{
    if($_SERVER['REQUEST_METHOD']==='GET'){
        $r=$ops->order('request',(int)($_GET['request']??0),$owner);
        if($r['shoe_source']!=='studio'||$r['status']!=='changes_requested')throw new DomainException('This design is not open for revisions.');
        $shoe=json_decode($r['shoe_snapshot'],true);revision_response(200,['config'=>$shoe['configuration'],'version'=>(int)$r['version'],'request'=>(int)$r['id']]);
    }
    if($_SERVER['REQUEST_METHOD']!=='POST')revision_response(405,['error'=>'Use GET or POST.']);
    $in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))throw new DomainException('Invalid revision.');
    if(!csrf_is_valid(is_string($in['csrf_token']??null)?$in['csrf_token']:null))revision_response(403,['error'=>'This form expired. Reload and try again.']);
    $conn->beginTransaction();$r=$ops->order('request',(int)($in['request']??0),$owner,true);$key=$in['submission_key']??'';
    if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Reopen the revision form.');
    if($ops->query('SELECT 1 FROM admin_design_revisions WHERE request_id=? AND submission_key=?',[$r['id'],$key])->fetchColumn()){$conn->commit();revision_response(200,['redirect'=>request_order_url((int)$r['id'])]);}
    if($r['shoe_source']!=='studio'||$r['status']!=='changes_requested'||(int)$r['version']!==($in['version']??null))throw new DomainException('This request changed. Reopen the current revision from My Orders.');
    $old=json_decode($r['shoe_snapshot'],true);$config=$in['config']??[];
    if(($config['templateId']??null)!==$old['configuration']['templateId']||($config['quantity']??null)!==$old['quantity'])throw new DomainException('Keep the submitted template and quantity for this revision.');
    $shoe=StudioCatalog::snapshot($config,(int)$old['quantity']); if(isset($old['request_details']))$shoe['request_details']=$old['request_details'];$preview=$in['preview']??'';
    if(!is_string($preview)||strlen($preview)>1350000||!preg_match('~^data:image/(png|jpeg|webp);base64,(.+)$~sD',$preview,$m))throw new DomainException('A rendered revision preview is required.');
    $bytes=base64_decode($m[2],true);$info=$bytes?@getimagesizefromstring($bytes):false;
    if(!$info||$info['mime']!=='image/'.$m[1]||$info[0]>2000||$info[1]>2000)throw new DomainException('Invalid revision preview.');
    $notes=AdminOperations::text($in,'notes',1500,true);
    $image=$ops->query("SELECT mime,content FROM custom_request_images WHERE request_id=? AND kind='reference'",[$r['id']])->fetch(PDO::FETCH_ASSOC);
    $ops->query('INSERT IGNORE INTO admin_design_revisions(request_id,revision,configuration_snapshot,preview_mime,preview,notes,actor_id,created_at) VALUES(?,0,?,?,?,?,?,?)',[$r['id'],$r['shoe_snapshot'],$image['mime']??null,$image['content']??null,$r['notes'],$owner,$r['created_at']]);
    $next=1+(int)$ops->query('SELECT MAX(revision) FROM admin_design_revisions WHERE request_id=?',[$r['id']])->fetchColumn();
    $ops->query('INSERT INTO admin_design_revisions(request_id,revision,configuration_snapshot,preview_mime,preview,notes,actor_id,submission_key) VALUES(?,?,?,?,?,?,?,?)',[$r['id'],$next,json_encode($shoe),$info['mime'],$bytes,$notes,$owner,$key]);
    $ops->query("UPDATE custom_design_requests SET shoe_snapshot=?,notes=?,status='under_review',version=version+1 WHERE id=?",[json_encode($shoe),$notes,$r['id']]);
    $ops->query("REPLACE INTO custom_request_images(request_id,kind,mime,content) VALUES(?,'reference',?,?)",[$r['id'],$info['mime'],$bytes]);
    $ops->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'3D design revised',?)",[$r['id'],$owner,$notes]);
    $ops->audit($owner,'request',(int)$r['id'],'3D revision submitted',['revision'=>$next-1],['revision'=>$next]);$conn->commit();
    revision_response(200,['redirect'=>request_order_url((int)$r['id'])]);
}catch(DomainException $e){if($conn->inTransaction())$conn->rollBack();revision_response(422,['error'=>$e->getMessage()]);}
catch(Throwable $e){if($conn->inTransaction())$conn->rollBack();error_log($e->getMessage());revision_response(503,['error'=>'The revision could not be saved. Your working draft is kept.']);}
