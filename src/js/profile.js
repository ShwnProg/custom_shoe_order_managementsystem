(() => {
const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const profileForms = Array.from(document.querySelectorAll("[data-profile-form]"));
const profileOriginalValues = new WeakMap();

profileForms.forEach(function (form) {
    profileOriginalValues.set(form, Array.from(form.elements).filter(function (element) {
        return element instanceof HTMLInputElement;
    }).map(function (input) { return input.value; }));
});

function setProfileEditing(section, editing, restoreValues) {
    const form = document.querySelector(`[data-profile-form="${section}"]`);
    if (!(form instanceof HTMLFormElement)) return;

    const inputs = Array.from(form.querySelectorAll("input"));
    if (restoreValues) {
        const originals = profileOriginalValues.get(form) || [];
        inputs.forEach(function (input, index) { input.value = originals[index] ?? ""; });
    }

    inputs.forEach(function (input) { if (input.type !== 'hidden') input.disabled = !editing; });
    form.classList.toggle('is-editing', editing);
    const editNotice = form.querySelector('[data-profile-edit-notice]');
    if (editNotice) editNotice.hidden = !editing;
    const actions = form.querySelector("[data-profile-actions]");
    if (actions) actions.hidden = !editing;
    document.querySelectorAll(`[data-edit-profile="${section}"]`).forEach(function (button) {
        button.hidden = editing;
    });

    if (editing) {
        document.getElementById(section)?.scrollIntoView({ behavior: prefersReducedMotion ? "auto" : "smooth", block: "start" });
        window.setTimeout(function () { inputs.find(input => input.type !== 'hidden' && !input.readOnly)?.focus(); }, prefersReducedMotion ? 0 : 350);
    } else if (restoreValues) {
        document.querySelector(`[data-edit-profile="${section}"]`)?.focus();
    }
}

document.querySelectorAll("[data-edit-profile]").forEach(function (button) {
    button.addEventListener("click", function () {
        setProfileEditing(button.dataset.editProfile || "personal", true, false);
    });
});

document.querySelectorAll("[data-cancel-profile]").forEach(function (button) {
    button.addEventListener("click", function () {
        setProfileEditing(button.dataset.cancelProfile || "personal", false, true);
    });
});

profileForms.forEach(form => {
    if (form.dataset.profileReopen === 'true') setProfileEditing(form.dataset.profileForm, true, false);
});

document.querySelectorAll('.profile-page #security input[type="password"]').forEach((input, index) => {
    if (!input.id) input.id = 'profile-password-' + index;
    const wrapper = document.createElement('span');
    wrapper.className = 'profile-password-control';
    input.replaceWith(wrapper);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    const eye = document.createElement('i');
    eye.className = 'system-icon fa-solid fa-eye';
    eye.setAttribute('aria-hidden', 'true');
    toggle.append(eye);
    toggle.title = 'Show password';
    toggle.setAttribute('aria-controls', input.id);
    toggle.setAttribute('aria-label', 'Show ' + input.name.replaceAll('_', ' '));
    toggle.setAttribute('aria-pressed', 'false');
    toggle.addEventListener('click', event => {
        event.preventDefault();
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        eye.className = 'system-icon fa-solid ' + (reveal ? 'fa-eye-slash' : 'fa-eye');
        toggle.title = reveal ? 'Hide password' : 'Show password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', (reveal ? 'Hide ' : 'Show ') + input.name.replaceAll('_', ' '));
    });
    wrapper.append(input, toggle);
});

const profileNavigationLinks = Array.from(document.querySelectorAll("[data-profile-nav]"));
const profileSections = Array.from(document.querySelectorAll("[data-profile-section]"));

profileNavigationLinks.forEach(function (link) {
    link.addEventListener("click", function () {
        profileNavigationLinks.forEach(function (item) { item.classList.toggle("is-active", item === link); });
    });
});

if ("IntersectionObserver" in window && profileSections.length) {
    const profileSectionObserver = new IntersectionObserver(function (entries) {
        const visibleEntry = entries.find(function (entry) { return entry.isIntersecting; });
        if (!visibleEntry) return;
        profileNavigationLinks.forEach(function (link) {
            link.classList.toggle("is-active", link.getAttribute("href") === `#${visibleEntry.target.id}`);
        });
    }, { rootMargin: "-25% 0px -62% 0px", threshold: 0 });

    profileSections.forEach(function (section) { profileSectionObserver.observe(section); });
}

})();
