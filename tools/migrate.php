<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
if(!$conn instanceof PDO){fwrite(STDERR,"Database unavailable.\n");exit(1);}
$apply=in_array('--apply',$argv,true);$baseline=null;
foreach($argv as $arg)if(str_starts_with($arg,'--baseline-through='))$baseline=substr($arg,19);
if($baseline!==null&&(!preg_match('/^\d{3}$/D',$baseline)||!$apply))exit("Use --baseline-through=NNN with --apply after a verified backup.\n");
$files=glob(__DIR__.'/../database/migrations/*.sql');sort($files);
$exists=(bool)$conn->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='database_migrations'")->fetchColumn();
$applied=$exists?$conn->query('SELECT filename,checksum FROM database_migrations')->fetchAll(PDO::FETCH_KEY_PAIR):[];
foreach($files as $file){$name=basename($file);if(isset($applied[$name])&&!hash_equals($applied[$name],hash_file('sha256',$file)))throw new RuntimeException('Applied migration changed: '.$name);}
if(!$apply){foreach($files as $file)echo (isset($applied[basename($file)])?'applied ':'pending ').basename($file)."\n";exit;}
$lock='veltra_migrate_'.substr(hash('sha256',(string)$conn->query('SELECT DATABASE()')->fetchColumn()),0,40);$q=$conn->prepare('SELECT GET_LOCK(?,5)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)throw new RuntimeException('Another migration is running.');
try{
 $conn->exec('CREATE TABLE IF NOT EXISTS database_migrations(filename VARCHAR(160) PRIMARY KEY,checksum CHAR(64) NOT NULL,applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,baseline BOOLEAN NOT NULL DEFAULT FALSE) ENGINE=InnoDB');
 $applied=$conn->query('SELECT filename,checksum FROM database_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
 foreach($files as $file)if(isset($applied[basename($file)])&&!hash_equals($applied[basename($file)],hash_file('sha256',$file)))throw new RuntimeException('Applied migration changed: '.basename($file));
 if($baseline!==null){
  if($applied)throw new RuntimeException('Baseline is only available before migration tracking begins.');
  if((int)$baseline!==24)throw new RuntimeException('This release supports a verified existing-schema baseline through 024 only.');
  foreach(['products'=>['deleted_at'],'product_variants'=>['deleted_at','version'],'studio_saved_designs'=>['configuration'],'admin_order_work'=>['qc_state'],'stripe_card_payments'=>['intent_id'],'product_color_photos'=>['content']] as $table=>$columns)foreach($columns as $column){$q=$conn->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$q->execute([$table,$column]);if(!$q->fetchColumn())throw new RuntimeException('Baseline prerequisite missing: '.$table.'.'.$column);}
 }
 $insert=$conn->prepare('INSERT INTO database_migrations(filename,checksum,baseline) VALUES(?,?,?)');
 // These nine historical migrations only build and seed the retired SQL customizer.
 // Existing installations keep their recorded history and any saved legacy data.
 $retiredCustomizer = [
   '003_customization.sql', '004_detailed_customization.sql', '005_customizer_palette.sql',
   '006_customizer_base_price.sql', '007_surface_layers_and_tones.sql', '008_template_pair_price.sql',
   '009_veltra_template_name.sql', '010_tongue_branding_lace_charms.sql',
   '011_transparent_branding_outer_eyelet_charms.sql',
 ];
 foreach($files as $file){
  $name=basename($file);
  if(isset($applied[$name]))continue;
  $isBaseline=$baseline!==null&&substr($name,0,3)<=$baseline;
  $isRetired=($freshInstallation??false)&&in_array($name,$retiredCustomizer,true);
  if(!$isBaseline&&!$isRetired)MigrationSql::execute($conn,file_get_contents($file));
  $insert->execute([$name,hash_file('sha256',$file),(int)($isBaseline||$isRetired)]);
  echo ($isRetired?'Retired customizer migration recorded: ':($isBaseline?'Baseline recorded: ':'Applied: ')).$name."\n";
 }
}finally{$q=$conn->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
