<?php
    require_once __DIR__ . "/../autoload.php";

    header("Content-Type: application/json");

    $contact = trim($_POST['contact'] ?? '');
    $firstname = trim($_POST['firstname'] ?? '');
    $middlename = trim($_POST['middlename'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $birthdate = trim($_POST['birthdate'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm-password'] ?? '';

    if (empty($contact) || empty($firstname) || empty($lastname) || empty($birthdate) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    $contactDigits = preg_replace('/\D/', '', $contact);
    if (!preg_match('/^[0-9+() .-]{7,20}$/', $contact) || strlen($contactDigits) < 7) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid contact number.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }

    $hasUppercase = preg_match('/[A-Z]/', $password);
    $hasNumber = preg_match('/\d/', $password);
    $hasSpecialCharacter = preg_match('/[^A-Za-z0-9\s]/', $password);
    if (strlen($password) < 8 || !$hasUppercase || !$hasNumber || !$hasSpecialCharacter) {
        echo json_encode(['success' => false, 'message' => 'Use at least 8 characters, including an uppercase letter, a number, and a special character.']);
        exit;
    }

    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'Your passwords do not match.']);
        exit;
    }

    $users = new User($conn);
    $users->contact = $contact;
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
