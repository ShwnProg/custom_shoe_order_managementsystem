<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
$checks=[];$check=static function(string $name,bool $ok,string $fix)use(&$checks):void{$checks[]=['check'=>$name,'passed'=>$ok,'action'=>$ok?'Complete':$fix];};
$check('Database connection',$conn instanceof PDO,'Configure DB_* environment settings.');
try{AuthSecurity::key();$keyReady=true;}catch(Throwable){$keyReady=false;}$check('Application encryption key',$keyReady,'Generate and securely store APP_KEY (32 random bytes, base64).');
$check('Production environment',getenv('APP_ENV')==='production','Use APP_ENV=production on the production host.');
$check('Restricted database account',getenv('DB_USER')!=='root'&&getenv('DB_PASSWORD')!=='','Use a dedicated, restricted application database account.');
if($conn instanceof PDO){
 $schema=true;foreach(['admin_mfa','auth_attempts','database_migrations','product_color_photos','stripe_card_payments'] as $table){$q=$conn->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');$q->execute([$table]);$schema=$schema&&(bool)$q->fetchColumn();}
 $check('Reservation expiry schema',$schema&&(new OrderReservations($conn))->hasExpiry(),'Apply tracked migration 029.');
 $check('Required schema',$schema,'Apply tracked migrations after backing up.');
 if($schema){$applied=$conn->query('SELECT filename,checksum FROM database_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);$current=true;foreach(glob(__DIR__.'/../database/migrations/*.sql') as $file)$current=$current&&isset($applied[basename($file)])&&hash_equals($applied[basename($file)]??'',hash_file('sha256',$file));$check('Migration integrity',$current,'Apply pending migrations; investigate modified historical migrations.');
 $missing=(int)$conn->query("SELECT COUNT(*) FROM users u LEFT JOIN admin_mfa m ON m.user_id=u.user_id WHERE u.role='admin' AND m.user_id IS NULL")->fetchColumn();$check('Administrator authenticators',$missing===0,'Each administrator must enroll through Account security.');}
 $shop=AdminOperations::enabled($conn)?(new AdminSettings(new AdminOperations($conn)))->get('shop',[]):[];
 $check('Shop fulfillment information',!empty($shop['contact'])&&!empty($shop['pickup']),'Set shop contact and pickup information in Settings.');
}
$check('HTTPS payment return URL',str_starts_with((string)getenv('STRIPE_RETURN_BASE_URL'),'https://'),'Set an HTTPS return URL on the deployed host.');
$check('Payment production authorization',PaymentEnvironment::live()&&PaymentEnvironment::configured()&&PaymentEnvironment::configured(true)&&str_starts_with((string)getenv('STRIPE_WEBHOOK_SECRET'),'whsec_'),'Live payments remain disabled until the owner explicitly authorizes and configures them.');
$evidenceFile=(string)getenv('OPS_ACCEPTANCE_FILE');$evidence=is_file($evidenceFile)?json_decode(file_get_contents($evidenceFile),true):null;
$evidenceOk=is_array($evidence)&&($evidence['host']??'')===parse_url((string)getenv('STRIPE_RETURN_BASE_URL'),PHP_URL_HOST)&&!empty($evidence['reviewer'])&&strtotime($evidence['reviewed_at']??'')>=time()-30*86400&&strtotime($evidence['reviewed_at']??'')<=time();
foreach(['https','private_paths','scheduled_backups','restore_drill','alerts','browser_acceptance','least_privilege'] as $item)$evidenceOk=$evidenceOk&&($evidence[$item]??false)===true;
$check('External operations evidence',$evidenceOk,'Supply recent, independently verified OPS_ACCEPTANCE_FILE evidence. See docs/PRODUCTION_READINESS.md.');
echo json_encode(['production_ready'=>!in_array(false,array_column($checks,'passed'),true),'checks'=>$checks],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n";
exit(in_array(false,array_column($checks,'passed'),true)?1:0);
