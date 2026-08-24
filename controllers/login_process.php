<?php
require_once __DIR__ . "/../autoload.php";
session_start();

header("Content-Type: application/json");

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';


if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
    exit;
}
$users = new User($conn);
$users->username = $username;
$users->password = $password;

if ($users->login()) {
    $_SESSION['loggedin'] = true;
    $_SESSION['username'] = $username;
    echo json_encode(['success' => true, 'message' => 'Login successful.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
}
?>
