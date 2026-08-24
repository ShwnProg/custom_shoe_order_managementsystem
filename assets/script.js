const passwordFields = document.querySelectorAll("[data-password-field]");
const authForms = document.querySelectorAll("#LoginForm, #RegisterForm");

passwordFields.forEach((passwordField) => {
    passwordField.dataset.defaultPlaceholder = passwordField.getAttribute("placeholder") || "";
});

authForms.forEach((authForm) => {
    // Capture phase: the form receives focus/blur on its child password input.
    authForm.addEventListener("focus", function (event) {
        const passwordField = event.target;

        if (!(passwordField instanceof HTMLInputElement) || !passwordField.matches("[data-password-field]")) {
            return;
        }

        if (!passwordField.value) {
            passwordField.placeholder = passwordField.dataset.focusPlaceholder || "Use at least 6 characters";
        }
    }, true);

    authForm.addEventListener("blur", function (event) {
        const passwordField = event.target;

        if (!(passwordField instanceof HTMLInputElement) || !passwordField.matches("[data-password-field]")) {
            return;
        }

        passwordField.placeholder = passwordField.dataset.defaultPlaceholder || "";
    }, true);

    // Bubble phase: a click on the eye icon bubbles up to the form.
    authForm.addEventListener("click", function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        const passwordToggle = event.target.closest("[data-password-toggle]");
        if (!passwordToggle || !authForm.contains(passwordToggle)) {
            return;
        }

        const passwordField = passwordToggle.closest(".password-field")?.querySelector("[data-password-field]");
        if (!(passwordField instanceof HTMLInputElement)) {
            return;
        }

        const shouldShowPassword = passwordField.type === "password";
        passwordField.type = shouldShowPassword ? "text" : "password";
        passwordToggle.setAttribute("aria-pressed", String(shouldShowPassword));
        passwordToggle.setAttribute("aria-label", shouldShowPassword ? "Hide password" : "Show password");

        const icon = passwordToggle.querySelector("i, svg");
        if (icon) {
            icon.classList.toggle("fa-eye", !shouldShowPassword);
            icon.classList.toggle("fa-eye-slash", shouldShowPassword);
        }

        passwordField.focus();
    });
});

const loginForm = document.getElementById("LoginForm");

if (loginForm) {
    loginForm.addEventListener("submit", async function (e) {

        e.preventDefault();

        const username = this.elements.username.value.trim();
        const password = this.elements.password.value;

        if (!username || !password) {
            Swal.fire({
                toast: true,
                icon: "error",
                title: "Login Failed",
                text: "Please fill in all fields.",
                position: "top-end",
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
            return;
        }

        const formData = new FormData(this);

        Swal.fire({
            title: "Validating credentials...",
            text: "Please wait while we verify your account.",
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const [response] = await Promise.all([
                fetch("/controllers/login_process.php", {
                    method: "POST",
                    body: formData
                }),
                new Promise((resolve) => setTimeout(resolve, 1200))
            ]);

            const result = await response.json();

            if (result.success) {

                Swal.fire({
                    icon: "success",
                    title: "Login Successful",
                    text: result.message,
                    showConfirmButton: false,
                    timer: 1500,
                    timerProgressBar: true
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
