<?php
require __DIR__.'/../../autoload.php';require_once __DIR__.'/../../config/admin_requests.php';
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');auth_session_start();
$pending=$_SESSION['pending_admin_auth']??null;$signed=authenticated_user($conn);$user=null;$error=null;
if($pending&&($pending['expires']??0)>time()){
 $q=$conn->prepare("SELECT * FROM users WHERE user_id=? AND role='admin' AND session_version=?");$q->execute([$pending['user_id'],$pending['version']]);$user=$q->fetch();
}elseif($signed&&$signed['role']==='admin')$user=$signed;
if(!$user||!AdminAccess::allowed($conn,(int)$user['user_id'])){unset($_SESSION['pending_admin_auth']);header('Location: '.app_url('views/auth/login.php'));exit;}
$mfa=new AdminMfa($conn);$enroll=!$mfa->enrolled((int)$user['user_id']);
if(!$pending&&!$enroll){header('Location: '.admin_request_url(['view'=>'security']));exit;}
if($enroll){$setup=$_SESSION['mfa_setup']??null;if(!$setup||$setup['user_id']!==(int)$user['user_id']||$setup['expires']<time())$_SESSION['mfa_setup']=['user_id'=>(int)$user['user_id'],'secret'=>AdminMfa::secret(),'expires'=>time()+600];}
if($_SERVER['REQUEST_METHOD']==='POST')try{
 if(!csrf_is_valid(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null))throw new DomainException('This form expired. Reload and try again.');
 AuthSecurity::rate($conn,'mfa-user',(string)$user['user_id'],5);AuthSecurity::rate($conn,'mfa-ip',(string)($_SERVER['REMOTE_ADDR']??''),20);
 $code=is_string($_POST['code']??null)?trim($_POST['code']):'';
 if($enroll){$codes=$mfa->enroll((int)$user['user_id'],$_SESSION['mfa_setup']['secret'],$code);unset($_SESSION['mfa_setup']);$_SESSION['mfa_recovery_display']=$codes;}
 elseif(!$mfa->verify((int)$user['user_id'],$code))throw new DomainException('This code is invalid or was already used. Try the next authenticator code or a recovery code.');
 $destination=$enroll?admin_request_url(['view'=>'security']):($pending['destination']??admin_request_url(['view'=>'dashboard']));
 AuthSecurity::finish((int)$user['user_id'],$user,true);
 header('Location: '.$destination,true,303);exit;
}catch(DomainException $e){$error=$e->getMessage();if($e->getCode()===429){http_response_code(429);header('Retry-After: 900');}}
catch(Throwable $e){error_log('Admin verification unavailable: '.get_class($e));$error='Account verification is temporarily unavailable. Please try again.';}
$title=$enroll?'Secure your admin account':'Verify your sign-in';ob_start();
?>
<main class="admin-auth-page"><section class="admin-auth-card"><a href="<?= request_escape(app_url('index.php')) ?>"><img src="<?= request_escape(app_url('assets/brand/veltra-logo.png')) ?>" alt="VELTRA" width="160"></a><p class="overline">ADMIN ACCOUNT SECURITY</p><h1><?= request_escape($title) ?></h1>
<?php if($enroll): ?><p>Add this setup key to your authenticator app, then enter its six-digit code below. Keep the key private.</p><label for="mfa-key">Authenticator setup key</label><input id="mfa-key" readonly value="<?= request_escape($_SESSION['mfa_setup']['secret']) ?>" spellcheck="false"><p class="admin-auth-note">Choose a time-based account with six digits and a 30-second interval.</p><?php else: ?><p>Enter the code from your authenticator app or one of your unused recovery codes.</p><?php endif; ?>
<?php if($error): ?><p class="request-notice" role="alert"><?= request_escape($error) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><label for="mfa-code"><?= $enroll?'Authenticator code':'Authenticator or recovery code' ?></label><input id="mfa-code" name="code" autocomplete="one-time-code" maxlength="12" required autofocus spellcheck="false"><button type="submit" class="request-primary"><?= $enroll?'Enable account protection':'Verify and continue' ?></button></form><a class="request-link" href="<?= request_escape(app_url('views/auth/login.php')) ?>">Back to sign in</a></section></main>
<?php $content=ob_get_clean(); ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= request_escape($title) ?> | VELTRA</title><link rel="stylesheet" href="<?= request_escape(app_url('src/css/customer.css')) ?>"><link rel="stylesheet" href="<?= request_escape(app_url('src/css/custom-request.css')) ?>"><link rel="stylesheet" href="<?= request_escape(app_url('src/css/admin-security.css')) ?>"></head><body><?= $content ?></body></html>
