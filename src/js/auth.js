function appUrl(path) {
    const baseUrl = document.body.dataset.baseUrl || "";
    return `${baseUrl}/${String(path).replace(/^\/+/, "")}`;
}

const authLoader = document.querySelector("[data-auth-loader]");
let authLoaderHideTimer;

function showAuthLoading(title, detail) {
    if (!authLoader) {
        return;
    }

    window.clearTimeout(authLoaderHideTimer);
    authLoader.querySelector("[data-auth-loader-title]").textContent = title || "Working on it...";
    authLoader.querySelector("[data-auth-loader-detail]").textContent = detail || "Please keep this window open.";
    authLoader.hidden = false;
    authLoader.setAttribute("aria-hidden", "false");
    document.body.classList.add("auth-is-loading");
    document.querySelector(".auth-form")?.setAttribute("aria-busy", "true");
    window.requestAnimationFrame(function () {
        authLoader.classList.add("is-visible");
    });
}

function hideAuthLoading() {
    if (!authLoader) {
        return;
    }

    authLoader.classList.remove("is-visible");
    authLoader.setAttribute("aria-hidden", "true");
    document.body.classList.remove("auth-is-loading");
    document.querySelector(".auth-form")?.removeAttribute("aria-busy");
    authLoaderHideTimer = window.setTimeout(function () {
        authLoader.hidden = true;
    }, 180);
}

const passwordFields = document.querySelectorAll("[data-password-field]");
const authForms = document.querySelectorAll(".auth-form");

passwordFields.forEach((passwordField) => {
    passwordField.dataset.defaultPlaceholder = passwordField.getAttribute("placeholder") || "";
});

authForms.forEach((authForm) => {
    // Capture phase the form receives focus/blur on its child password input.
    authForm.addEventListener("focus", function (event) {
        const passwordField = event.target;

        if (!(passwordField instanceof HTMLInputElement) || !passwordField.matches("[data-password-field]")) {
            return;
        }

        // if (!passwordField.value) {
        //     passwordField.placeholder = passwordField.dataset.focusPlaceholder || "Use at least 6 characters";
        // }
    }, true);

    authForm.addEventListener("blur", function (event) {
        const passwordField = event.target;

        if (!(passwordField instanceof HTMLInputElement) || !passwordField.matches("[data-password-field]")) {
            return;
        }

        passwordField.placeholder = passwordField.dataset.defaultPlaceholder || "";
    }, true);

    // Bubble phase a click on the eye icon bubbles up to the form.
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
