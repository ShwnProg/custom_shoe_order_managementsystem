const notificationButton = document.querySelector("[data-notification-toggle]");
const notificationPanel = document.querySelector("[data-notification-panel]");
const accountButton = document.querySelector("[data-account-toggle]");
const accountMenu = document.querySelector("[data-account-menu]");
const toast = document.querySelector("[data-customer-toast]");
let toastTimer;

const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
const customerSections = document.querySelectorAll("main > section");

customerSections.forEach(function (section) {
    const sectionContainer = section.querySelector(":scope > .customer-container");
    const uniqueRevealItems = sectionContainer
        ? Array.from(sectionContainer.children)
        : [section];

    uniqueRevealItems.forEach(function (item, index) {
        item.classList.add("customer-reveal");
        item.style.setProperty("--reveal-delay", `${Math.min(index, 3) * 90}ms`);
    });
});

document.body.classList.add("customer-motion-ready");

const revealElements = document.querySelectorAll(".customer-reveal");

if (prefersReducedMotion || !("IntersectionObserver" in window)) {
    revealElements.forEach(function (element) { element.classList.add("is-visible"); });
} else {
    const revealObserver = new IntersectionObserver(function (entries, observer) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            entry.target.classList.add("is-visible");
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: "0px 0px -8% 0px" });

    revealElements.forEach(function (element) { revealObserver.observe(element); });
}

function showCustomerToast(message) {
    if (!toast) return;
    window.clearTimeout(toastTimer);
    toast.textContent = message;
    toast.hidden = false;
    toastTimer = window.setTimeout(function () { toast.hidden = true; }, 2600);
}

if (notificationButton && notificationPanel) {
    notificationButton.addEventListener("click", function () {
        const open = notificationButton.getAttribute("aria-expanded") === "true";
        notificationButton.setAttribute("aria-expanded", String(!open));
        notificationPanel.hidden = open;
        if (accountButton && accountMenu) {
            accountButton.setAttribute("aria-expanded", "false");
            accountMenu.hidden = true;
        }
    });
    document.addEventListener("click", function (event) {
        if (!(event.target instanceof Node) || notificationPanel.hidden) return;
        if (!notificationPanel.contains(event.target) && !notificationButton.contains(event.target)) {
            notificationPanel.hidden = true;
            notificationButton.setAttribute("aria-expanded", "false");
        }
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !notificationPanel.hidden) {
            notificationPanel.hidden = true;
            notificationButton.setAttribute("aria-expanded", "false");
            notificationButton.focus();
        }
    });
}

if (accountButton && accountMenu) {
    accountButton.addEventListener("click", function () {
        const open = accountButton.getAttribute("aria-expanded") === "true";
        accountButton.setAttribute("aria-expanded", String(!open));
        accountMenu.hidden = open;
        if (notificationButton && notificationPanel) {
            notificationButton.setAttribute("aria-expanded", "false");
            notificationPanel.hidden = true;
        }
    });

    document.addEventListener("click", function (event) {
        if (!(event.target instanceof Node) || accountMenu.hidden) return;
        if (!accountMenu.contains(event.target) && !accountButton.contains(event.target)) {
            accountMenu.hidden = true;
            accountButton.setAttribute("aria-expanded", "false");
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !accountMenu.hidden) {
            accountMenu.hidden = true;
            accountButton.setAttribute("aria-expanded", "false");
            accountButton.focus();
        }
    });
}

document.querySelectorAll("[data-save-design]").forEach(function (button) {
    button.addEventListener("click", function () {
        const saved = button.classList.toggle("is-saved");
        button.setAttribute("aria-pressed", String(saved));
        showCustomerToast(saved ? "Design saved to your collection." : "Design removed from saved items.");
    });
});

document.querySelectorAll("[data-demo-action]").forEach(function (button) {
    button.addEventListener("click", function () {
        showCustomerToast(button.dataset.demoMessage || "This interface is ready for the customizer backend in the next phase.");
    });
});

document.querySelectorAll("[data-remove-design]").forEach(function (button) {
    button.addEventListener("click", function () {
        showCustomerToast("Saved-design removal will be connected to your database later.");
    });
});

