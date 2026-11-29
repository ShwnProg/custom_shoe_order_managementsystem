<?php
final class AuthSecurity
{
 public static function key(): string {
  $key=base64_decode((string)getenv('APP_KEY'),true);
  if($key===false||strlen($key)!==32)throw new RuntimeException('Configure a 32-byte base64 APP_KEY.');return $key;
 }
 public static function required(): bool {return getenv('APP_ENV')==='production'||getenv('ADMIN_MFA_REQUIRED')==='true';}
 public static function rate(PDO $db,string $scope,string $identity,int $limit=5,int $window=900,?int $now=null): void {
  $now??=time();$bucket=hash_hmac('sha256',$scope.':'.$identity,self::key());$db->beginTransaction();
  try{
   $q=$db->prepare('INSERT IGNORE INTO auth_attempts(bucket,attempts,window_start) VALUES(?,0,?)');$q->execute([$bucket,$now]);
   $q=$db->prepare('SELECT * FROM auth_attempts WHERE bucket=? FOR UPDATE');$q->execute([$bucket]);$row=$q->fetch();
   $count=(int)$row['window_start']<=$now-$window?0:(int)$row['attempts'];
   if($count>=$limit)throw new DomainException('Too many attempts. Please wait 15 minutes before trying again.',429);
   $q=$db->prepare('UPDATE auth_attempts SET attempts=?,window_start=? WHERE bucket=?');$q->execute([$count+1,$count===0?$now:$row['window_start'],$bucket]);$db->commit();
  }catch(Throwable $error){$db->rollBack();throw $error;}
 }
 public static function login(PDO $db,array $user,string $destination): string {
  auth_session_start();$q=$db->prepare('SELECT role,session_version,email,contact FROM users WHERE user_id=?');$q->execute([$user['user_id']]);$fresh=$q->fetch();
  if(!$fresh)throw new DomainException('Sign in again.');session_regenerate_id(true);unset($_SESSION['loggedin'],$_SESSION['user_id'],$_SESSION['mfa_verified']);
  if(isset($user['session_version'])&&(int)$user['session_version']!==(int)$fresh['session_version'])throw new DomainException('Account security changed. Please sign in again.');
  if($fresh['role']==='admin'){
   if(!AdminAccess::allowed($db,(int)$user['user_id']))throw new DomainException('This account no longer has administrator access. Contact the system owner.');
   $enrolled=(new AdminMfa($db))->enrolled((int)$user['user_id']);
   if($enrolled||self::required()){
    $_SESSION['pending_admin_auth']=['user_id'=>(int)$user['user_id'],'version'=>(int)$fresh['session_version'],'expires'=>time()+600,'destination'=>$destination,'enroll'=>!$enrolled];
    return app_url('views/auth/admin-mfa.php');
   }
  }
  self::finish((int)$user['user_id'],$fresh);return $destination;
 }
 public static function finish(int $id,array $user,bool $mfa=false): void {
  session_regenerate_id(true);$_SESSION['loggedin']=true;$_SESSION['user_id']=$id;$_SESSION['session_version']=(int)$user['session_version'];
  $_SESSION['email']=$user['email'];$_SESSION['contact']=$user['contact'];$_SESSION['username']=$user['contact'];$_SESSION['auth_started']=time();$_SESSION['auth_last_seen']=time();$_SESSION['mfa_verified']=$mfa;unset($_SESSION['pending_admin_auth']);
 }
}
