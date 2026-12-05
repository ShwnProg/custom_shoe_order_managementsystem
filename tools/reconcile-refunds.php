<?php
// Optional scheduled fallback for missed webhooks. Never starts a new approved payout.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
if(!RefundRequests::installed($conn))exit("Refund requests are not installed.\n");
$ops=new AdminOperations($conn);$rows=$ops->query("SELECT r.id,p.submitted_by FROM refund_requests r JOIN admin_payments p ON p.id=r.payment_id WHERE r.status='processing' ORDER BY r.id LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$checked=0;$attention=0;
foreach($rows as $row){try{(new RefundRequests($conn))->process((int)$row['id'],(int)$row['submitted_by']);$checked++;}catch(Throwable){$attention++;}}
echo json_encode(['checked'=>$checked,'needs_attention'=>$attention])."\n";
