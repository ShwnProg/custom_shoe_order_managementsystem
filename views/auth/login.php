<?php
    ob_start();
    $title = "Login";
?>

<body>
    <form id="LoginForm">
        <h1>Welcome Back <i class="fa-brands fa-shoelace"></i></h1>
        <label for="emailInput"><i class="fa-solid fa-envelope"></i> </i>Email :</label>
        <input type="email" id="email" name="email" placeholder="Enter your email">

        <label for="passwordInput"><i class="fa-solid fa-lock"> </i>Password :</label>
        <input type="password" id="password" name="password" placeholder="Enter your password">
        <label for="showpassword"><input type="checkbox" id = "showpassword">show password </label>
        <button type="submit">Login</button>
        <label for="register-link">Don't have an account yet? <a href="register.php">Register</a></label>
    </form>
</body>

<?php
    $content = ob_get_clean();
require_once __DIR__ . "/../../index.php";
?>