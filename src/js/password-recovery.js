function showRecoveryMessage(icon, title, message) {
    return Swal.fire({
        toast: true,
        position: "top-end",
        icon: icon,
        iconColor: icon === "success" ? "#2f7d55" : "#b54747",
        width: "min(390px, calc(100vw - 24px))",
        customClass: { popup: "auth-message" },
        title: title,
        text: message,
        showConfirmButton: false,
        timer: icon === "success" ? 2200 : 3200,
        timerProgressBar: true
    });
}

async function submitRecoveryForm(form, endpoint, extraData, loadingMessage) {
    const button = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    Object.entries(extraData || {}).forEach(function ([name, value]) {
        formData.set(name, value);
    });
    if (button) {
        button.disabled = true;
    }
    const defaultMessages = {
        ForgotPasswordForm: "Sending your verification code...",
        VerifyOtpForm: "Verifying your code...",
        ResetPasswordForm: "Updating your password..."
    };
    showAuthLoading(
        loadingMessage || defaultMessages[form.id] || "Processing your request...",
        "Securely completing this step."
    );

    try {
        const response = await fetch(appUrl(endpoint), {
            method: "POST",
            body: formData,
            credentials: "same-origin",
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        const result = await response.json();
        if (!result || typeof result.success !== "boolean") {
            throw new Error("Invalid response");
        }
        return result;
    } catch (error) {
        return { success: false, message: "A connection error occurred. Please try again." };
    } finally {
        hideAuthLoading();
        if (button) {
            button.disabled = false;
        }
    }
}

const forgotPasswordForm = document.getElementById("ForgotPasswordForm");
if (forgotPasswordForm) {
    forgotPasswordForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        const email = forgotPasswordForm.elements.email;
        email.value = email.value.trim();
        if (!email.value || !email.checkValidity()) {
            showRecoveryMessage("error", "Check your email", "Enter a valid email address.");
            email.focus();
            return;
        }

        const result = await submitRecoveryForm(forgotPasswordForm, "controllers/request_password_reset.php");
        const errorTitle = result.account_exists === false ? "No account found" : "Request failed";
        await showRecoveryMessage(result.success ? "success" : "error", result.success ? "Check your inbox" : errorTitle, result.message);
        if (result.success && result.redirect) {
            window.location.href = result.redirect;
        }
    });
}

const verifyOtpForm = document.getElementById("VerifyOtpForm");
if (verifyOtpForm) {
    const otpInputs = Array.from(verifyOtpForm.querySelectorAll("[data-otp-inputs] input"));
    const otpValue = document.getElementById("otp-value");
    const countdown = verifyOtpForm.querySelector("[data-countdown]");
    const resendButton = verifyOtpForm.querySelector("[data-resend-code]");
    let expiresAt = Date.parse(verifyOtpForm.dataset.expiresAt || "");

    function syncOtpValue() {
        otpValue.value = otpInputs.map(function (input) { return input.value; }).join("");
    }

    otpInputs.forEach(function (input, index) {
        input.addEventListener("input", function () {
            input.value = input.value.replace(/\D/g, "").slice(-1);
            syncOtpValue();
            if (input.value && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });
        input.addEventListener("keydown", function (event) {
            if (event.key === "Backspace" && !input.value && index > 0) {
                otpInputs[index - 1].focus();
            }
            if (event.key === "ArrowLeft" && index > 0) {
                event.preventDefault();
                otpInputs[index - 1].focus();
            }
            if (event.key === "ArrowRight" && index < otpInputs.length - 1) {
                event.preventDefault();
                otpInputs[index + 1].focus();
            }
        });
        input.addEventListener("paste", function (event) {
            const digits = event.clipboardData.getData("text").replace(/\D/g, "").slice(0, 6);
            if (!digits) {
                return;
            }
            event.preventDefault();
            digits.split("").forEach(function (digit, digitIndex) {
                otpInputs[digitIndex].value = digit;
            });
            syncOtpValue();
            otpInputs[Math.min(digits.length, 6) - 1].focus();
        });
    });

    function renderCountdown() {
        const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        const minutes = Math.floor(seconds / 60);
        countdown.textContent = `${minutes}:${String(seconds % 60).padStart(2, "0")}`;
        if (seconds === 0) {
            countdown.closest(".recovery-status").dataset.state = "error";
        }
    }
    renderCountdown();
    window.setInterval(renderCountdown, 1000);

    verifyOtpForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        syncOtpValue();
        if (!/^\d{6}$/.test(otpValue.value)) {
            showRecoveryMessage("error", "Incomplete code", "Enter the complete 6-digit code.");
            otpInputs.find(function (input) { return !input.value; })?.focus();
            return;
        }

        const result = await submitRecoveryForm(verifyOtpForm, "controllers/verify_password_otp.php");
        if (!result.success) {
            otpInputs.forEach(function (input) { input.value = ""; });
            syncOtpValue();
            otpInputs[0].focus();
            showRecoveryMessage("error", result.reason === "expired" ? "Code expired" : "Verification failed", result.message);
            return;
        }
        window.location.href = result.redirect;
    });

    resendButton.addEventListener("click", async function () {
        resendButton.disabled = true;
        const result = await submitRecoveryForm(
            verifyOtpForm,
            "controllers/request_password_reset.php",
            { resend: "1" },
            "Sending a new code..."
        );
        if (result.success && result.expires_at) {
            expiresAt = Date.parse(result.expires_at);
            verifyOtpForm.dataset.expiresAt = result.expires_at;
            renderCountdown();
        }
        await showRecoveryMessage(result.success ? "success" : "error", result.success ? "New code sent" : "Could not resend", result.message);
        if (result.rate_limited && result.retry_after) {
            window.setTimeout(function () { resendButton.disabled = false; }, result.retry_after * 1000);
        } else {
            resendButton.disabled = false;
        }
    });
}

const resetPasswordForm = document.getElementById("ResetPasswordForm");
if (resetPasswordForm) {
    resetPasswordForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        if (!resetPasswordForm.checkValidity()) {
            resetPasswordForm.reportValidity();
            return;
        }

        const result = await submitRecoveryForm(resetPasswordForm, "controllers/reset_password_process.php");
        await showRecoveryMessage(result.success ? "success" : "error", result.success ? "Password updated" : "Reset failed", result.message);
        if (result.redirect && (result.success || result.redirect)) {
            window.location.href = result.redirect;
        }
    });
}

