<?php
final class Db {
 public ?PDO $conn=null;
 public function __construct(){
  try{
   foreach(['DB_HOST','DB_NAME','DB_USER','DB_PASSWORD'] as $name)if(getenv($name)===false)throw new RuntimeException('Missing database environment configuration.');
   $host=(string)getenv('DB_HOST');$database=(string)getenv('DB_NAME');$user=(string)getenv('DB_USER');
   $port=filter_var(getenv('DB_PORT')?:'3306',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
   if(!$port||!preg_match('/^[a-zA-Z0-9_]+$/D',$database)||$host===''||$user==='')throw new RuntimeException('Invalid database configuration.');
   if(getenv('APP_ENV')==='production'&&($user==='root'||getenv('DB_PASSWORD')===''))throw new RuntimeException('Use a restricted production database account.');
   $this->conn=new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",$user,(string)getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  }catch(Throwable $error){error_log('Database unavailable: '.get_class($error));}
 }
}
