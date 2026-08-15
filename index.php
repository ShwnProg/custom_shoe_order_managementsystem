<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <form id="LoginForm">
        <h1>Welcome Back</h1>
        <label for="emailInput">Email :</label>
        <input type="email" id="email" name="email" placeholder="Enter your email">

        <label for="passwordInput">Password :</label>
        <input type="password" id="password" name="password" placeholder="Enter your password">
        <label for="showpassword"><input type="checkbox" id = "showpassword">show password </label>
        <button type="submit">Login</button>
        <label for="register-link">Don't have an account yet? <a href="register.php">Register</a></label>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="script.js"></script>
</body>

</html>