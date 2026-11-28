<?php
// Production failures expose a reference, never PHP traces, SQL or credentials.
if(PHP_SAPI!=='cli'){
 $requestId=bin2hex(random_bytes(8));header('X-Request-ID: '.$requestId);header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('X-Frame-Options: SAMEORIGIN');header("Content-Security-Policy: frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
 if(getenv('APP_ENV')==='production'){
  ini_set('display_errors','0');ini_set('log_errors','1');
  if(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){http_response_code(503);exit('This service requires a secure HTTPS connection.');}
  header('Strict-Transport-Security: max-age=31536000');
  set_exception_handler(static function(Throwable $error)use($requestId):void{
   error_log(json_encode(['event'=>'unhandled_error','request_id'=>$requestId,'type'=>get_class($error),'file'=>basename($error->getFile()),'line'=>$error->getLine()]));
   http_response_code(503);$json=str_contains($_SERVER['HTTP_ACCEPT']??'','application/json');foreach(headers_list() as $h)if(stripos($h,'Content-Type: application/json')===0)$json=true;
   if($json){header('Content-Type: application/json');echo json_encode(['success'=>false,'error'=>'The request could not be completed. Please retry.','reference'=>$requestId]);}else echo 'The request could not be completed. Please retry. Reference: '.$requestId;
  });
 }
}