const templateSearch = document.querySelector("[data-template-search]");
const templateCards = Array.from(document.querySelectorAll("[data-template-card]"));
const templateFilters = Array.from(document.querySelectorAll("[data-template-filter]"));
const resultCount = document.querySelector("[data-results-count]");
const emptyState = document.querySelector("[data-template-empty]");
let activeTemplateFilter = "All";

function updateTemplateResults() {
    const query = templateSearch ? templateSearch.value.trim().toLowerCase() : "";
    let visible = 0;
    templateCards.forEach(function (card) {
        const matchesCategory = activeTemplateFilter === "All" || card.dataset.category === activeTemplateFilter;
        const matchesQuery = !query || (card.dataset.search || "").includes(query);
        card.hidden = !(matchesCategory && matchesQuery);
        if (!card.hidden) visible += 1;
    });
    if (resultCount) resultCount.textContent = `${visible} shoe${visible === 1 ? "" : "s"} available`;
    if (emptyState) emptyState.hidden = visible !== 0;
}

templateSearch?.addEventListener("input", updateTemplateResults);
templateFilters.forEach(function (button) {
    button.addEventListener("click", function () {
        activeTemplateFilter = button.dataset.templateFilter || "All";
        templateFilters.forEach(function (item) { item.classList.toggle("is-active", item === button); });
        updateTemplateResults();
    });
});

const filterMenuButton = document.querySelector("[data-filter-menu]");
const filterGroup = document.querySelector(".filter-group");
filterMenuButton?.addEventListener("click", function () {
    const open = filterGroup?.classList.toggle("is-open") || false;
    filterMenuButton.setAttribute("aria-expanded", String(open));
});

const orderFilters = Array.from(document.querySelectorAll("[data-order-filter]"));
const orderCards = Array.from(document.querySelectorAll(".order-card"));
const orderResultCount = document.querySelector("[data-order-result-count]");
const ordersEmpty = document.querySelector("[data-orders-empty]");
orderFilters.forEach(function (button) {
    button.addEventListener("click", function () {
        const filter = button.dataset.orderFilter;
        orderFilters.forEach(function (item) {
            const selected = item === button;
            item.classList.toggle("is-active", selected);
            item.setAttribute("aria-selected", String(selected));
        });
        let visibleOrders = 0;
        orderCards.forEach(function (card) {
            const status = card.dataset.orderStatus;
            card.hidden = filter !== "All" && status !== filter;
            if (!card.hidden) visibleOrders += 1;
        });
        if (orderResultCount) orderResultCount.textContent = `${visibleOrders} order${visibleOrders === 1 ? "" : "s"}`;
        if (ordersEmpty) ordersEmpty.hidden = visibleOrders !== 0;
    });
});

document.querySelectorAll("[data-order-details-toggle]").forEach(function (button) {
    button.addEventListener("click", function () {
        const detailsId = button.getAttribute("aria-controls");
        const details = detailsId ? document.getElementById(detailsId) : null;
        if (!details) return;

        const open = button.getAttribute("aria-expanded") === "true";
        button.setAttribute("aria-expanded", String(!open));
        details.hidden = open;
        button.childNodes[0].textContent = open ? "View details " : "Hide details ";
    });
});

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

    inputs.forEach(function (input) { input.disabled = !editing; });
    const actions = form.querySelector("[data-profile-actions]");
    if (actions) actions.hidden = !editing;
    document.querySelectorAll(`[data-edit-profile="${section}"]`).forEach(function (button) {
        button.hidden = editing;
    });

    if (editing) {
        document.getElementById(section)?.scrollIntoView({ behavior: prefersReducedMotion ? "auto" : "smooth", block: "start" });
        window.setTimeout(function () { inputs[0]?.focus(); }, prefersReducedMotion ? 0 : 350);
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

profileForms.forEach(function (form) {
    form.addEventListener("submit", function (event) {
        event.preventDefault();
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const section = form.dataset.profileForm || "personal";
        const inputs = Array.from(form.querySelectorAll("input"));
        profileOriginalValues.set(form, inputs.map(function (input) { return input.value; }));
        setProfileEditing(section, false, false);
        showCustomerToast("Changes saved in this preview. Backend sync can be connected next.");
    });
});

document.querySelectorAll(".toggle-row input").forEach(function (toggle) {
    toggle.addEventListener("change", function () {
        showCustomerToast("Preference updated in this preview.");
    });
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
