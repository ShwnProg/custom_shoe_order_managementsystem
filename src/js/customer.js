const notificationButton = document.querySelector("[data-notification-toggle]");
const notificationPanel = document.querySelector("[data-notification-panel]");
const accountButton = document.querySelector("[data-account-toggle]");
const accountMenu = document.querySelector("[data-account-menu]");
const toast = document.querySelector("[data-customer-toast]");
let toastTimer;

document.querySelector("[data-ready-cancel]")?.addEventListener("submit", event => {
    if (!window.confirm("Cancel this order?")) event.preventDefault();
});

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

const cartStorageKey = "soleform_cart";
const cartOwner = document.body.dataset.studioCustomerId;
const guestCartOwner = "mock-customer-soleform-001";
const pesoFormatter = new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
    minimumFractionDigits: 0,
    maximumFractionDigits: 2
});

function rawCart() {
    try {
        const cart = JSON.parse(window.localStorage.getItem(cartStorageKey) || "[]");
        return Array.isArray(cart) ? cart : [];
    } catch {
        return [];
    }
}

function ownedCartItem(item) {
    return item?.customerId ? item.customerId === cartOwner : item?.type !== "custom_design";
}

function readCart() {
    return rawCart().filter(ownedCartItem).filter(function (item) {
            return item && Number.isFinite(Number(item.id)) && typeof item.name === "string"
                && Number.isFinite(Number(item.price)) && Number(item.quantity) > 0;
        }).map(function (item) {
            return { ...item, id: Number(item.id), price: Number(item.price), quantity: Math.min(99, Number(item.quantity)) };
        });
}

function writeCart(cart) {
    try {
        const otherAccounts = rawCart().filter(item => !ownedCartItem(item));
        window.localStorage.setItem(cartStorageKey, JSON.stringify([
            ...otherAccounts, ...cart.map(item => ({ ...item, customerId: cartOwner }))
        ]));
        updateCartBadges(cart);
        return true;
    } catch (error) {
        showCustomerToast("Your browser could not save the cart. Please check its storage settings.");
        return false;
    }
}

function updateCartBadges(cart = readCart()) {
    const count = cart.reduce(function (total, item) { return total + item.quantity; }, 0);
    document.querySelectorAll("[data-cart-count]").forEach(function (badge) {
        badge.textContent = String(count);
        badge.hidden = count === 0;
    });
}

document.querySelectorAll("[data-add-to-cart]").forEach(function (button) {
    button.addEventListener("click", function () {
        const product = {
            id: Number(button.dataset.productId),
            name: button.dataset.productName || "VELTRA shoe",
            category: button.dataset.productCategory || "Shoe",
            image: button.dataset.productImage || "",
            price: Number(button.dataset.productPrice),
            quantity: 1
        };
        const cart = readCart();
        const existing = cart.find(function (item) { return item.id === product.id; });
        if (existing) existing.quantity = Math.min(99, existing.quantity + 1);
        else cart.push(product);
        if (writeCart(cart)) showCustomerToast(`${product.name} was added to your cart.`);
    });
});

const cartItemsContainer = document.querySelector("[data-cart-items]");
const cartEmpty = document.querySelector("[data-cart-empty]");
const cartSummary = document.querySelector("[data-cart-summary]");
const cartCheckoutForm = document.querySelector("[data-cart-checkout-form]");
const cartItemKey = item => String(item.cartItemId || item.variantId || item.id);

if (cartItemsContainer) {
    const guestImport = Boolean(document.querySelector("[data-claim-guest-cart]"));
    const saved = rawCart();
    const claimed = saved.map(item => {
        if (item && ((!item.customerId && item.type !== "custom_design") || (guestImport && item.customerId === guestCartOwner))) {
            return { ...item, customerId: cartOwner };
        }
        return item;
    });
    if (claimed.some((item, index) => item !== saved[index])) {
        try { localStorage.setItem(cartStorageKey, JSON.stringify(claimed)); }
        catch { showCustomerToast("The cart could not be saved on this device."); }
    }
}

