import {
  template,
  getTemplate,
  options,
  colors,
  finishes,
  root as siteRoot,
} from "./data.js";
import * as repo from "./repository.js?v=draft-list-1";
import { validateDesign } from "./state.js";
import { priceDesign, peso } from "./pricing.js";
const host = document.querySelector("[data-studio-page]"),
  root = document.getElementById("studio-root");
const php = document.body.classList.contains("customer-page");
const routes = {
  templates: php ? "views/customer/templates.php" : "templates",
  customize: php ? "views/customer/customize.php" : "customize",
  saved: php ? "views/customer/saved.php" : "saved-designs",
  cart: php ? "views/customer/cart.php" : "cart",
  shop: php ? "views/customer/collection.php" : "shop",
};
const url = (page, params = {}) => {
  const u = new URL(php ? routes[page] : "index.php", siteRoot);
  Object.entries(params).forEach(([k, v]) => {
    if (v !== null && v !== undefined) u.searchParams.set(k, v);
  });
  if (!php) u.searchParams.set("page", routes[page]);
  return u.href;
};
const $ = (id) => document.getElementById(id);
function el(tag, text, cls) {
  const n = document.createElement(tag);
  if (text !== undefined) n.textContent = String(text);
  if (cls) n.className = cls;
  return n;
}
function button(text, action, cls = "studio-secondary") {
  const b = el("button", text, cls);
  b.type = "button";
  b.addEventListener("click", () => run(action));
  return b;
}
function link(text, page, params = {}, cls = "") {
  const a = el("a", text, cls);
  a.href = url(page, params);
  return a;
}
function error(message) {
  if ($("review-error") && !$("studio-review").hidden) {
    $("review-error").textContent = message;
    return;
  }
  if (host?.dataset.studioPage === "customize" && !$("studio-editor")) {
    root.replaceChildren(
      crumb("Design unavailable"),
      el("h1", "This design is unavailable."),
      el("p", message, "studio-error"),
      link("Saved Designs", "saved", {}, "studio-secondary"),
      link("Choose a Template", "templates", {}, "studio-primary"),
    );
    return;
  }
  let node = $("studio-error");
  if (!node) {
    node = el("p", undefined, "studio-error");
    node.id = "studio-error";
    node.setAttribute("role", "alert");
    root.prepend(node);
  }
  node.textContent = message;
}
async function run(fn) {
  try {
    await fn();
  } catch (e) {
    console.error(e);
    error(e.message || "This change could not be completed. Please retry.");
  }
}
function crumb(label, back = "shop") {
  const nav = el("nav", undefined, "studio-breadcrumb");
  nav.setAttribute("aria-label", "Breadcrumb");
  nav.append(link("Customize & Shop", "shop"));
  if (back === "templates")
    nav.append(el("span", "/"), link("Choose a Template", "templates"));
  nav.append(el("span", "/"), el("span", label));
  return nav;
}
function prototypeNote() {
  return el(
    "p",
    php ? "Designs are saved to your account. Your selected options determine the price." : "Guest designs stay in this browser. Sign in to check out your design.",
    "studio-privacy",
  );
}
async function badges() {
  const rows = await visibleCart();
  const count = rows.reduce((n, r) => n + (Number(r.quantity) || 0), 0);
  document.querySelectorAll("[data-cart-count]").forEach((n) => {
    n.textContent = count;
    n.hidden = !count;
  });
}

async function visibleCart() {
  const scope = document.body.dataset.studioCustomerId || "mock-customer-soleform-001";
  return (await repo.getCart()).filter(row => row.customerId ? row.customerId === scope : row.type !== "custom_design");
}
function safeImage(image, src, alt) {
  image.src = src;
  image.alt = alt;
  image.addEventListener(
    "error",
    () => {
      image.removeAttribute("src");
      image.alt = "Preview unavailable";
    },
    { once: true },
  );
}
function makeDialog(id, title) {
  const d = el("dialog", undefined, "studio-dialog");
  d.id = id;
  const h = el("h2", title);
  h.id = id + "-title";
  d.setAttribute("aria-labelledby", h.id);
  d.append(h);
  document.body.append(d);
  d.addEventListener("click", (e) => {
    if (e.target === d) {
      const r = d.getBoundingClientRect();
      if (
        e.clientX < r.left ||
        e.clientX > r.right ||
        e.clientY < r.top ||
        e.clientY > r.bottom
      )
        d.close();
    }
  });
  return d;
}
const guide = makeDialog("studio-size-guide", "Find your fit.");
guide.append(
  el(
    "p",
    "Sample foot-length measurements in centimeters. These are illustrative and have not been verified for this template.",
  ),
);
const table = el("table"),
  caption = el("caption", "Size guide"),
  thead = el("thead"),
  tr = el("tr");
