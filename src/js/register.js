const registerForm = document.getElementById("RegisterForm");
let registerBusy = false;

if (registerForm) {
    registerForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        if (registerBusy) {
            return;
        }

        const contact = registerForm.elements.contact;
        const password = registerForm.elements.password;
        const confirmation = registerForm.elements["confirm-password"];
        contact.value = contact.value.trim();

        if (password.value !== confirmation.value) {
            showRegisterError("Register Failed", "Your passwords do not match.");
            confirmation.focus();
            return;
        }
        if (!registerForm.checkValidity()) {
            registerForm.reportValidity();
            return;
        }

        registerBusy = true;
        const button = registerForm.querySelector('button[type="submit"]');
        button.disabled = true;
        showAuthLoading("Creating your account...", "Preparing your VELTRA workspace.");

        const result = await sendRegisterRequest(new FormData(registerForm));
        button.disabled = false;
        registerBusy = false;
        hideAuthLoading();

        if (result.success) {
            registerForm.reset();
            Swal.fire({
                toast: true,
                position: "top-end",
                icon: "success",
                iconColor: "#2f7d55",
                width: "min(380px, calc(100vw - 24px))",
                customClass: { popup: "auth-message auth-message--success" },
                title: "Register Successful",
                text: result.message,
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true,
                didClose: function () {
                    window.location.href = registerForm.dataset.loginUrl || appUrl("views/auth/login.php");
                }
            });
        } else {
            showRegisterError("Register Failed", result.message);
        }
    });
}

async function sendRegisterRequest(formData) {
    try {
        const response = await fetch(appUrl("controllers/register_process.php"), {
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

function showRegisterError(title, message) {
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
