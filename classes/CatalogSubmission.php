<?php
/** Product and initial variants commit once, including photos and opening stock. */
final class CatalogSubmission
{
    public function __construct(private PDO $db) {}
    public function save(int $actor,string $kind,int $product,array $input,?array $cover,array $photos=[]): int {
        if(!CatalogAccess::allowed($this->db,$actor))throw new DomainException('Admin or Staff catalog access required.');
        if(!Inventory::installed($this->db))throw new DomainException('Apply the inventory migration before adding products or variant groups.');
        $key=$input['submission_key']??'';
        if(!in_array($kind,['product','variants'],true)||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Reload this form before saving.');
        $groups=$input['groups']??[];
        if(!is_array($groups)||count($groups)>8)throw new DomainException('Add up to eight colors at a time.');
        if($kind==='product'&&empty($input['initial_enabled']))$groups=[];
        if(($kind==='variants'||!empty($input['initial_enabled']))&&!$groups)throw new DomainException('Add at least one color and size.');
        if($kind==='product'&&$groups){
            $baseKey=$input['base_group_key']??array_key_first($groups);
            if(!is_scalar($baseKey)||!preg_match('/^[0-9]{1,6}$/D',(string)$baseKey)||!array_key_exists($baseKey,$groups))throw new DomainException('The original product option is missing. Reload and try again.');
            $groups=[$baseKey=>$groups[$baseKey]]+$groups;
        }
        $hashInput=$input;unset($hashInput['csrf_token'],$hashInput['submission_key']);
        $fileHashes=[];
        if(($cover['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK&&is_uploaded_file($cover['tmp_name']??''))$fileHashes['cover']=hash_file('sha256',$cover['tmp_name']);
        foreach(($photos['error']??[]) as $i=>$error)if($error===UPLOAD_ERR_OK&&is_uploaded_file($photos['tmp_name'][$i]??''))$fileHashes[(string)$i]=hash_file('sha256',$photos['tmp_name'][$i]);
        $hash=hash('sha256',json_encode([$hashInput,$fileHashes],JSON_THROW_ON_ERROR));
        $ops=new AdminOperations($this->db);$this->db->beginTransaction();
        try {
            $ops->query('SELECT user_id FROM users WHERE user_id=? FOR UPDATE',[$actor])->fetchColumn();
            $prior=$ops->query('SELECT * FROM catalog_submissions WHERE submission_key=?',[$key])->fetch(PDO::FETCH_ASSOC);
            if($prior){if((int)$prior['actor_id']!==$actor||$prior['kind']!==$kind||($kind==='variants'&&(int)$prior['product_id']!==$product)||$prior['input_hash']!==$hash)throw new DomainException('This form was already saved. Reload before making another change.');$this->db->commit();return (int)$prior['product_id'];}
            if($kind==='product')$product=(new Catalog($this->db))->save(0,$input,$cover,$actor);
            $service=new ProductVariants($this->db);
            $groupPosition=0;
            foreach($groups as $index=>$group){
                if(!is_array($group))throw new DomainException('Check the color and size entries.');
                $file=isset($photos['error'][$index])?array_map(static fn($values)=>$values[$index]??null,$photos):null;
                $service->saveGroup($product,$actor,$group,$file,$kind==='variants'||$groupPosition>0);
                if($kind==='product'&&$groupPosition===0){
                    // Keep the main color as the cover when no separate cover was uploaded.
                    $ops->query('INSERT INTO product_covers(product_id,mime,content) SELECT ?,cp.mime,cp.content FROM product_color_photos cp JOIN product_colors c ON c.id=cp.color_id WHERE c.product_id=? AND NOT EXISTS(SELECT 1 FROM product_covers pc WHERE pc.product_id=?) ORDER BY c.id LIMIT 1',[$product,$product,$product]);
                }
                $groupPosition++;
            }
            $ops->query('INSERT INTO catalog_submissions(submission_key,actor_id,kind,product_id,input_hash) VALUES(?,?,?,?,?)',[$key,$actor,$kind,$product,$hash]);
            if($kind==='product'&&DeliveryWorkflow::staff($this->db,$actor)){
                foreach($ops->query("SELECT user_id FROM users WHERE role='admin' AND active=1")->fetchAll(PDO::FETCH_COLUMN) as $admin){
                    if(AdminAccess::allowed($this->db,(int)$admin))$ops->query("INSERT IGNORE INTO admin_notifications(user_id,event_key,order_kind,order_id,message) VALUES(?,?,'product',?,?)",[$admin,'catalog-draft:'.$product,$product,'Product draft needs pricing / '.mb_substr($input['name'],0,120)]);
                }
            }
            $this->db->commit();return $product;
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