for (const text of ["Size", "Foot length (cm)"]) {
  const th = el("th", text);
  th.scope = "col";
  tr.append(th);
}
thead.append(tr);
const tbody = el("tbody");
for (const s of template.sizes) {
  const row = el("tr");
  row.append(el("th", s.value), el("td", s.footCm));
  tbody.append(row);
}
table.append(caption, thead, tbody);
guide.append(
  table,
  button("Close", () => guide.close()),
);
const confirmDialog = makeDialog("studio-confirm", "Reset design?");
const confirmMessage = el("p");
const confirmActions = el("div", undefined, "studio-dialog-actions");
let confirmAction;
const confirmButton = button(
  "Reset design",
  () => {
    confirmDialog.close();
    confirmAction?.();
  },
  "studio-primary",
);
confirmActions.append(
  button("Keep editing", () => confirmDialog.close()),
  confirmButton,
);
confirmDialog.append(confirmMessage, confirmActions);
function confirmChange(title, message, label, action) {
  $("studio-confirm-title").textContent = title;
  confirmMessage.textContent = message;
  confirmButton.textContent = label;
  confirmAction = action;
  confirmDialog.showModal();
}
function openDeleteDesign(design, trigger, onDelete) {
  const dialog = el('dialog', undefined, 'studio-dialog saved-delete-dialog');
  dialog.setAttribute('aria-labelledby', 'saved-delete-title');
  dialog.setAttribute('aria-describedby', 'saved-delete-description');
  const icon = el('div', undefined, 'saved-delete-dialog__icon');
  icon.setAttribute('aria-hidden', 'true');
  icon.append(trigger.querySelector('svg').cloneNode(true));
  const title = el('h2', 'Delete saved design?');
  title.id = 'saved-delete-title';
  const description = el('p', 'This will permanently remove this design from your saved collection.');
  description.id = 'saved-delete-description';
  const preview = el('div', undefined, 'saved-delete-dialog__design');
  if (design.preview) {
    const image = el('img');
    safeImage(image, design.preview, '');
    preview.append(image);
  }
  preview.append(el('strong', design.config.name || 'My custom VELTRA'));
  const note = el('p', 'Items already in your cart and submitted orders will stay available.', 'saved-delete-dialog__note');
  const failure = el('p', undefined, 'saved-delete-dialog__error');
  failure.setAttribute('role', 'alert');
  failure.hidden = true;
  let busy = false;
  const dismiss = () => { if (!busy) dialog.close(); };
  const close = button('×', dismiss, 'saved-delete-dialog__close');
  close.setAttribute('aria-label', 'Close delete dialog');
  const keep = button('Keep design', dismiss, 'studio-secondary');
  keep.autofocus = true;
  const remove = button('Delete design', async () => {
    if (busy) return;
    busy = true;
    keep.disabled = close.disabled = remove.disabled = true;
    remove.textContent = 'Deleting…';
    dialog.setAttribute('aria-busy', 'true');
    failure.hidden = true;
    try {
      await repo.deleteDesign(design.id);
      dialog.close();
      await onDelete();
    } catch (error) {
      failure.textContent = error.message || 'Unable to delete this design. Please try again.';
      failure.hidden = false;
    } finally {
      busy = false;
      keep.disabled = close.disabled = remove.disabled = false;
      remove.textContent = 'Delete design';
      dialog.removeAttribute('aria-busy');
    }
  }, 'saved-delete-dialog__confirm');
  const actions = el('div', undefined, 'saved-delete-dialog__actions');
  actions.append(keep, remove);
  dialog.append(close, icon, title, description, preview, note, failure, actions);
  dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
  dialog.addEventListener('close', () => dialog.remove(), { once: true });
  document.body.append(dialog);
  dialog.showModal();
  keep.focus();
}
async function renderTemplates() {
  root.replaceChildren(crumb("Choose a Template"));
  const templates = (await repo.listTemplates()).filter((t) => t.enabled && t.availableForNew !== false);
  const intro = el("header", undefined, "studio-intro");
  intro.append(
    el("h1", "Choose Your VELTRA"),
    el("p", templates.length === 3
      ? "Three silhouettes. Your colors. Your details."
      : "Choose a silhouette. Make it yours."),
  );
  // Customer pages render the shared branded header on the server.
  if (!host.querySelector(".customer-page-header")) root.append(intro);
  await renderDraftRecovery();
  const grid = el("div", undefined, "studio-grid template-selection");
  grid.id = "template-list";
  for (const t of templates) grid.append(templateCard(t));
  if (!templates.length) grid.append(el("p", "Templates are currently unavailable. Please check back soon."));
  root.append(grid);
  if (templates.length) root.append(
    el("p", "Final price depends on your selected options", "template-price-note"),
  );
}
async function renderDraftRecovery() {
  const drafts = (await repo.listWorkspaceDrafts()).filter(d => getTemplate(d.config.templateId));
  if (!drafts.length) return;
  const section = el("section", undefined, "studio-draft-recovery");
  section.setAttribute("aria-label", "Unfinished designs");
  section.append(el("h2", "Unfinished designs"));
  const names = new Map();
  for (const draft of drafts) {
    const name = draft.config.name || "Untitled design";
    names.set(name, (names.get(name) ?? 0) + 1);
  }
  const positions = new Map();
  for (const draft of drafts) {
    const name = draft.config.name || "Untitled design";
    const position = (positions.get(name) ?? 0) + 1;
    positions.set(name, position);
    const label = names.get(name) > 1 ? `${name} (draft ${position})` : name;
    const row = el("p");
    const resume = link("Resume draft", "customize", {
      mode: "resume", template: getTemplate(draft.config.templateId).slug, session: draft.sessionId,
    }, "text-button");
    resume.setAttribute("aria-label", `Resume draft: ${label}`);
    const size = draft.config.size ? `Size ${draft.config.size}` : "Size not set";
    row.append(el("span", `${label} · ${size} `), resume);
    section.append(row);
  }
  root.append(section);
}
function templateSizeSummary(t, tracked) {
  const available = (t.sizes || [])
    .filter((s) => s.enabled && (!tracked || Number(s.stock ?? 0) > 0))
    .map((s) => Number(s.value))
    .sort((a, b) => a - b);
  if (!available.length) return "Currently out of stock";
  if (available.length === 1) return "Size " + available[0];
  const contiguous = available.every((v, i) => i === 0 || v === available[i - 1] + 1);
  return contiguous
    ? "Sizes " + available[0] + "\u2013" + available[available.length - 1]
    : available.length + " sizes (" + available[0] + "\u2013" + available[available.length - 1] + ")";
}
// One component for each available catalog record; all links use its stable slug.
function templateCard(t) {
    const tracked = Boolean(t.stockTracked);
    const totalStock = Number(t.totalStock ?? 0);
    const inStock = !tracked || totalStock > 0;
    const stockState = !inStock ? "out" : (tracked && totalStock <= 5 ? "low" : "in");
    const stockText = { in: "In stock", low: "Few left", out: "Sold out" }[stockState];
    const card = el("article", undefined, "studio-card" + (!inStock ? " is-sold-out" : ""));
    card.dataset.templateId = t.id;
    const visual = inStock
      ? link("", "customize", { mode: "new", template: t.slug })
      : el("div", undefined, "studio-card__media-static");
    const img = el("img");
    safeImage(
      img,
      t.preview,
      t.name + " matching left and right pair, rendered from the customization model",
    );
    img.width = 1000;
    img.height = 750;
    visual.append(img);
    const body = el("div", undefined, "studio-card-body"),
      meta = el("div", undefined, "template-card-meta"),
      h = el("h2");
    meta.append(el("span", t.category, "studio-eyebrow"));
    if (tracked) {
      const stockBadge = el("span", undefined, "template-stock template-stock--" + stockState);
      stockBadge.append(el("i"), document.createTextNode(stockText));
      meta.append(stockBadge);
    }
    if (inStock) {
      h.append(link(t.name, "customize", { mode: "new", template: t.slug }));
    } else {
      h.textContent = t.name;
    }
    const priceRow = el("div", undefined, "template-price-row");
    const priceEl = el("p", undefined, "studio-price");
    priceEl.append(
      el("span", "From ", "studio-price__prefix"),
      el("strong", peso(t.basePriceCentavos), "studio-price__amount"),
      el("span", " / pair", "studio-price__unit"),
    );
    priceRow.append(priceEl);
    const activePartsCount = (t.components || []).filter((c) => !c.retired).length;
    const specLine = el("p", undefined, "template-stock-note" + (stockState === "low" ? " is-low" : ""));
    if (!inStock) {
      specLine.textContent = "Currently out of stock";
    } else if (tracked && totalStock <= 5) {
      specLine.textContent = "Only " + totalStock + (totalStock === 1 ? " pair" : " pairs") + " left · " + templateSizeSummary(t, tracked);
    } else {
      const partsText = activePartsCount ? activePartsCount + " parts" : "";
      const sizesText = templateSizeSummary(t, tracked);
      specLine.textContent = [partsText, sizesText].filter(Boolean).join(" · ");
    }
    priceRow.append(specLine);
    let cta;
    if (inStock) {
      cta = link("", "customize", { mode: "new", template: t.slug }, "studio-primary");
      const arrow = document.createElement("i");
      arrow.className = "system-icon fa-solid fa-arrow-right template-cta-arrow";
      arrow.setAttribute("aria-hidden", "true");
      cta.append(el("span", "Customize"), arrow);
    } else {
      cta = el("button", "Out of stock", "studio-primary studio-primary--disabled");
      cta.type = "button";
      cta.disabled = true;
    }
    body.append(
      meta,
      h,
      el("p", t.description, "template-description"),
      priceRow,
      cta,
    );
    if (t.credit) {
      const credit = el("small", undefined, "template-stock-note");
      const source = el("a", `${t.credit.title} by ${t.credit.author}`);
      source.href = t.credit.source;
      const license = el("a", t.credit.license);
      license.href = t.credit.licenseUrl;
      credit.append(source, " · ", license, " · Adapted for VELTRA");
      body.append(credit);
    }
    card.append(visual, body);
    if(t.componentDefaults)import('./template-preview.js').then(m=>m.refreshTemplatePreview(img,t));
    return card;
}
function selectionLabel(s, templateId) {
  const c = getTemplate(templateId)?.components.find((c) => c.id === s.componentId),
    co = options.find((o) => o.id === s.colorOptionId),
    fo = options.find((o) => o.id === s.finishOptionId);
  return {
    component: c?.name || "Unavailable component",
    color:
      colors.find((c) => c.id === co?.colorId)?.name ||
      "Unavailable saved color",
    finish:
      finishes.find((f) => f.id === fo?.finishId)?.name ||
      "Unavailable saved finish",
  };
}
async function renderSaved() {
  if (php) root.replaceChildren();
  else root.replaceChildren(crumb("Saved Designs"));
  const heading = el("header", undefined, "studio-intro saved-heading");
  heading.append(
    el("div", undefined, "saved-heading__copy"),
    link("Create a design", "templates", {}, "studio-secondary"),
  );
  heading.firstChild.append(
    el("p", "YOUR VELTRA", "studio-eyebrow"),
    el(php ? "h2" : "h1", php ? "Saved designs" : "Saved Designs"),
    el("p", "Your favorite details, ready when you are."),
  );
  root.append(heading);
  await renderDraftRecovery();
  const designs = await repo.listSavedDesigns();
  if (!designs.length) {
    root.append(
      el(
        "p",
        "Your next pair starts here. Choose a template and save your design.",
        "studio-empty",
      ),
    );
    root.append(prototypeNote());
    return;
  }
  const count = el("p", designs.length + (designs.length === 1 ? " saved design" : " saved designs"), "saved-count");
  root.append(count);
  const grid = el("div", undefined, "studio-grid saved-design-grid");
  for (const d of designs) {
    const template = getTemplate(d.config.templateId) || {name:"Unavailable template",slug:"unavailable"};
    const card = el("article", undefined, "studio-card saved-design-card");
    const validForOrder = validateDesign(d.config, { forCart: true }).length === 0;
    const a = link("", "customize", { mode: "edit", template: template.slug, design: d.id });
    a.className = "saved-design-card__visual";
    a.setAttribute("aria-label", "Continue editing " + (d.config.name || "saved design"));
    if (d.preview) {
      const image = el("img");
      safeImage(image, d.preview, d.config.name + " saved design preview");
      a.append(image);
    } else a.append(el("span", "Preview unavailable"));
    const body = el("div", undefined, "studio-card-body"),
      h = el("h2", d.config.name || "My custom VELTRA"),
      details = el("p", undefined, "saved-design-card__details");
    details.append(el("span", template.name));
    details.append(el("span", "Size " + (d.config.size ?? "not selected")));
    body.append(
      el("p", d.savedToAccount ? "SAVED TO YOUR ACCOUNT" : "SAVED ON THIS DEVICE", "studio-eyebrow saved-design-card__eyebrow"),
      h,
      details,
      el("p", "Saved " + new Date(d.updatedAt).toLocaleDateString("en-PH", { year: "numeric", month: "short", day: "numeric" }), "saved-design-card__date"),
    );
    const issues = validateDesign(d.config);
    if (d.config.configurationVersion === 1)
      body.append(
        el(
          "p",
          "Update available: edit 11 individual parts.",
          "studio-privacy",
        ),
      );
    else if (issues.length)
      body.append(
        el(
          "p",
          "Some choices need attention. Open the design to review.",
          "studio-error",
        ),
      );
    else
      body.append(
        el("p", undefined, "saved-design-card__price")
      );
    const price = body.querySelector(".saved-design-card__price");
    if (price) {
      try { price.append(el("strong", peso(priceDesign(d.config).unitCentavos)), el("span", "per pair")); }
      catch { price.append(el("span", "Open the editor to review pricing")); }
    }
    if (validForOrder) {
      const actions = el("div", undefined, "saved-design-card__actions");
      const add = button("Add to cart", async () => {
        add.disabled = true;
        add.textContent = "Adding…";
        try {
          await repo.addDesignToCart(d.config, d.preview, d.id);
          await badges();
          add.textContent = "Added to cart";
          add.disabled = true;
          add.setAttribute("aria-live", "polite");
        } catch (e) {
          add.disabled = false;
          add.textContent = "Add to cart";
          throw e;
        }
      }, "studio-secondary");
      add.classList.add("saved-design-card__add");
      const buy = button("Buy now", async () => {
        buy.disabled = true;
        buy.textContent = "Preparing…";
        try {
          await repo.addDesignToCart(d.config, d.preview, d.id);
          location.href = new URL("views/customer/cart.php?from=storefront&checkout=1", siteRoot).href;
        } catch (e) {
          buy.disabled = false;
          buy.textContent = "Buy now";
          throw e;
        }
      }, "studio-primary");
      buy.classList.add("saved-design-card__buy");
      actions.append(add, buy);
      body.append(actions, el("p", "Price and delivery are confirmed at checkout.", "saved-design-card__note"));
    } else {
      const continueLabel = d.config.size !== null ? "Update size to order" : "Choose a size to order";
      const continueLink = link(continueLabel, "customize", { mode: "edit", template: template.slug, design: d.id }, "studio-primary");
      body.append(continueLink, el("p", "Your saved design stays unchanged until you save your edits.", "saved-design-card__note"));
    }
    const remove = button('', async () => {
      openDeleteDesign(d, remove, async () => {
        const position = [...grid.children].indexOf(card);
        await renderSaved();
        const remaining = root.querySelectorAll('.saved-design-card__delete');
        const focusTarget = remaining[Math.min(position, remaining.length - 1)] || root.querySelector('.saved-heading a');
        focusTarget?.focus();
      });
    }, 'saved-design-card__delete');
    remove.setAttribute('aria-label', 'Delete design');
    remove.title = 'Delete ' + (d.config.name || 'saved design');
    const trash = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    trash.setAttribute('viewBox', '0 0 24 24');
    trash.setAttribute('fill', 'none');
    trash.setAttribute('stroke', 'currentColor');
    trash.setAttribute('stroke-width', '1.6');
    trash.setAttribute('stroke-linecap', 'round');
    trash.setAttribute('stroke-linejoin', 'round');
    trash.setAttribute('aria-hidden', 'true');
    trash.setAttribute('focusable', 'false');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    path.setAttribute('d', 'M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6M14 10v6');
    trash.append(path);
    remove.append(trash);
    card.append(a, remove, body);
    grid.append(card);
  }
  root.append(grid, el("p", "3D designs use calculated prices. Reference uploads are quoted separately after review.", "studio-privacy saved-design-footer"));
}
async function renderCart() {
  root.replaceChildren(crumb("Cart"), el("h1", "Your Cart."));
  const rows = await visibleCart(),
    list = el("div", undefined, "studio-cart-list");
  if (!rows.length)
    list.append(
      el("p", "Your cart is empty."),
      link("Back to Customize & Shop", "shop", {}, "studio-primary"),
    );
  for (const item of rows) {
    const card = el("article", undefined, "studio-cart-item");
    if (item.image) {
      const image = el("img");
      safeImage(image, item.image, item.name);
      card.append(image);
    } else card.append(el("span", "Preview unavailable"));
    const content = el("div");
    content.append(el("h2", item.name));
    if (item.type === "custom_design") {
      content.append(
        el(
          "p",
          (getTemplate(item.configuration?.templateId)?.name || "Unavailable template") +
            " · Size " +
            (item.configuration?.size ?? "not selected") +
            " · Qty " +
            item.quantity,
        ),
      );
      for (const s of item.selectionSnapshot ||
        (item.configuration?.selections || []).map(s => selectionLabel(s, item.configuration.templateId)))
        if (!getTemplate(item.configuration?.templateId)?.components.some(c => c.retired && (c.id === s.componentId || c.name === s.component)))
        content.append(
          el(
            "p",
            s.component +
              ": " +
              s.color +
              " / " +
              s.finish +
              (s.pattern ? " / " + s.pattern : ""),
          ),
        );
      content.append(el("p", "3D design · Calculated price"));
      for (const choice of (item.accessorySnapshot?.selections || []).filter(o => o.applicable))
        content.append(el("p", choice.label));
    } else
      content.append(
        el(
          "p",
          (item.color || item.category || "Ready-to-wear shoes") +
            (item.size ? " · Size " + item.size : "") +
            " · Qty " +
            item.quantity,
        ),
      );
    content.append(
      button(
        "Remove",
        async () => {
          await repo.removeCartItem(
            item.cartItemId || item.variantId || item.id,
          );
          await badges();
          await renderCart();
        },
        "text-button",
      ),
    );
    card.append(
      content,
      el("strong", item.pricingError ? "Review required: " + item.pricingError : peso(Math.round(item.price * 100) * item.quantity)),
    );
    list.append(card);
  }
  root.append(list);
  if (rows.length)
    root.append(
      el(
        "p",
        (rows.some((i) => i.pricingError) ? "Valid items subtotal (remove or update unavailable designs) " : "Subtotal ") +
          peso(
            rows.reduce(
              (n, i) => n + (i.pricingError ? 0 : Math.round(i.price * 100) * i.quantity),
              0,
            ),
          ),
        "studio-cart-total",
      ),
    );
  if (rows.length) {
    const checkout = el("a", "Continue to checkout", "studio-primary");
    checkout.href = new URL("views/customer/cart.php?from=storefront", siteRoot).href;
    root.append(checkout);
  }
}
if (!php) {
  document.querySelector("button.account-chip")?.addEventListener("click", () => {
    location.href = new URL("views/customer/profile.php", siteRoot).href;
  });
  document
    .querySelector('[aria-label="Notifications"]')
    ?.addEventListener("click", () => {
      let n = document.getElementById("studio-notification");
      if (!n) {
        n = el("p", "Sign in to view your order updates.");
        n.id = "studio-notification";
        n.setAttribute("role", "status");
        n.className = "studio-header-notification";
        document.querySelector(".site-header__actions").append(n);
      }
      setTimeout(() => n.remove(), 2800);
    });
}
if (host) {
  run(async () => {
    let cartError;
    try {
      await badges();
    } catch (e) {
      cartError = e.message;
    }
    const screen = host.dataset.studioPage;
    if (screen === "templates") await renderTemplates();
    else if (screen === "customize") {
      const { mountWorkspace } = await import("./workspace.js?v=checkout-attempt-1");
      await mountWorkspace(root, { url, guide, confirmChange, badges });
    }
    else if (screen === "saved") await renderSaved();
    else if (screen === "cart") await renderCart();
    if (cartError) error(cartError);
  });
  window.addEventListener("storage", () => run(badges));
}
