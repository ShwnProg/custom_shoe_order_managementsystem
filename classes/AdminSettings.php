<?php
final class AdminSettings
{
    public const THEMES=['ivory-stone'=>'Ivory & Stone','black-white'=>'Black & White','sand-cream'=>'Sand & Cream','navy-gray'=>'Navy & Light Gray','blush-ivory'=>'Blush & Ivory'];
    public function __construct(private AdminOperations $ops) {}
    public function get(string $key,mixed $fallback=null): mixed
    {
        $v=$this->ops->query('SELECT value_json FROM admin_settings WHERE setting_key=?',[$key])->fetchColumn();return $v===false?$fallback:json_decode($v,true);
    }
    public function version(string $key): int {return (int)($this->ops->query('SELECT version FROM admin_settings WHERE setting_key=?',[$key])->fetchColumn()?:0);}
    public function save(int $actor,string $key,mixed $value,int $version,string $cap='full'): void
    {
        $this->ops->require($actor,$cap);$db=$this->ops->db;$db->beginTransaction();
        try{
            $before=$this->ops->query('SELECT * FROM admin_settings WHERE setting_key=? FOR UPDATE',[$key])->fetch(PDO::FETCH_ASSOC);
            if((int)($before['version']??0)!==$version)throw new DomainException('These settings changed. Reload before saving.');
            if($before)$this->ops->query('UPDATE admin_settings SET value_json=?,version=version+1 WHERE setting_key=?',[json_encode($value),$key]);
            else $this->ops->query('INSERT INTO admin_settings(setting_key,value_json) VALUES(?,?)',[$key,json_encode($value)]);
            $this->ops->audit($actor,'settings',0,$key,$before?json_decode($before['value_json'],true):null,$value);$db->commit();
        }catch(Throwable $e){$db->rollBack();throw $e;}
    }
    public function shop(int $actor,array $in): void
    {
        $fee=AdminOperations::money($in['delivery_fee']??null);
        if($fee>1000000)throw new DomainException('Delivery fee must not exceed PHP 10,000.');
        $this->save($actor,'shop',['delivery_centavos'=>$fee,'payment_instructions'=>AdminOperations::text($in,'payment_instructions',1500),'contact'=>AdminOperations::text($in,'contact',500),'pickup'=>AdminOperations::text($in,'pickup',1500)],(int)($in['settings_version']??0));
    }
    public function templates(int $actor,array $in): void
    {
        $base=json_decode(file_get_contents(__DIR__.'/../assets/models/studio-catalog.json'),true);$patch=$this->get('catalog',[]);
        $id=(int)($in['template_id']??0);$original=array_values(array_filter($base['templates'],fn($t)=>$t['id']===$id))[0]??null;
        if(!$original)throw new DomainException('Choose a supported template.');
        $patch['templates'][(string)$id]=['name'=>AdminOperations::text($in,'template_name',100,true),'availableForNew'=>isset($in['available']),'basePriceCentavos'=>AdminOperations::money($in['base_price']??null)];
        if($id===102){$themes=$in['themes']??[];if(!is_array($themes)||!$themes||array_diff($themes,array_keys(self::THEMES)))throw new DomainException('Keep at least one supported color theme available.');$patch['templates'][(string)$id]['allowedThemes']=array_values(array_unique($themes));}
        $colorIds=array_column($base['colors'],'id');
        foreach($original['components'] as $part){if(!empty($part['retired']))continue;$color=(int)($in['default_color_'.$part['id']]??(2000+($part['defaultColorOffset']??101)));if(!in_array($color,$colorIds,true))throw new DomainException('Choose a supported starting color.');$patch['templates'][(string)$id]['componentDefaults'][(string)$part['id']]=$color-2000;}
        foreach(['colors','finishes','patterns'] as $group){
            foreach($base[$group] as $option){$key=$group.'_'.$option['id'];
                $data=['selectable'=>isset($in[$key])];
                if($group!=='colors')$data['surchargeCentavos']=AdminOperations::money($in[$key.'_price']??null);
                $patch[$group][(string)$option['id']]=$data;
            }
        }
        foreach($base['templates'] as $t)foreach($t['components'] as $part){if(!empty($part['retired']))continue;$offset=$patch['templates'][(string)$t['id']]['componentDefaults'][(string)$part['id']]??($part['defaultColorOffset']??101);if($offset===100)continue;if(empty($patch['colors'][(string)(2000+$offset)]['selectable']))throw new DomainException('Keep starting colors available or choose another starting color for every affected template.');}
        if(empty($patch['finishes']['2201']['selectable'])||empty($patch['patterns']['2401']['selectable']))throw new DomainException('Keep Original material and the plain pattern available.');
        $this->save($actor,'catalog',$patch,(int)($in['settings_version']??0));
    }
    public static function catalog(array $catalog,?PDO $db): array
    {
        if(!$db||!AdminOperations::enabled($db))return $catalog;
        $s=new self(new AdminOperations($db));$patch=$s->get('catalog',[]);$version=$s->version('catalog');
        foreach($catalog['templates'] as &$t){$t=array_replace($t,$patch['templates'][(string)$t['id']]??[]);foreach($t['components'] as &$part)if(isset($t['componentDefaults'][(string)$part['id']]))$part['defaultColorOffset']=$t['componentDefaults'][(string)$part['id']];unset($part);if($version)$t['presentationVersion']=($t['presentationVersion']??'pair-v2').'-settings-'.$version;}unset($t);
        foreach(['colors','finishes','patterns'] as $g)foreach($catalog[$g] as &$option)$option=array_replace($option,$patch[$g][(string)$option['id']]??[]);unset($option);
        return $catalog;
    }
    public function staff(int $actor,array $in): void
    {
        $this->ops->require($actor,'full');$id=(int)($in['staff_id']??0);$role=$in['staff_role']??'';
        if(!$id)$id=(int)$this->ops->query('SELECT user_id FROM users WHERE email=?',[AdminOperations::text($in,'staff_email',254,true)])->fetchColumn();
        if(!isset(AdminOperations::ROLES[$role])&&$role!=='customer')throw new DomainException('Choose a valid staff role.');
        $db=$this->ops->db;$db->beginTransaction();
        try{
            $admins=$this->ops->query("SELECT u.user_id,COALESCE(p.role_key,'full') AS capability FROM users u LEFT JOIN admin_staff_permissions p ON p.user_id=u.user_id WHERE u.role='admin' FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC);
            $user=$this->ops->query('SELECT user_id,role FROM users WHERE user_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);if(!$user)throw new DomainException('Choose an existing account.');
            $full=array_column(array_filter($admins,fn($a)=>$a['capability']==='full'),'user_id');
            if(in_array($id,array_map('intval',$full),true)&&count($full)===1&&$role!=='full')throw new DomainException('Keep at least one full administrator.');
            $this->ops->query('UPDATE users SET role=? WHERE user_id=?',[$role==='customer'?'customer':'admin',$id]);
            if($role==='customer')$this->ops->query('DELETE FROM admin_staff_permissions WHERE user_id=?',[$id]);
            else $this->ops->query('REPLACE INTO admin_staff_permissions(user_id,role_key) VALUES(?,?)',[$id,$role]);
            $this->ops->audit($actor,'staff',$id,'Staff permissions changed',$user,['capability'=>$role]);$db->commit();
        }catch(Throwable $e){$db->rollBack();throw $e;}
    }
}
