<?php
ob_start();
$title = "Register";
?>

<body>
    <form id="RegisterForm">

        <h1>Create Account <i class="fa-brands fa-shoelace"></i></h1>

        <label for="username">Username </label>
        <input type="text" id="username" name="username" placeholder="Enter your username" required>

        <label for="firstname">First Name</label>
        <input type="text" id="firstname" name="firstname" placeholder="Enter your first name" required>

        <label for="middlename">Middle Name</label>
        <input type="text" id="middlename" name="middlename" placeholder="Enter your middle name">

        <label for="lastname">Last Name</label>
        <input type="text" id="lastname" name="lastname" placeholder="Enter your last name" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required>

        <label for="birthdate">Birthdate</label>
        <input type="date" id="birthdate" name="birthdate" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>

        <button type="submit">Register</button>

        <label for="login-link">
            Already have an account?
            <a href="login.php">Login</a>
        </label>

    </form>
</body>
<?php
$content = ob_get_clean();
require_once __DIR__ . "/../../index.php";
?>