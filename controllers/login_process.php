<?php
require_once __DIR__ . "/../autoload.php";
session_start();

header("Content-Type: application/json");

$email = trim($_POST['email']);
$password = trim($_POST['password']);


if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
    exit;
}
$users = new User($conn);
$users->email = $email;
$users->password = $password;

if ($users->login()) {
    $_SESSION['loggedin'] = true;
    $_SESSION['email'] = $email;
    echo json_encode(['success' => true, 'message' => 'Login successful.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
}
?>