const checkedOutCart = document.querySelector("[data-checked-out-cart]");
if (checkedOutCart) {
    const completed = JSON.parse(checkedOutCart.dataset.checkedOutCart);
    writeCart(readCart().filter(item => {
        if (!Object.hasOwn(completed, cartItemKey(item))) return true;
        const receipt = completed[cartItemKey(item)];
        if (receipt && typeof receipt === 'object') {
            return receipt.quantity !== item.quantity || JSON.stringify(receipt.configuration) !== JSON.stringify(item.configuration);
        }
        return receipt !== item.quantity;
    }));
}

function renderCart() {
    if (!cartItemsContainer) return;
    const cart = readCart();
    cartItemsContainer.replaceChildren();

    cart.forEach(function (item) {
        const article = document.createElement("article");
        article.className = "cart-item";

        const visual = document.createElement("div");
        visual.className = "cart-item__image";
        const image = document.createElement("img");
        image.src = item.image;
        image.alt = `${item.name} shoe`;
        image.addEventListener("error", () => { image.hidden = true; visual.textContent = "Preview unavailable"; }, { once: true });
        visual.appendChild(image);

        const details = document.createElement("div");
        details.className = "cart-item__details";
        const category = document.createElement("p");
        category.className = "overline";
        category.textContent = item.type === "custom_design" ? "Custom design" : "Ready-to-wear";
        const name = document.createElement("h3");
        name.textContent = item.name;
        const edition = document.createElement("p");
        edition.className = "cart-item__edition";
        edition.textContent = item.type === "custom_design" ? (item.templateName || "Custom design") + " · Size " + (item.configuration?.size ?? "—") : item.variantId ? item.color + " · Size " + item.size : "Standard collection edition";
        details.append(category, name, edition);
        if(item.type === 'custom_design') {
          const recover=document.createElement('button');recover.type='button';recover.className='cart-item__edit';recover.textContent='Continue editing';
          recover.addEventListener('click',async()=>{try{const recovered=await (await customerCartRepository).recoverCartDesign(item.cartItemId || item.variantId || item.id);const target=new URL((document.body.dataset.baseUrl || '') + '/views/customer/customize.php',location.href);target.search=new URLSearchParams({mode:'resume',session:recovered.sessionId,template:recovered.slug});location.href=target.href;}catch(e){showCustomerToast(e.message);}});
          details.append(recover);
        }
        const accessories = (item.accessorySnapshot?.selections || []).filter(o => o.applicable);
        const accessoryDetails = document.createElement("details");
        accessoryDetails.className = "cart-item__customizations";
        const accessoryTitle = document.createElement("summary");
        accessoryTitle.textContent = "Logo & accessories";
        accessoryDetails.append(accessoryTitle);
        const accessoryList = document.createElement("dl");
        accessoryList.className = "cart-item__specifications";
        const accessoryLabels = {
            logo: "Tongue logo",
            label: "Logo color",
            charm: "Lace charm",
            metal: "Charm finish",
        };
        for (const selection of accessories) {
            const row = document.createElement("div");
            const label = document.createElement("dt");
            label.textContent = accessoryLabels[selection.kind] || "Accessory";
            const value = document.createElement("dd");
            value.textContent = selection.label;
            row.append(label, value);
            accessoryList.append(row);
        }
        accessoryDetails.append(accessoryList);
        if (accessories.length) details.append(accessoryDetails);

        const controls = document.createElement("div");
        controls.className = "cart-item__controls";
        const quantity = document.createElement("div");
        quantity.className = "cart-quantity";
        quantity.setAttribute("role", "group");
        quantity.setAttribute("aria-label", `Quantity for ${item.name}`);
        const decrease = document.createElement("button");
        decrease.type = "button";
        decrease.textContent = "−";
        decrease.setAttribute("aria-label", `Decrease ${item.name} quantity`);
        const quantityValue = document.createElement("span");
        quantityValue.textContent = String(item.quantity);
        const increase = document.createElement("button");
        increase.type = "button";
        increase.textContent = "+";
        increase.disabled = item.quantity >= (item.stock ?? 99);
        increase.setAttribute("aria-label", `Increase ${item.name} quantity`);
        quantity.append(decrease, quantityValue, increase);
        const remove = document.createElement("button");
        remove.className = "cart-item__remove";
        remove.type = "button";
        remove.textContent = "Remove";
        controls.append(quantity, remove);

        const price = document.createElement("strong");
        price.className = "cart-item__price";
        price.textContent = item.pricingError ? "Review required: " + item.pricingError : pesoFormatter.format(item.price * item.quantity);
        if (item.type === "custom_design" && !item.pricingError) {
            const estimate = document.createElement("small");
            estimate.textContent = "Design total";
            price.append(estimate);
        }

        decrease.addEventListener("click", function () { updateCartQuantity(item.cartItemId || item.variantId || item.id, item.quantity - 1); });
        increase.addEventListener("click", function () { updateCartQuantity(item.cartItemId || item.variantId || item.id, item.quantity + 1); });
        remove.addEventListener("click", function () { updateCartQuantity(item.cartItemId || item.variantId || item.id, 0); });

        article.append(visual, details, controls, price);
        cartItemsContainer.appendChild(article);
    });

    const itemCount = cart.reduce(function (total, item) { return total + item.quantity; }, 0);
    const subtotal = cart.reduce(function (total, item) { return total + (item.type === "custom_design" || item.pricingError ? 0 : item.price * item.quantity); }, 0);
    const reviewLine = document.querySelector("[data-cart-custom-review]");
    if (reviewLine) reviewLine.hidden = !cart.some(item => item.type === "custom_design");
    const customSubtotal = cart.reduce((total, item) => total + (item.type === "custom_design" && !item.pricingError ? item.price * item.quantity : 0), 0);
    const customAmount = document.querySelector("[data-cart-custom-subtotal]");
    if (customAmount) customAmount.textContent = pesoFormatter.format(customSubtotal);
    const readyLine = document.querySelector("[data-cart-ready-line]");
    if (readyLine) readyLine.hidden = !cart.some(item => item.type !== "custom_design");
    const estimateAmount = document.querySelector("[data-cart-estimate]");
    if (estimateAmount) estimateAmount.textContent = pesoFormatter.format(subtotal + customSubtotal);
    const reviewNote = document.querySelector("[data-cart-review-note]");
    if (reviewNote) reviewNote.hidden = !cart.some(item => item.type === "custom_design");
    const headingCount = document.querySelector("[data-cart-heading-count]");
    if (headingCount) headingCount.textContent = `${itemCount} item${itemCount === 1 ? "" : "s"}`;
    document.querySelectorAll("[data-cart-subtotal], [data-cart-total]").forEach(function (element) {
        element.textContent = pesoFormatter.format(subtotal);
    });
    if (cartEmpty) cartEmpty.hidden = cart.length !== 0;
    if (cartSummary) cartSummary.classList.toggle("is-empty", cart.length === 0);
    const checkout = document.querySelector("[data-cart-checkout]");
    if (checkout) { checkout.hidden = !cart.some(item => item.type !== 'custom_design'); checkout.disabled = !cart.some(item => item.type !== 'custom_design') || cart.some(item => item.type !== 'custom_design' && item.pricingError); }
    const designCheckout = document.querySelector('[data-cart-design-checkout]');
    if (designCheckout) { designCheckout.hidden = !cart.some(item => item.type === 'custom_design'); designCheckout.disabled = cart.some(item => item.type === 'custom_design' && item.pricingError); }
    updateCartBadges(cart);
}

