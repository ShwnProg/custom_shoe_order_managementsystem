// Event source: Register form. One submit event runs three handlers in order.
const registerForm = document.getElementById("RegisterForm");

if (registerForm) {
    // Handler 1: Read the form and send the synchronous request.
    registerForm.addEventListener("submit", function processRegister(event) {
        event.preventDefault();
        console.log("[Register] Submit event started");
        const contact = registerForm.elements.contact.value.trim();
        registerForm.elements.contact.value = contact;
        const passwordsMatch = registerForm.elements.password.value === registerForm.elements["confirm-password"].value;
        const result = passwordsMatch
            ? sendRegisterRequest()
            : { success: false, message: "Your passwords do not match." };

        // These three pieces of event data are available to the next handlers.
        event.authData = {
            contact: contact,
            success: result.success,
            message: result.message
        };
        console.log("[Register] Handler 1: Process register", event.authData);
    });

    // Handler 2: Reset the form after successful registration.
    registerForm.addEventListener("submit", function resetRegistration(event) {
        if (event.authData.success) {
            registerForm.reset();
            console.log("[Register] Handler 2: Reset form");
        } else {
            console.log("[Register] Handler 2: Keep fields for retry");
        }
    });

    // Handler 3: Anonymous function 
    registerForm.addEventListener("submit", function (event) {
        const success = event.authData.success;
        const message = event.authData.message;
        console.log("[Register] Handler 3: Show SweetAlert");
        if (success) {
            Swal.fire({
                toast: true,
                position: "top-end",
                icon: "success",
                iconColor: "#2f7d55",
                width: "min(380px, calc(100vw - 24px))",
                customClass: { popup: "auth-message auth-message--success" },
                title: "Register Successful",
                text: message,
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true,
                didClose: function () {
                    window.location.href = appUrl("views/auth/login.php");
                }
            });
        } else {
            showRegisterError("Register Failed", message);
        }
        console.log("[Register] All 3 handlers completed");
    });
}

// Send the form and wait for the server response.
function sendRegisterRequest() {
    try {
        const request = new XMLHttpRequest();
        request.open("POST", appUrl("controllers/register_process.php"), false); // false = synchronous
        request.send(new FormData(registerForm));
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
