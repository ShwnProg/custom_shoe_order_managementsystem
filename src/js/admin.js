const sidebar = document.getElementById("admin-sidebar");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");
const workspace = document.querySelector(".admin-workspace");
const mobile = window.matchMedia("(max-width: 850px)");
const account = document.querySelector(".admin-account");
const queueMenus = [...document.querySelectorAll('.admin-queue-links')];
queueMenus.forEach(menu => menu.addEventListener('toggle', () => {
    if (menu.open) queueMenus.filter(other => other !== menu).forEach(other => { other.open = false; });
}));
document.addEventListener('click', event => queueMenus.forEach(menu => {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
}));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') queueMenus.filter(menu => menu.open).forEach(menu => {
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});
const orderMenu = document.querySelector('.admin-order-menu');
const orderToggle = document.querySelector('.admin-order-toggle');
const orderSubmenu = document.getElementById('admin-order-submenu');
const orderMenuKey = 'veltra_admin_orders_open:' + document.body.dataset.adminId;
function setOrderMenu(open) {
    orderToggle.setAttribute('aria-expanded', String(open));
    orderSubmenu.hidden = !open;
}
if (orderMenu && orderToggle && orderSubmenu) {
    let open = orderMenu.dataset.orderActive === 'true';
    try { if (!open) open = sessionStorage.getItem(orderMenuKey) === 'true'; } catch {}
    setOrderMenu(open);
    orderToggle.addEventListener('click', () => {
        const expanded = orderToggle.getAttribute('aria-expanded') !== 'true';
        setOrderMenu(expanded);
        try { sessionStorage.setItem(orderMenuKey, String(expanded)); } catch {}
    });
}
sidebar.inert = mobile.matches;

function setSidebar(open, restoreFocus = true) {
    document.body.classList.toggle("admin-sidebar-open", open);
    sidebarToggle.setAttribute("aria-expanded", String(open));
    workspace.inert = open;
    sidebar.inert = mobile.matches && !open;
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
            const links = [...sidebar.querySelectorAll("button, a")].filter(n => !n.disabled && n.getClientRects().length);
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
    payment_verify: "Confirm that the money was actually received, or the refund was actually completed? This does not transfer funds.",
    payment_reject: "Reject this entry? A reason is required and the customer can resubmit.",
    cancel: "Cancel this order? Stock may be released; refunds remain a separate recorded action.",
    ready_stage: "Update this order's fulfillment stage?",
    quote_amend: "Withdraw this unaccepted quote? The customer must accept the replacement quote before payment.",
    reject: "Reject this customization request? A reason is required and its history will be retained.",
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

