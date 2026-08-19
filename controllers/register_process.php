<?php
    require_once __DIR__ . "/../autoload.php";

    header("Content-Type: application/json");

    $username = trim($_POST['username']);
    $firstname = trim($_POST['firstname']);
    $middlename = trim($_POST['middlename']);
    $lastname = trim($_POST['lastname']);
    $birthdate = trim($_POST['birthdate']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($firstname) || empty($lastname) || empty($birthdate) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    $users = new User($conn);
    $users->username = $username;
    $users->firstname = $firstname;
    $users->middlename = $middlename;
    $users->lastname = $lastname;
    $users->birthdate = $birthdate;
    $users->email = $email;
    $users->password = $password;

    if($users->getUserByEmail($email)) {
        echo json_encode(['success' => false, 'message' => 'Email already exists. Please use a different email.']);
        exit;
    }
    if ($users->Register()) {
        echo json_encode(['success' => true, 'message' => 'Registration successful.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    }
?>