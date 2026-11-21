<?php
/** Additive setup; run while application writes are paused and after a verified backup. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
if(!$conn instanceof PDO){fwrite(STDERR,"Database connection unavailable.\n");exit(1);}
function operations_fingerprints(PDO $db): array
{
    $result=[];
    foreach($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table){
        if(str_starts_with($table,'admin_'))continue;
        $quoted='`'.str_replace('`','``',$table).'`';
        $keys=$db->query("SHOW KEYS FROM $quoted WHERE Key_name='PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
        $order=$keys?' ORDER BY '.implode(',',array_map(static fn($k)=>'`'.str_replace('`','``',$k['Column_name']).'`',$keys)):'';
        $hash=hash_init('sha256');$count=0;
        $rows=$db->query("SELECT * FROM $quoted$order");
        while($row=$rows->fetch(PDO::FETCH_ASSOC)){hash_update($hash,serialize($row));$count++;}
        $result[$table]=['rows'=>$count,'sha256'=>hash_final($hash)];
    }
    return $result;
}
if(!in_array('--apply',$argv,true)){
    echo AdminOperations::enabled($conn)?"Operations schema is available.\n":"Migration 020 is not installed.\n";
    echo "To install, back up the database, pause writes, then run: php tools/setup-admin-operations.php --apply\n";exit;
}
$before=operations_fingerprints($conn);
$conn->exec(file_get_contents(__DIR__.'/../database/migrations/020_admin_operations.sql'));
$after=operations_fingerprints($conn);
if($before!==$after){fwrite(STDERR,"Existing records changed during setup. Keep writes paused and investigate against the backup.\n");exit(1);}
$expected=['admin_order_work','admin_payments','admin_audit','admin_design_revisions','admin_notifications','admin_settings','admin_staff_permissions'];
foreach($expected as $table)$conn->query('SELECT 1 FROM '.$table.' LIMIT 1');
echo "Migration 020 ready. Existing rows and hashes match across ".count($before)." tables. No historical selections, prices or snapshots were rewritten.\n";
