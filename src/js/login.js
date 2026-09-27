const loginForm = document.getElementById("LoginForm");
let loginBusy = false;

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        if (loginBusy) {
            return;
        }

        const email = loginForm.elements.email;
        const password = loginForm.elements.password;
        email.value = email.value.trim();

        if (!email.value || !password.value) {
            showLoginError("Login Failed", "Please enter your email and password.");
            return;
        }
        if (!email.checkValidity()) {
            showLoginError("Login Failed", "Please enter a valid email address.");
            email.focus();
            return;
        }

        loginBusy = true;
        const button = loginForm.querySelector('button[type="submit"]');
        const formData = new FormData(loginForm);
        button.disabled = true;
        showAuthLoading("Verifying credentials...", "Securely checking the details you entered.");

        const result = await sendLoginRequest(formData);
        password.value = "";
        button.disabled = false;
        loginBusy = false;
        hideAuthLoading();
        showLoginResult(result);
    });
}
async function sendLoginRequest(formData) {
    try {
        const response = await fetch(appUrl("controllers/login_process.php"), {
            method: "POST",
            body: formData,
            credentials: "same-origin",
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        const result = await response.json();
        if (!result || typeof result.success !== "boolean" || typeof result.message !== "string") {
            throw new Error("Invalid response");
        }
        return result;
    } catch (error) {
        return { success: false, message: "A connection error occurred. Please try again." };
    }
}

function showLoginResult(result) {
    if (result.success) {
        Swal.fire({
            toast: true,
            position: "top-end",
            icon: "success",
            iconColor: "#2f7d55",
            width: "min(380px, calc(100vw - 24px))",
            customClass: { popup: "auth-message auth-message--success" },
            title: "Login Successful",
            text: result.message,
            showConfirmButton: false,
            timer: 1500,
            timerProgressBar: true,
            didClose: function () {
                window.location.href = appUrl("views/dashboard/dashboard.php");
            }
        });
    } else {
        showLoginError("Login Failed", result.message);
    }
}

function showLoginError(title, message) {
    Swal.fire({
        toast: true,
        icon: "error",
        iconColor: "#b54747",
        width: "min(380px, calc(100vw - 24px))",
        customClass: { popup: "auth-message auth-message--error" },
        title: title,
        text: message,
        position: "top-end",
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true
    });
}
