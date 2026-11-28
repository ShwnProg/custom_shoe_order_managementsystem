<?php
require_once __DIR__ . '/../config/security.php';
auth_session_start();

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !csrf_is_valid(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    json_response(false, 'This sign-in form expired. Refresh the page and try again.', [], 403);
}

$email = is_string($_POST['email']??null)?trim($_POST['email']):'';
$password = is_string($_POST['password']??null)&&strlen($_POST['password'])<=4096?$_POST['password']:'';


if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter your email and password.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

require_once __DIR__ . "/../autoload.php";
require_once __DIR__ . '/../config/admin_requests.php';
try {
    if(!$conn instanceof PDO)throw new RuntimeException('Database unavailable.');
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    AuthSecurity::rate($conn,'login-ip',$ip,30);
    AuthSecurity::rate($conn,'login-account',mb_strtolower($email).':'.$ip,5);
}catch(DomainException $error){header('Retry-After: 900');json_response(false,$error->getMessage(),[],429);}
catch(Throwable $error){error_log('Sign-in security unavailable: '.get_class($error));json_response(false,'Sign-in is temporarily unavailable. Please try again shortly.',[],503);}
$users = new User($conn);
$users->email = $email;
$users->password = $password;

if ($users->login()) {
    try {
    $destination=request_login_destination($conn,(int)$users->id,$_POST['request_draft']??null);
    json_response(true, 'Login successful.', [
        'redirect' => AuthSecurity::login($conn,['user_id'=>(int)$users->id,'session_version'=>$users->sessionVersion],$destination),
    ]);
    }catch(DomainException $error){json_response(false,$error->getMessage(),[],401);}
    catch(Throwable $error){error_log('Account security unavailable: '.get_class($error));json_response(false,'Sign-in is temporarily unavailable. Please try again shortly.',[],503);}
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
}
?>
