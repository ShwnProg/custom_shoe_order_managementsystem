const loginForm = document.getElementById("LoginForm");
const googleButton = document.querySelector("[data-google-sign-in]");
let loginBusy = false;
let googleBusy = false;
let googleCodeClient = null;

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        if (loginBusy || googleBusy) {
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
        button.disabled = result.success;
        loginBusy = result.success;
        hideAuthLoading();
        showLoginResult(result);
    });
}

window.initializeGoogleSignIn = function () {
    if (!googleButton || googleCodeClient || !window.google?.accounts?.oauth2) {
        return;
    }

    const clientId = googleButton.dataset.clientId || "";
    if (!clientId) {
        return;
    }

    googleCodeClient = google.accounts.oauth2.initCodeClient({
        client_id: clientId,
        scope: "openid email profile",
        ux_mode: "popup",
        callback: handleGoogleAuthorization,
        error_callback: function (error) {
            resetGoogleButton();
            const cancelled = error?.type === "popup_closed";
            showLoginError(
                cancelled ? "Sign-in Cancelled" : "Google Sign-in Failed",
                cancelled ? "Google sign-in was cancelled." : "Unable to sign in with Google. Please try again."
            );
        }
    });
};

window.initializeGoogleSignIn();

if (googleButton) {
    googleButton.addEventListener("click", function () {
        if (googleBusy || loginBusy) {
            return;
        }

        if (!googleButton.dataset.clientId) {
            showLoginError("Google Sign-in Unavailable", "Google sign-in is not available right now.");
            return;
        }

        window.initializeGoogleSignIn();
        if (!googleCodeClient) {
            showLoginError("Google Sign-in Failed", "Unable to load Google sign-in. Please check your connection and try again.");
            return;
        }

        setGoogleBusy(true);
        try {
            googleCodeClient.requestCode();
        } catch (error) {
            resetGoogleButton();
            showLoginError("Google Sign-in Failed", "Unable to sign in with Google. Please try again.");
        }
    });
}

async function handleGoogleAuthorization(response) {
    if (!response?.code || response.error) {
        resetGoogleButton();
        const cancelled = response?.error === "access_denied";
        showLoginError(
            cancelled ? "Sign-in Cancelled" : "Google Sign-in Failed",
            cancelled ? "Google sign-in was cancelled." : "Unable to sign in with Google. Please try again."
        );
        return;
    }

    showAuthLoading("Signing in...", "Securely verifying your Google account.");
    const formData = new FormData();
    formData.set("code", response.code);
    formData.set("csrf_token", googleButton.dataset.csrfToken);
    // Popup codes are bound to the page's actual origin, including its port.
    formData.set("redirect_uri", window.location.origin);
    const draft = loginForm?.elements.namedItem("request_draft");
    if (draft) formData.set("request_draft", draft.value);

    const result = await sendGoogleLoginRequest(formData);
    if (!result.success) resetGoogleButton();
    hideAuthLoading();
    showLoginResult(result);
}

async function sendGoogleLoginRequest(formData) {
    try {
        const response = await fetch(appUrl("controllers/google_login_process.php"), {
            method: "POST",
            body: formData,
            credentials: "same-origin",
            headers: { "X-Requested-With": "XMLHttpRequest" },
            signal: AbortSignal.timeout(30000)
        });
        const result = await response.json();
        if (!result || typeof result.success !== "boolean" || typeof result.message !== "string") {
            throw new Error("Invalid response");
        }
        return result;
    } catch (error) {
        return { success: false, message: "The sign-in connection was interrupted. Please try again." };
    }
}

function setGoogleBusy(isBusy) {
    googleBusy = isBusy;
    if (!googleButton) {
        return;
    }
    googleButton.disabled = isBusy;
    googleButton.querySelector("[data-google-button-label]").textContent = isBusy ? "Signing in..." : "Continue with Google";
}

function resetGoogleButton() {
    setGoogleBusy(false);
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
        const destination = result.redirect || appUrl("views/customer/collection.php");
        if (!window.Swal) {
            window.location.href = destination;
            return;
        }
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
                window.location.href = destination;
            }
        });
    } else {
        showLoginError("Login Failed", result.message);
    }
}

function showLoginError(title, message) {
    if (!window.Swal) {
        window.alert(`${title}: ${message}`);
        return;
    }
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
