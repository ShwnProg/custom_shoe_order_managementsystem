<?php
// Run every five minutes using the same private environment as the application.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
try{echo json_encode((new OrderReservations($conn))->reconcileExpired(),JSON_UNESCAPED_SLASHES)."\n";}
catch(Throwable $e){fwrite(STDERR,'Reservation reconciliation failed; existing holds were retained. '.get_class($e)."\n");exit(1);}
