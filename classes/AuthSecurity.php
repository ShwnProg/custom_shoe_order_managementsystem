<?php
final class AuthSecurity
{
 public static function key(): string {
  $key=base64_decode((string)getenv('APP_KEY'),true);
  if($key===false||strlen($key)!==32)throw new RuntimeException('Configure a 32-byte base64 APP_KEY.');return $key;
 }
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
 public static function login(PDO $db,array $user,string $destination,string $method='email'): string {
  auth_session_start();$q=$db->prepare('SELECT role,session_version,email,contact FROM users WHERE user_id=?');$q->execute([$user['user_id']]);$fresh=$q->fetch();
  if(DeliveryWorkflow::installed($db)&&!(new AdminOperations($db))->query('SELECT active FROM users WHERE user_id=?',[$user['user_id']])->fetchColumn())throw new DomainException('This account is inactive. Contact VELTRA.');
  if(!$fresh)throw new DomainException('Sign in again.');session_regenerate_id(true);unset($_SESSION['loggedin'],$_SESSION['user_id'],$_SESSION['mfa_verified']);
  if(isset($user['session_version'])&&(int)$user['session_version']!==(int)$fresh['session_version'])throw new DomainException('Account security changed. Please sign in again.');
  if($fresh['role']==='admin'){
   if(!AdminAccess::allowed($db,(int)$user['user_id']))throw new DomainException('This account no longer has administrator access. Contact the system owner.');
  }
  self::finish((int)$user['user_id'],$fresh);
  self::recordSession($db,(int)$user['user_id'],(string)$fresh['role'],'Signed in',['sign_in_method'=>$method]);
  return $fresh['role']==='staff'?app_url('views/staff/workspace.php'):$destination;
 }
 public static function recordLogout(PDO $db,int $userId,string $reason='manual'): void {
  if($userId<1)return;
  try{
   $q=$db->prepare('SELECT role FROM users WHERE user_id=? LIMIT 1');$q->execute([$userId]);
   $role=(string)($q->fetchColumn() ?: '');
   self::recordSession($db,$userId,$role,$reason==='inactivity_timeout'?'Session expired':'Signed out',['sign_out_reason'=>$reason]);
  }catch(Throwable $error){error_log('Session audit unavailable: '.get_class($error));}
 }
 public static function recordSession(PDO $db,int $userId,string $role,string $action,array $meta=[]): void {
  if($userId<1||!in_array($role,['admin','staff'],true))return;
  try{
   if(!AdminOperations::enabled($db))return;
   $details=array_merge(['role'=>$role],$meta);
   $ip=trim((string)($_SERVER['REMOTE_ADDR']??''));
   if($ip!=='')$details['ip_address']=$ip;
   (new AdminOperations($db))->audit($userId,'session',$userId,$action,null,$details);
  }catch(Throwable $error){error_log('Session audit unavailable: '.get_class($error));}
 }
 public static function finish(int $id,array $user): void {
  session_regenerate_id(true);$_SESSION['loggedin']=true;$_SESSION['user_id']=$id;$_SESSION['session_version']=(int)$user['session_version'];
  $_SESSION['email']=$user['email'];$_SESSION['contact']=$user['contact'];$_SESSION['username']=$user['contact'];$_SESSION['auth_started']=time();$_SESSION['auth_last_seen']=time();
  unset($_SESSION['pending_admin_auth'],$_SESSION['mfa_verified'],$_SESSION['mfa_setup'],$_SESSION['mfa_recovery_display']);
 }
}
