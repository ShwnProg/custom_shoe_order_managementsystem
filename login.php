<?php
    session_start();

    header("Content-Type: application/json");

    $email =trim($_POST['email']);
    $password = trim($_POST['password']);

    $userEmail = "galdo@gmail.com";
    $userPassword = "123456";

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
        exit;
    }

    if($email === $userEmail && $password === $userPassword) {
        $_SESSION['loggedin'] = true;
        $_SESSION['email'] = $email;
        echo json_encode(['success' => true, 'message' => 'Login successful.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    }
?>