async function updateCartQuantity(productId, quantity) {
    const cart = readCart();
    const item = cart.find(function (cartItem) { return (cartItem.cartItemId || cartItem.variantId || cartItem.id) === productId; });
    if (!item) return;
    if (quantity <= 0) {
        writeCart(cart.filter(function (cartItem) { return (cartItem.cartItemId || cartItem.variantId || cartItem.id) !== productId; }));
    } else {
        item.quantity = Math.min(item.stock ?? 99, quantity);
        writeCart(cart);
    }
    try {
        const repo = await customerCartRepository;
        await repo.getCart();
        renderCart();
    } catch (error) { showCustomerToast(error.message); }
}

cartCheckoutForm?.addEventListener("submit", async event => {
    event.preventDefault();
    const button = event.submitter || cartCheckoutForm.querySelector("[data-cart-checkout]");
    if (button.disabled) return;
    button.disabled = true;
    try {
        await (await customerCartRepository).getCart();
        const eligible = readCart().filter(item => button.dataset.checkoutGroup === 'designs' ? item.type === 'custom_design' : item.type !== 'custom_design');
        const cart = button.dataset.checkoutGroup === 'designs' ? eligible.slice(0,1) : eligible;
        if (!cart.length || cart.some(item => item.pricingError)) {
            throw new Error("Review the unavailable items before continuing.");
        }
        if (cart.some(item => item.type !== "custom_design" && !item.variantId)) {
            throw new Error("Choose a color and size for each ready-to-wear shoe before continuing.");
        }
        cartCheckoutForm.elements.cart_payload.value = JSON.stringify(cart.map(item => item.type === "custom_design" ? {
            key: cartItemKey(item), type: item.type, quantity: item.quantity,
            configuration: item.configuration, labels: item.selectionSnapshot,
            accessories: (item.accessorySnapshot?.selections || []).filter(choice => choice.applicable).map(choice => choice.label),
            preview: item.image,
        } : { key: cartItemKey(item), variant: Number(item.variantId), quantity: item.quantity }));
        HTMLFormElement.prototype.submit.call(cartCheckoutForm);
    } catch (error) {
        showCustomerToast(error.message);
        renderCart();
    }
});

