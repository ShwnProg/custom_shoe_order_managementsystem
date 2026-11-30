<?php
// Development and isolated HTTP tests. Production uses the web-server rules.
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');
if(preg_match('~(^|/)\.(?!well-known(?:/|$))|^/(?:config|classes|database|tests|tools|docs|vendor|node_modules|artifacts|storage)(?:/|$)|\.(?:sql|log|ini|bak)$|^/(?:autoload\.php|composer\.(?:json|lock)|package(?:-lock)?\.json)$~i',$path)){
 http_response_code(404);exit('Not found.');
}
return false;
