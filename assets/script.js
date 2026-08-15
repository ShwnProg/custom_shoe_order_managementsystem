const password = document.getElementById("password");
const showPassword = document.getElementById("showpassword");

if (showPassword) {
    showPassword.addEventListener("click", function () {
        if (password.type === "password") {
            password.type = "text";
        } else {
            password.type = "password";
        }
    });
}
const loginForm = document.getElementById("LoginForm");

if (loginForm) {
    loginForm.addEventListener("submit", async function (e) {

        e.preventDefault();
        const formData = new FormData(this);

        try {
            const response = await fetch("/controllers/login_process.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            if (result.success) {

                Swal.fire({
                    icon: "success",
                    title: "Login Successful",
                    text: result.message,
                    showConfirmButton: false,
                    timer: 1500,
                }).then(() => {
                    window.location.href = "/views/dashboard/dashboard.php";
                });
            } else {
                Swal.fire({
                    toast: true,
                    icon: "error",
                    title: "Login Failed",
                    text: result.message,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 2500,
                    timerProgressBar: true
                });
            }
        } catch (error) {
            Swal.fire({
                toast: true,
                icon: "error",
                title: "Login Failed",
                text: "An error occurred while processing your request.",
                position: "top-end",
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
            console.error("Error:", error.message);
        }
    });
}


const registerForm = document.getElementById("RegisterForm");

if (registerForm) {
    registerForm.addEventListener("submit", async function (e) {

        e.preventDefault();
        const formData = new FormData(this);

        try {
            const response = await fetch("/controllers/register_process.php", {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            if (result.success) {

                Swal.fire({
                    icon: "success",
                    title: "Register Successful",
                    text: result.message,
                    showConfirmButton: false,
                    timer: 1500,
                }).then(() => {
                    window.location.href = "/views/auth/login.php";
                });
            } else {
                Swal.fire({
                    toast: true,
                    icon: "error",
                    title: "Register Failed",
                    text: result.message,
                    position: "top-end",
                    showConfirmButton: false,
                    timer: 2500,
                    timerProgressBar: true
                });
            }
        } catch (error) {
            Swal.fire({
                toast: true,
                icon: "error",
                title: "Register Failed",
                text: "An error occurred while processing your request.",
                position: "top-end",
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
            console.error("Error:", error.message);
        }
    });
}