// Reprice editable custom cart rows through the same catalog rules as the studio.
const customerScriptUrl = document.currentScript.src;
const customerCartRepository = import(new URL("studio/repository.js", customerScriptUrl).href);
customerCartRepository
    .then(repo => repo.getCart())
    .then(() => {
        updateCartBadges();
        renderCart();
        if (cartItemsContainer && new URLSearchParams(location.search).get("checkout") === "1") {
            const checkout = document.querySelector('[data-cart-design-checkout]:not([hidden])') || document.querySelector("[data-cart-checkout]");
            if (checkout && !checkout.disabled) cartCheckoutForm.requestSubmit(checkout);
        }
    })
    .catch(error => showCustomerToast(error.message));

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

const savedItemsSection = document.querySelector("[data-saved-items]");

if (savedItemsSection) {
    const storageKey = savedItemsSection.dataset.savedStorageKey || "soleform-removed-saved-items";
    const savedItemsGrid = savedItemsSection.querySelector("[data-saved-items-grid]");
    const savedItemsCount = savedItemsSection.querySelector("[data-saved-items-count]");
    const savedItemsEmpty = savedItemsSection.querySelector("[data-saved-items-empty]");

    function readRemovedSavedItems() {
        try {
            const storedIds = JSON.parse(window.localStorage.getItem(storageKey) || "[]");
            return new Set(Array.isArray(storedIds) ? storedIds.filter(function (id) {
                return typeof id === "string" && id !== "";
            }) : []);
        } catch (error) {
            return new Set();
        }
    }

    function updateSavedItemsState() {
        const itemCount = savedItemsGrid?.querySelectorAll("[data-saved-item]").length || 0;
        if (savedItemsCount) savedItemsCount.textContent = `${itemCount} item${itemCount === 1 ? "" : "s"}`;
        if (savedItemsGrid) savedItemsGrid.hidden = itemCount === 0;
        if (savedItemsEmpty) savedItemsEmpty.hidden = itemCount !== 0;
    }

    const removedSavedItems = readRemovedSavedItems();
    savedItemsGrid?.querySelectorAll("[data-saved-item]").forEach(function (card) {
        const itemId = card.dataset.savedItemId || "";
        if (removedSavedItems.has(itemId)) {
            card.remove();
            return;
        }

        const removeButton = card.querySelector("[data-remove-saved-item]");
        removeButton?.addEventListener("click", function () {
            removedSavedItems.add(itemId);
            try {
                window.localStorage.setItem(storageKey, JSON.stringify(Array.from(removedSavedItems)));
            } catch (error) {
                showCustomerToast("Your browser could not update saved items. Please check its storage settings.");
                return;
            }
            card.remove();
            updateSavedItemsState();
            showCustomerToast(`${card.querySelector("h2")?.textContent.trim() || "Item"} was removed from saved designs.`);
        });
    });

    updateSavedItemsState();
}

