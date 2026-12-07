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
        $shop = $this->get('shop', []);
        $shop['delivery_centavos'] = $fee;
        $shop['contact'] = AdminOperations::text($in, 'contact', 500);
        if (array_key_exists('shipping_address', $in)) $shop['shipping_address'] = AdminOperations::text($in, 'shipping_address', 400);
        $this->save($actor, 'shop', $shop, (int)($in['settings_version']??0));
    }

    public static function shippingAddress(PDO $db): string
    {
        if (!AdminOperations::enabled($db)) return '';
        $shop = (new self(new AdminOperations($db)))->get('shop', []);
        return trim((string)($shop['shipping_address'] ?? ''));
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
        if(!$db)return $catalog;
        $hasOps=AdminOperations::enabled($db);
        $patch=[];$version=0;
        if($hasOps){$s=new self(new AdminOperations($db));$patch=$s->get('catalog',[]);$version=$s->version('catalog');}
        $stockTracked=class_exists('TemplateInventory')&&TemplateInventory::installed($db);
        $stockMap=$stockTracked?TemplateInventory::stockMap($db):[];
        foreach($catalog['templates'] as &$t){
            $t=array_replace($t,$patch['templates'][(string)$t['id']]??[]);
            foreach($t['components'] as &$part)if(isset($t['componentDefaults'][(string)$part['id']]))$part['defaultColorOffset']=$t['componentDefaults'][(string)$part['id']];unset($part);
            if($version)$t['presentationVersion']=($t['presentationVersion']??'pair-v2').'-settings-'.$version;
            if($stockTracked||!empty($t['requiresStock'])){
                $tplStock=$stockMap[(int)$t['id']]??[];
                $total=0;$availSizes=0;$lowSizes=0;$outSizes=0;
                foreach($t['sizes'] as &$sizeRow){
                    $eu=(int)$sizeRow['value'];
                    $qty=isset($tplStock[$eu])?(int)$tplStock[$eu]['stock_quantity']:0;
                    $sizeRow['stock']=$qty;
                    $sizeRow['enabled']=$qty>0;
                    $total+=$qty;
                    if($qty>0){$availSizes++;if($qty<=5)$lowSizes++;}else{$outSizes++;}
                }unset($sizeRow);
                $t['stockTracked']=true;
                $t['totalStock']=$total;
                $t['availableSizesCount']=$availSizes;
                $t['lowStockSizesCount']=$lowSizes;
                $t['outOfStockSizesCount']=$outSizes;
                $t['inStock']=$total>0;
            }
        }unset($t);
        if($hasOps){foreach(['colors','finishes','patterns'] as $g)foreach($catalog[$g] as &$option)$option=array_replace($option,$patch[$g][(string)$option['id']]??[]);unset($option);}
        return $catalog;
    }
    /** Retired endpoint retained only to reject legacy callers. */
    public function staff(int $actor,array $in): void
    {
        throw new DomainException('Legacy permission groups have been retired. Use dedicated Staff accounts and the shared three-role permissions.');
    }
}
