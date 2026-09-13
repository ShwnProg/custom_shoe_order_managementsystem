// Event source: Login form. One submit event runs three handlers in order.
const loginForm = document.getElementById("LoginForm");
let loginBusy = false;

if (loginForm) {
    // Handler 1: Validate the fields and prepare the event data.
    loginForm.addEventListener("submit", function validateLogin(event) {
        event.preventDefault();
        if (loginBusy) {
            event.stopImmediatePropagation();
            return;
        }

        console.log("[Login] Submit event started");
        const email = loginForm.elements.email.value.trim();
        loginForm.elements.email.value = email;
        const password = loginForm.elements.password.value;
        let message = "";

        if (!email || !password) {
            message = "Please enter your email and password.";
        } else if (!loginForm.elements.email.checkValidity()) {
            message = "Please enter a valid email address.";
        }

        event.authData = {
            email: email,
            valid: message === "",
            message: message
        };
        // Keep the submitted fields before Handler 2 clears the password.
        // Never include this FormData in console logs.
        if (event.authData.valid) {
            event.formData = new FormData(loginForm);
        }
        console.log("[Login] Handler 1: Validate fields", event.authData);
    });

    // Handler 2: Clear the password from the form.
    loginForm.addEventListener("submit", function clearLoginPassword() {
        loginForm.elements.password.value = "";
        console.log("[Login] Handler 2: Clear password");
    });

    // Handler 3: Anonymous function shows validation errors or the loading alert.
    loginForm.addEventListener("submit", function (event) {
        console.log("[Login] Handler 3: Show SweetAlert");
        if (!event.authData.valid) {
            showLoginError("Login Failed", event.authData.message);
        } else {
            loginBusy = true;
            const button = loginForm.querySelector('button[type="submit"]');
            button.disabled = true;

            Swal.fire({
                position: "center",
                backdrop: "rgba(0, 0, 0, 0.15)",
                allowOutsideClick: false,
                title: "Validating credentials...",
                width: "min(380px, calc(100vw - 24px))",
                customClass: {
                    popup: "auth-loading"
                },
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: function () {
                    Swal.showLoading();
                    console.log("[Login] Loading shown");

                    // Show the loading alert for 5 seconds before checking credentials.
                    setTimeout(function () {
                        const result = sendLoginRequest(event.formData);
                        Swal.hideLoading();
                        loginForm.elements.password.value = "";
                        button.disabled = false;
                        loginBusy = false;
                        console.log("[Login] Request completed", result.success);
                        showLoginResult(result);
                    }, 2500);
                }
            });
        }
        console.log("[Login] All 3 handlers completed");
    });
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
                window.location.href = "/views/dashboard/dashboard.php";
            }
        });
    } else {
        showLoginError("Login Failed", result.message);
    }
}

// Send the form and wait for the server response.
function sendLoginRequest(formData) {
    try {
        const request = new XMLHttpRequest();
        request.open("POST", "/controllers/login_process.php", false); // false = synchronous
        request.send(formData);
        if (request.status < 200 || request.status >= 300) {
            throw new Error("Request failed.");
        }
        const result = JSON.parse(request.responseText);
        if (!result || typeof result.success !== "boolean" || typeof result.message !== "string") {
            throw new Error("Invalid response.");
        }
        return result;
    } catch (error) {
        return { success: false, message: "An error occurred while processing your request." };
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
