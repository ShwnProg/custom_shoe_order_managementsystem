const sidebar = document.getElementById("admin-sidebar");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");
const workspace = document.querySelector(".admin-workspace");
const mobile = window.matchMedia("(max-width: 850px)");
const account = document.querySelector(".admin-account");

function setSidebar(open, restoreFocus = true) {
    document.body.classList.toggle("admin-sidebar-open", open);
    sidebarToggle.setAttribute("aria-expanded", String(open));
    workspace.inert = open;
    if (open) {
        sidebar.setAttribute("role", "dialog");
        sidebar.setAttribute("aria-label", "Admin navigation");
        sidebar.setAttribute("aria-modal", "true");
        sidebar.querySelector("button").focus();
    } else {
        sidebar.removeAttribute("role");
        sidebar.removeAttribute("aria-label");
        sidebar.removeAttribute("aria-modal");
        if (restoreFocus) sidebarToggle.focus();
    }
}

sidebarToggle.addEventListener("click", () => {
    if (mobile.matches) setSidebar(true);
});
document.querySelectorAll("[data-sidebar-close]").forEach(control => {
    control.addEventListener("click", () => setSidebar(false));
});
mobile.addEventListener("change", () => setSidebar(false, false));

document.addEventListener("keydown", event => {
    if (sidebarToggle.getAttribute("aria-expanded") === "true") {
        if (event.key === "Escape") setSidebar(false);
        if (event.key === "Tab") {
            const links = sidebar.querySelectorAll("button, a");
            const first = links[0];
            const last = links[links.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    } else if (event.key === "Escape" && account.open) {
        account.open = false;
        account.querySelector("summary").focus();
    }
});
document.addEventListener("click", event => {
    if (account.open && !account.contains(event.target)) account.open = false;
});

const dialog = document.querySelector(".admin-confirm");
const confirmations = {
    quote: "Send this quote to the customer?",
    request_changes: "Send these revision instructions to the customer?",
    verify_payment: "Confirm that you received the payment for this request?",
    receive: "Confirm that the customer's shoes have arrived?",
    inspect: "Confirm that the shoes passed inspection?",
    produce: "Start production for this request?",
    quality_check: "Move this request to quality check?",
    shipped: "Mark this order as shipped?",
    ready_for_pickup: "Mark this order as ready for pickup?",
    complete: "Mark this order as completed?",
};
let pending = null;
let confirmed = false;

document.addEventListener("submit", event => {
    const button = event.submitter;
    const message = button?.hasAttribute("data-admin-confirm") ? confirmations[button.value] : null;
    if (!message || confirmed) return;
    event.preventDefault();
    pending = { form: event.target, button };
    dialog.querySelector("p").textContent = message;
    dialog.showModal();
});
dialog.querySelector("[data-confirm-cancel]").addEventListener("click", () => dialog.close());
dialog.querySelector("[data-confirm-apply]").addEventListener("click", () => {
    const { form, button } = pending;
    confirmed = true;
    dialog.close();
    form.requestSubmit(button);
    confirmed = false;
});
dialog.addEventListener("close", () => {
    pending?.button.focus();
    pending = null;
});
document.querySelectorAll("[data-admin-confirm]").forEach(button => { button.disabled = false; });

