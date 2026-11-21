<?php
// Run from the project root with PHP CLI, normally once a day.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
if(!$conn instanceof PDO||!AdminOperations::enabled($conn)){fwrite(STDERR,"Apply migration 020 first.\n");exit(1);}
$ops=new AdminOperations($conn);$inserted=0;
$jobs=$ops->query("SELECT w.order_id,w.due_date,w.assignee FROM admin_order_work w JOIN custom_design_requests r ON r.id=w.order_id WHERE w.order_kind='request' AND w.due_date<CURRENT_DATE() AND r.status IN ('accepted','in_production','quality_check')")->fetchAll(PDO::FETCH_ASSOC);
$admins=$ops->query("SELECT user_id FROM users WHERE role='admin'")->fetchAll(PDO::FETCH_COLUMN);
foreach($jobs as $job)foreach($admins as $admin){
    if(!$ops->can((int)$admin,'production'))continue;
    $inserted+=$ops->query("INSERT IGNORE INTO admin_notifications(user_id,event_key,order_kind,order_id,message) VALUES(?,?,'request',?,?)",[$admin,'overdue:'.$job['order_id'].':'.$job['due_date'],$job['order_id'],'Workshop job #'.$job['order_id'].' is overdue (target '.$job['due_date'].').'])->rowCount();
}
echo "$inserted overdue notifications created. Repeating this run will not duplicate the same target-date alert.\n";
