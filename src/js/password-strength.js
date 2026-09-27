document.querySelectorAll("[data-strength-password]").forEach(function (passwordInput) {
    const form = passwordInput.closest("form");
    const strength = form.querySelector("[data-password-strength]");
    const strengthBar = strength.querySelector("[role='progressbar']");
    const strengthLabel = strength.querySelector(".password-strength__label");
    const requirementsList = strength.querySelector(".password-requirements");
    const requirementsComplete = strength.querySelector("[data-requirements-complete]");
    const confirmPasswordInput = form.querySelector("[data-confirm-password]");
    const confirmStatus = form.querySelector("[data-confirm-status]");
    let passwordInteracted = false;

    function getPasswordState(value) {
        const requirements = {
            length: value.length >= 8,
            uppercase: /[A-Z]/.test(value),
            number: /\d/.test(value),
            special: /[^A-Za-z0-9\s]/.test(value)
        };
        const characterTypeCount = [/[A-Z]/, /[a-z]/, /\d/, /[^A-Za-z0-9\s]/]
            .filter(function (pattern) { return pattern.test(value); }).length;
        let level = "weak";
        let score = 1;

        if (value.length >= 10 && characterTypeCount === 4) {
            level = "strong";
            score = 3;
        } else if (value.length >= 8 && characterTypeCount >= 2) {
            level = "medium";
            score = 2;
        }

        return {
            requirements: requirements,
            allRequirementsMet: Object.values(requirements).every(Boolean),
            level: level,
            score: score
        };
    }

    function updateConfirmation() {
        if (!confirmPasswordInput || !confirmStatus) {
            return;
        }

        const confirmation = confirmPasswordInput.value;
        const matches = confirmation !== "" && confirmation === passwordInput.value;
        const mismatch = confirmation !== "" && !matches;
        confirmPasswordInput.setCustomValidity(mismatch ? "Passwords do not match." : "");
        confirmPasswordInput.setAttribute("aria-invalid", String(mismatch));

        if (matches) {
            confirmPasswordInput.dataset.match = "true";
            confirmStatus.dataset.state = "success";
            confirmStatus.textContent = "Passwords match.";
        } else if (mismatch) {
            delete confirmPasswordInput.dataset.match;
            confirmStatus.dataset.state = "error";
            confirmStatus.textContent = "Passwords do not match.";
        } else {
            delete confirmPasswordInput.dataset.match;
            delete confirmStatus.dataset.state;
            confirmStatus.textContent = confirmStatus.dataset.emptyMessage || "Re-enter your password.";
        }
    }

    function updateStrength() {
        const value = passwordInput.value;
        const state = getPasswordState(value);
        const label = value ? state.level.charAt(0).toUpperCase() + state.level.slice(1) : "Not entered";

        strength.dataset.strength = value ? state.level : "";
        strengthLabel.textContent = label;
        strengthBar.setAttribute("aria-valuenow", value ? String(state.score) : "0");
        strengthBar.setAttribute("aria-valuetext", label);

        Object.entries(state.requirements).forEach(function ([name, isComplete]) {
            const item = requirementsList.querySelector(`[data-requirement="${name}"]`);
            item.classList.toggle("is-complete", isComplete);
            item.querySelector("span").setAttribute(
                "aria-label",
                `${isComplete ? "Met" : "Not met"}: ${item.textContent.trim()}`
            );
        });

        requirementsList.hidden = !passwordInteracted || state.allRequirementsMet;
        requirementsComplete.hidden = !value || !state.allRequirementsMet;
        passwordInput.setCustomValidity(state.allRequirementsMet || !value
            ? ""
            : "Use at least 8 characters, including an uppercase letter, a number, and a special character.");
        passwordInput.setAttribute("aria-invalid", String(Boolean(value) && !state.allRequirementsMet));
        updateConfirmation();
    }

    passwordInput.addEventListener("focus", function () {
        passwordInteracted = true;
        updateStrength();
    });
    passwordInput.addEventListener("input", function () {
        passwordInteracted = true;
        updateStrength();
    });
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener("input", updateConfirmation);
    }
    form.addEventListener("reset", function () {
        window.setTimeout(function () {
            passwordInteracted = false;
            updateStrength();
        }, 0);
    });
});

