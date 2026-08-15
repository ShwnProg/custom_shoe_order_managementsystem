const password = document.getElementById("password");
const showPassword = document.getElementById("showpassword");


showPassword.addEventListener("click", function () {
    if (password.type === "password") {
        password.type = "text";
    } else {
        password.type = "password";
    }
});
const loginForm = document.getElementById("LoginForm");

loginForm.addEventListener("submit", async function (e) {

    e.preventDefault();
    const formData = new FormData(this);

    try {
        const response = await fetch("login.php", {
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
                window.location.href = "dashboard.php";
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
            position: "top-end"
        });
    }
});