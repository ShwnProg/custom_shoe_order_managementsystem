<?php
session_start();

header("Content-Type: application/json");

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';


if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter your email and password.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

require_once __DIR__ . "/../autoload.php";
$users = new User($conn);
$users->email = $email;
$users->password = $password;

if ($users->login()) {
    $_SESSION['loggedin'] = true;
    $_SESSION['username'] = $users->username;
    $_SESSION['email'] = $users->email;
    echo json_encode(['success' => true, 'message' => 'Login successful.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
}
?>