const customizationForm = document.querySelector("[data-customization-form]");

if (customizationForm instanceof HTMLFormElement) {
    const customizationId = customizationForm.dataset.customizationId || "draft";
    const customizationStorageKey = `soleform-customization-${customizationId}`;

    try {
        const savedCustomization = JSON.parse(window.localStorage.getItem(customizationStorageKey) || "null");
        if (savedCustomization && typeof savedCustomization === "object") {
            Array.from(customizationForm.elements).forEach(function (field) {
                if (field instanceof HTMLSelectElement && typeof savedCustomization[field.name] === "string") {
                    field.value = savedCustomization[field.name];
                }
            });
        }
    } catch (error) {
        // The server-provided draft remains the safe fallback.
    }

    customizationForm.addEventListener("submit", function (event) {
        event.preventDefault();
        const customization = {};
        Array.from(customizationForm.elements).forEach(function (field) {
            if (field instanceof HTMLSelectElement) customization[field.name] = field.value;
        });
        try {
            window.localStorage.setItem(customizationStorageKey, JSON.stringify(customization));
            showCustomerToast("Your customization draft was saved.");
        } catch (error) {
            showCustomerToast("Your browser could not save this draft. Please check its storage settings.");
        }
    });
}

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
const orderSearch = document.querySelector("[data-order-search]");
let activeOrderFilter = "All";

function updateOrderResults() {
    const query = orderSearch ? orderSearch.value.trim().toLowerCase() : "";
    let visibleOrders = 0;
    orderCards.forEach(function (card) {
        const matchesStatus = activeOrderFilter === "All" || card.dataset.orderStatus === activeOrderFilter;
        const matchesSearch = !query || (card.dataset.orderKeywords || "").includes(query);
        card.hidden = !(matchesStatus && matchesSearch);
        if (!card.hidden) visibleOrders += 1;
    });
    if (orderResultCount) orderResultCount.textContent = `${visibleOrders} order${visibleOrders === 1 ? "" : "s"}`;
    if (ordersEmpty) ordersEmpty.hidden = visibleOrders !== 0;
}

orderFilters.forEach(function (button) {
    button.addEventListener("click", function () {
        activeOrderFilter = button.dataset.orderFilter || "All";
        orderFilters.forEach(function (item) {
            const selected = item === button;
            item.classList.toggle("is-active", selected);
            item.setAttribute("aria-selected", String(selected));
        });
        updateOrderResults();
    });
});
orderSearch?.addEventListener("input", updateOrderResults);
document.querySelector("[data-clear-order-filters]")?.addEventListener("click", function () {
    activeOrderFilter = "All";
    if (orderSearch) orderSearch.value = "";
    orderFilters.forEach(function (item, index) {
        item.classList.toggle("is-active", index === 0);
        item.setAttribute("aria-selected", String(index === 0));
    });
    updateOrderResults();
    orderSearch?.focus();
});

document.querySelectorAll("[data-order-details-toggle]").forEach(function (button) {
    button.addEventListener("click", function () {
        const detailsId = button.getAttribute("aria-controls");
        const details = detailsId ? document.getElementById(detailsId) : null;
        if (!details) return;

        const open = button.getAttribute("aria-expanded") === "true";
        button.setAttribute("aria-expanded", String(!open));
        details.classList.toggle("is-open", !open);
        details.setAttribute("aria-hidden", String(open));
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
