import { resolvePatternTone, patternSample, toneModes } from "./appearance.js";
import {
  template,
  visibleComponents,
  options,
  optionColorHex,
  colors,
  finishes,
  patterns,
  asset,
  root as siteRoot,
  clone,
} from "./data.js";
import {
  defaultDesign,
  selectOption,
  selectPatternTone,
  validateAppearance,
  validateDesign,
  migrateDesign,
} from "./state.js";
import { priceDesign, peso } from "./pricing.js";
import * as repo from "./repository.js";
import { enterWorkspace } from "./session.js";
import { createViewer } from "./viewer.js";
import { themesFor, themeSwatches, applyColorTheme, restoreThemeColors } from "./themes.js";
import {
  accessorySections,
  accessoryFields,
  availableAccessories,
  accessoryConfig,
  accessoryChoice,
  selectAccessory,
  accessorySnapshot,
} from "./accessory-data.js";
const el = (tag, text, cls) => {
  const n = document.createElement(tag);
  if (text !== undefined) n.textContent = text;
  if (cls) n.className = cls;
  return n;
};
export async function mountWorkspace(
  root,
  { url, guide, confirmChange, badges },
) {
  document.body.classList.add("studio-workspace");
  const session = await enterWorkspace(location.href);
  const sections = [...visibleComponents(template), ...accessorySections(template)];
  let config = defaultDesign(),
    savedId = null,
    baseline = JSON.stringify(config),
    active = 0,
    category = "color",
    viewer = null,
    busy = false,
    pending = null,
    leaving = false,
    materialError = false,
    viewerUnavailable = false,
    lastGoodConfig = null,
    lastFailedConfig = null,
    refinementDismissed = false;
  history.replaceState(null, "", session.href);
  config = clone(session.config);
  savedId = session.savedId;
  baseline = session.baseline;
  try {
    const migration = migrateDesign(config);
    if (!migration.needsConfirmation) {
      try {
        const previousBaseline = JSON.parse(baseline);
        const baselineMigration = migrateDesign(previousBaseline);
        if (!baselineMigration.needsConfirmation) baseline = JSON.stringify(baselineMigration.config);
      } catch {
        /* Keep an older draft baseline intact if it cannot be normalized. */
      }
    }
    config = migration.config;
    if (migration.needsConfirmation) pending = migration;
  } catch (e) {
    throw e;
  }
  const editor = el("section", undefined, "workspace-editor");
  editor.id = "studio-editor";
  const header = el("header", undefined, "workspace-bar");
  header.setAttribute("aria-label", "Design workspace");
  const toolbarRegion = el("div", undefined, "workspace-toolbar-region");
  toolbarRegion.append(header);
  const navigation = el("nav", undefined, "workspace-toolbar-nav");
  navigation.setAttribute("aria-label", "Workspace navigation");
  const logo = el("a", undefined, "workspace-toolbar-logo");
  logo.href = url("shop");
  logo.setAttribute("aria-label", "VELTRA shop home");
  const logoImage = el("img");
  logoImage.src = asset("assets/brand/veltra-logo.png");
  logoImage.alt = "VELTRA";
  logoImage.width = 2026;
  logoImage.height = 327;
  logo.append(logoImage);
  const back = el("a", "Back", "workspace-back");
  back.href = url("templates");
  const backIcon = document.createElement('i');
  backIcon.className = 'system-icon fa-solid fa-arrow-left';
  backIcon.setAttribute('aria-hidden', 'true');
  back.prepend(backIcon);
  navigation.append(logo, back);
  const meta = el("div", undefined, "workspace-meta"),
    name = el("span"),
    price = el("strong", undefined, "workspace-live-price");
  const entryIndicator = el("small", undefined, "workspace-entry-indicator");
  meta.append(name, price);
  const actions = el("div", undefined, "workspace-actions");
  const notice = el("div", undefined, "workspace-notice");
  notice.setAttribute("role", "status");
  notice.hidden = true;
  const error = el("p", undefined, "workspace-error");
  error.id = "studio-error";
  error.setAttribute("role", "alert");
  error.hidden = true;
  async function run(fn) {
    try {
      error.hidden = true;
      await fn();
    } catch (e) {
      console.error(e);
      error.replaceChildren(el("span", e.message));
      if (lastFailedConfig)
        error.append(
          button("Retry surface", () => {
            config = clone(lastFailedConfig);
            return changed();
          }),
        );
      error.hidden = false;
    }
  }
  function button(text, fn, cls = "studio-secondary") {
    const b = el("button", text, cls);
    b.type = "button";
    b.addEventListener("click", () => run(fn));
    return b;
  }
  const save = button("Save Draft", () => openSave()),
    finish = button("Review Design", () => openReview(), "studio-primary");
  save.setAttribute("aria-label", "Save Draft");
  save.replaceChildren(
    el("span", "Save Draft", "workspace-save-full"),
    el("span", "Save", "workspace-save-short"),
  );
  actions.append(save, finish);
  header.append(navigation, meta, actions);
  const stage = el("div", undefined, "workspace-stage"),
    canvas = el("div", undefined, "workspace-canvas");
  canvas.id = "studio-viewer";
  const loading = el("div", "Loading your shoe...", "workspace-loading");
  loading.setAttribute("role", "status");
  const viewControls = el("div", undefined, "workspace-view-controls"),
    viewMenu = el("details", undefined, "workspace-view-menu"),
    viewSummary = el("summary", "View");
  viewMenu.append(viewSummary);
  const viewChoices = el("div", undefined, "workspace-view-choices");
  for (const [label, key] of [
    ["Three-quarter", "default"],
    ["Outer side", "outer"],
    ["Inner side", "inner"],
    ["Front", "front"],
    ["Back", "rear"],
    ["Top", "top"],
    ["Sole", "bottom"],
  ])
    viewChoices.append(
      button(label, () => {
        viewer?.preset(key);
        viewMenu.open = false;
      }),
    );
  const autoLabel = el("label"),
    auto = el("input");
  auto.type = "checkbox";
  auto.addEventListener("change", () => viewer?.setAuto(auto.checked));
  autoLabel.append(auto, document.createTextNode(" Auto rotate"));
  viewChoices.append(autoLabel);
  viewMenu.append(viewChoices);
  const zoomIn = button("+", () => viewer?.zoom(0.85)),
    zoomOut = button("\u2212", () => viewer?.zoom(1.15)),
    resetView = button("\u21ba", () => viewer?.reset());
  zoomIn.setAttribute("aria-label", "Zoom in");
  zoomOut.setAttribute("aria-label", "Zoom out");
  resetView.setAttribute("aria-label", "Reset view");
  for (const b of [zoomOut, zoomIn, resetView])
    b.title = b.getAttribute("aria-label");
  viewControls.append(viewMenu, zoomOut, zoomIn, resetView);
  const hint = el("div", undefined, "workspace-hint");
  hint.append(
    el("span", "Drag to rotate. Tap a part to edit."),
    button("\u00d7", () => hint.remove(), "workspace-dismiss"),
  );
  hint.lastChild.setAttribute("aria-label", "Dismiss viewing tip");
  stage.append(canvas, loading, viewControls, hint);
  setTimeout(() => hint.remove(), 7000);
  const tray = el("section", undefined, "workspace-tray");
  tray.setAttribute("aria-label", "Part customization");
  const nav = el("div", undefined, "workspace-part-nav"),
    partTitle = el("div", undefined, "workspace-part-title"),
    count = el("span"),
    title = el("h1");
  partTitle.append(title, count);
  partTitle.prepend(el('span','Editing part','workspace-edit-label'));
  title.setAttribute('aria-live','polite');
  const prev = button("\u2190", () =>
      changePart((active + sections.length - 1) % sections.length),
    ),
    next = button("\u2192", () => changePart((active + 1) % sections.length));
  prev.setAttribute("aria-label", "Previous part");
  next.setAttribute("aria-label", "Next part");
  const partPicker = el("details", undefined, "workspace-part-picker"),
    partSummary = el("summary", "All Parts");
  partPicker.append(partSummary);
  const partList = el("div", undefined, "workspace-part-list");
  for (const [i, c] of sections.entries()) {
    const b = button(c.name, () => {
      partPicker.open = false;
      changePart(i);
    });
    b.dataset.partId = c.id;
    b.setAttribute("aria-label", c.name);
    b.title = c.description;
    b.append(el("small", c.description));
    partList.append(b);
  }
  partPicker.append(partList);
  let themeUndo = null;
  const themeMenu = el("details", undefined, "workspace-theme-menu");
  const themeSummary = el("summary", "Color Themes");
  const themeChoices = el("div", undefined, "workspace-theme-choices");
  themeChoices.append(el("p", "Changes all part colors. Keeps materials, patterns and size. Edit any part afterward."));
  const themeButtons = [];
  async function useTheme(id, label) {
    if (busy || pending || materialError || !viewer) return;
    const before = clone(config);
    config = applyColorTheme(config, id);
    await changed();
    themeUndo = before;
    undoTheme.disabled = false;
    themeFeedback.textContent = label + " applied.";
  }
  for (const theme of themesFor(template.id)) {
    const b = button("", () => useTheme(theme.id, theme.name), "workspace-theme-choice");
    b.dataset.themeId = theme.id;
    const swatches = el("span", undefined, "workspace-theme-swatches");
    swatches.setAttribute("aria-hidden", "true");
    for (const color of themeSwatches(theme)) {
      const swatch = el("span");
      swatch.style.backgroundColor = color.hex;
      swatch.title = color.name;
      swatches.append(swatch);
    }
    b.append(swatches, el("span", "Apply " + theme.name));
    themeButtons.push(b);
    themeChoices.append(b);
  }
  const originalTheme = button("Restore Original colors", () => useTheme("original", "Original colors"), "workspace-theme-choice");
  originalTheme.title = "Restore the supplied model's factory colors on every part. Materials and patterns stay as selected.";
  const themeFeedback = el("span", "", "workspace-theme-feedback");
  themeFeedback.setAttribute("role", "status");
  const undoTheme = button("Undo theme", async () => {
    if (!themeUndo || busy || pending || materialError) return;
    config = restoreThemeColors(config, themeUndo);
    await changed();
    themeUndo = null;
    undoTheme.disabled = true;
    themeFeedback.textContent = "Previous colors restored. Materials and patterns kept.";
  });
  undoTheme.disabled = true;
  themeButtons.push(originalTheme);
  themeChoices.append(originalTheme, undoTheme, themeFeedback);
  themeMenu.append(themeSummary, themeChoices);
  themeMenu.addEventListener("toggle", () => { if (themeMenu.open) partPicker.open = false; });
  partPicker.addEventListener("toggle", () => { if (partPicker.open) themeMenu.open = false; });
  nav.append(prev, partTitle, next);
  const partHelp = el("p", "", "workspace-part-help");
  partHelp.hidden = true;
  const tabs = el("div", undefined, "workspace-tabs");
  tabs.setAttribute("role", "tablist");
  tabs.setAttribute("aria-label", "Customization category");
  const choices = el("div", undefined, "workspace-choices"),
    status = el("span", undefined, "workspace-state");
  status.setAttribute("role", "status");
  const footer = el("div", undefined, "workspace-tray-footer"),
    breakdown = el("details", undefined, "workspace-price-breakdown");
  breakdown.append(el("summary", "Price details"));
  const priceDetails = el("div");
  breakdown.append(priceDetails);
  const moreMenu = el("div", undefined, "workspace-more-menu"),
    moreTrigger = button("More", () => setMore(menuPanel.hidden), "workspace-more-trigger"),
    menuPanel = el("div", undefined, "workspace-toolbar-menu");
  menuPanel.id = "workspace-toolbar-menu";
  menuPanel.hidden = true;
  menuPanel.setAttribute("role", "menu");
  menuPanel.setAttribute("aria-label", "More design actions");
  moreTrigger.setAttribute("aria-haspopup", "menu");
  moreTrigger.setAttribute("aria-expanded", "false");
  moreTrigger.setAttribute("aria-controls", menuPanel.id);
  const menuSave = button("Save Draft", () => openSave(), "workspace-menu-save");
  const menuPrice = button("Price details", () => {
    priceDialogContent.replaceChildren(...Array.from(priceDetails.childNodes, n => n.cloneNode(true)));
    priceDialog.showModal();
  }, "workspace-menu-price");
  const saveAsNew = button("Save as New", () => openSave({ asNew: true }), "workspace-save-as-new");
  menuPanel.append(menuSave, menuPrice, saveAsNew,
    button(
      "Reset design",
      () =>
        confirmChange(
          "Reset design?",
          "Restore this template's starting design. Your saved copy will be kept.",
          "Reset design",
          () =>
            run(async () => {
              config = defaultDesign();
              themeUndo = null;
              undoTheme.disabled = true;
              themeFeedback.textContent = "";
              pending = null;
              active = 0;
              category = "color";
              await changed();
            }),
        ),
      "text-button",
    ),
  );
  if (template.id === 102) menuPanel.append(button("Restore Original appearance", () =>
    confirmChange("Restore Original appearance?",
      "Restore the supplied model's colors, Original materials and solid patterns on all parts. Size and quantity stay as selected.",
      "Restore Original", () => run(async () => {
        if (busy || pending || materialError || !viewer) return;
        config = applyColorTheme(config, "original");
        for (const row of config.selections.filter(s => visibleComponents(template).some(c => c.id === s.componentId))) {
          row.finishOptionId = row.componentId * 1000 + 201;
          row.patternOptionId = row.componentId * 1000 + 301;
          row.patternToneMode = "auto";
        }
        themeUndo = null;
        themeFeedback.textContent = "";
        await changed();
      })), "text-button"));
  function menuItems() {
    return [...menuPanel.querySelectorAll("button")].filter(b => !b.disabled && b.getClientRects().length);
  }
  function setMore(open, restoreFocus = false) {
    menuPanel.hidden = !open;
    moreTrigger.setAttribute("aria-expanded", String(open));
    if (open) {
      breakdown.open = false;
      menuItems()[0]?.focus();
    } else if (restoreFocus) moreTrigger.focus();
  }
  for (const item of menuPanel.querySelectorAll("button")) {
    item.setAttribute("role", "menuitem");
    item.tabIndex = -1;
    // Close before the action runs, so dialog focus is preserved.
    item.addEventListener("click", () => setMore(false, true), { capture: true });
  }
  moreTrigger.addEventListener("keydown", e => {
    if (!["ArrowDown", "ArrowUp"].includes(e.key)) return;
    e.preventDefault();
    setMore(true);
    if (e.key === "ArrowUp") menuItems().at(-1)?.focus();
  });
  menuPanel.addEventListener("keydown", e => {
    if (e.key === "Tab") { setMore(false, true); return; }
    const items = menuItems(), index = items.indexOf(document.activeElement);
    if (!["ArrowDown", "ArrowUp", "Home", "End"].includes(e.key)) return;
    e.preventDefault();
    const next = e.key === "Home" ? 0 : e.key === "End" ? items.length - 1
      : (index + (e.key === "ArrowDown" ? 1 : items.length - 1)) % items.length;
    items[next]?.focus();
  });
  moreMenu.addEventListener("focusout", e => {
    if (!moreMenu.contains(e.relatedTarget)) setMore(false);
  });
  moreMenu.append(moreTrigger, menuPanel);
  footer.append(partPicker);
  if (themesFor(template.id).length) footer.append(themeMenu);
  meta.append(breakdown);
  actions.prepend(status);
  actions.append(moreMenu);
  tray.append(nav, partHelp, tabs, choices, footer);
  editor.append(toolbarRegion, notice, error, stage, tray);
  const review = el("section", undefined, "workspace-review");
  review.id = "studio-review";
  review.hidden = true;
  root.replaceChildren(editor, review);
  function dialog(label) {
    const d = el("dialog", undefined, "studio-dialog workspace-dialog"),
      h = el("h2", label);
    h.id = "workspace-dialog-" + document.querySelectorAll("dialog").length;
    d.setAttribute("aria-labelledby", h.id);
    d.append(h);
    document.body.append(d);
    return d;
  }
  const priceDialog = dialog("Price details"),
    priceDialogContent = el("div");
  priceDialog.append(priceDialogContent, button("Close", () => priceDialog.close()));
  const saveDialog = dialog("Save your design"),
    nameLabel = el("label", "Design name"),
    nameInput = el("input");
  nameInput.maxLength = 80;
  nameInput.id = "workspace-name";
  nameLabel.htmlFor = nameInput.id;
  const saveError = el("p", undefined, "workspace-error");
  saveError.setAttribute("role", "alert");
  const saveActions = el("div", undefined, "studio-dialog-actions");
  let saveAsCopy = false;
  async function saveCurrent(candidate, asNew = false) {
    const errors = validateDesign(candidate);
    if (errors.length) throw Error(errors.join(" "));
    if (!viewer || pending || materialError || busy) throw Error("Wait for the shoe preview to finish updating before saving.");
    await viewer.readyMaterials();
    const row = await repo.saveDesign({ id: asNew ? null : savedId, config: candidate, preview: viewer.capture() });
    saveAsCopy = false;
    config = row.config;
    savedId = row.id;
    baseline = JSON.stringify(config);
    const address = new URL(location.href);
    address.searchParams.set("mode", "edit");
    address.searchParams.set("design", savedId);
    history.replaceState(null, "", address);
    await persist();
    renderTray();
    if (!review.hidden) renderReview();
    status.textContent = "Saved";
  }
  const confirmSave = button(
    "Save design",
    async () => {
      confirmSave.disabled = true;
      try {
        const candidate = { ...clone(config), name: nameInput.value.trim() };
        await saveCurrent(candidate, saveAsCopy);
        saveDialog.close();
      } catch (e) {
        saveError.textContent = e.message;
      } finally {
        confirmSave.disabled = false;
      }
    },
    "studio-primary",
  );
  saveActions.append(
    button("Cancel", () => saveDialog.close()),
    confirmSave,
  );
  saveDialog.append(
    nameLabel,
    nameInput,
    el(
      "p",
      document.body.dataset.studioCsrf ? "Saved to your account. You can choose a size later." : "Saved in this browser. You can choose a size later.",
      "studio-privacy",
    ),
    saveError,
    saveActions,
  );
  const dirty = () => !pending && JSON.stringify(config) !== baseline;
  async function persist() {
    if (pending) return;
    await repo.persistWorkspace({
      sessionId: session.sessionId,
      savedId,
      config,
      baseline,
      requestDetails: session.requestDetails || {},
      legacyCartKey: session.legacyCartKey,
      ...(session.revisionRequestId ? {revisionRequestId:session.revisionRequestId,revisionVersion:session.revisionVersion,revisionSubmissionKey:session.revisionSubmissionKey,revisionNotes:session.revisionNotes||''} : {}),
      updatedAt: new Date().toISOString(),
    });
  }
  function openSave({ asNew = false } = {}) {
    if (!viewer || pending || materialError || busy) return;
    saveAsCopy = asNew;
    saveDialog.querySelector("h2").textContent = asNew ? "Save as New" : "Save your design";
    nameInput.value = config.name;
    saveError.textContent = "";
    saveDialog.showModal();
    nameInput.focus();
  }
  function updateNotice() {
    notice.replaceChildren();
    notice.hidden = true;
    if (pending) {
      notice.hidden = false;
      notice.append(
        el(
          "span",
          pending.kind === "upper-layout"
            ? "The upper now has separate side panels and toe box controls. Their selections are carried over; the upper rim now follows the collar and eyelet backing follows the lace facing. Review the update before saving. Upper upgrades are charged once. Your saved copy is kept."
            : pending.kind === "appearance"
            ? "This design has updated surface rendering and contrast settings. Review the update before saving. Its saved copy is kept."
            : "This saved design uses the original three-part model. Update it to edit 11 individual parts. Its saved copy stays unchanged until you save.",
        ),
        button("Update design", () => {
          pending = null;
          return changed();
        }),
      );
    } else {
      const errors = validateAppearance(config);
      if (errors.length) {
        notice.hidden = false;
        notice.append(
          el(
            "span",
            errors.join(" ") +
              " The shoe shows available choices; replace unavailable selections before saving.",
          ),
        );
      } else if (!refinementDismissed && config.selections.some(s => template.components.some(c => c.id === s.componentId && c.retired))) {
        notice.hidden = false;
        notice.append(el("span", "Street now has a cleaner design without the strap, buckle or heel badge. Your remaining choices are kept; the current estimate excludes removed details."),
          button("Dismiss", () => { refinementDismissed = true; updateNotice(); }));
      }
    }
  }
  function labelFor(o) {
    return (
      o?.label ||
      (o?.kind === "color"
        ? colors.find((c) => c.id === o.colorId)?.name
        : o?.kind === "finish"
          ? finishes.find((f) => f.id === o.finishId)?.name
          : patterns.find((p) => p.id === o?.patternId)?.name) ||
      "Unavailable"
    );
  }
  function renderTray() {
    for (const b of themeButtons) b.disabled = !viewer || !!pending || busy || materialError;
    undoTheme.disabled = !themeUndo || !viewer || !!pending || busy || materialError;
    const c = sections[active],
      row = config.selections?.find((s) => s.componentId === c.id);
    count.textContent = active + 1 + " / " + sections.length;
    title.textContent = c.name;
    partHelp.hidden = !template.presentation?.focusVisibleParts;
    partHelp.textContent = (c.showDescription || c.sourceMeshes?.length > 1 || /\b(together|continuous)\b/.test(c.description || "")) ? c.description : "";
    name.replaceChildren(document.createTextNode(template.name), entryIndicator);
    entryIndicator.textContent = savedId ? "Editing saved design" : "New design";
    saveAsNew.hidden = !savedId;
    name.title = config.name;
    partList
      .querySelectorAll("button")
      .forEach((b) =>
        b.setAttribute(
          "aria-pressed",
          String(Number(b.dataset.partId) === c.id),
        ),
      );
    if (c.accessory) {
      renderAccessorySection(c);
      renderPriceAndStatus();
      return;
    }
    const categories = [
      ["color", "Color", "colorOptionId"],
      ["finish", "Material", "finishOptionId"],
      ["pattern", "Pattern", "patternOptionId"],
    ].filter(
      ([kind]) =>
        options.filter(
          (o) => o.componentId === c.id && o.kind === kind && o.enabled,
        ).length > (kind === "pattern" ? 1 : 0),
    );
    if (!categories.some(([kind]) => kind === category)) category = "color";
    tabs.replaceChildren();
    for (const [kind, label] of categories) {
      const tab = button(
        label,
        () => {
          category = kind;
          renderTray();
          tabs.querySelector('[data-category="' + kind + '"]')?.focus();
        },
        "workspace-tab",
      );
      tab.dataset.category = kind;
      tab.id = "category-" + kind;
      tab.setAttribute("role", "tab");
      tab.setAttribute("aria-selected", String(category === kind));
      tab.setAttribute("aria-controls", "workspace-options");
      tab.tabIndex = category === kind ? 0 : -1;
      tab.addEventListener("keydown", (e) => {
        if (!["ArrowLeft", "ArrowRight", "Home", "End"].includes(e.key)) return;
        e.preventDefault();
        let i = categories.findIndex(([k]) => k === category);
        i =
          e.key === "Home"
            ? 0
            : e.key === "End"
              ? categories.length - 1
              : (i + (e.key === "ArrowRight" ? 1 : categories.length - 1)) %
                categories.length;
        category = categories[i][0];
        renderTray();
        tabs.querySelector('[data-category="' + category + '"]').focus();
      });
      tabs.append(tab);
    }
    const [kind, heading, key] = categories.find(([kind]) => kind === category);
    const available = options.filter(
      (o) =>
        o.componentId === c.id &&
        o.kind === kind &&
        o.enabled &&
          (o.selectable !== false || o.id === row?.[key]) &&
        (!o.legacyOnly || o.id === row?.[key]),
    );
    const selectedOption = options.find(
        (o) => o.id === row?.[key] && o.componentId === c.id,
      ),
      group = el(
        "fieldset",
        undefined,
        "workspace-option-group workspace-" + kind,
      ),
      legend = el("legend", heading),
      list = el("div", undefined, "workspace-option-list");
    choices.id = "workspace-options";
    choices.setAttribute("role", "tabpanel");
    choices.setAttribute("aria-labelledby", "category-" + kind);
    group.disabled = !!pending;
    group.append(legend, list);
    choices.replaceChildren(group);
    for (const [i, o] of available.entries()) {
      const label = labelFor(o),
        selected = row?.[key] === o.id,
        b = button(
          kind === "color" ? "" : label,
          async () => {
            config = selectOption(config, c.id, kind, o.id);
            await changed();
            if (
              config.selections.find((s) => s.componentId === c.id)?.[key] ===
              o.id
            )
              choices.querySelector('[data-option-id="' + o.id + '"]')?.focus();
          },
          "workspace-option",
        );
      b.dataset.optionId = o.id;
      b.dataset.kind = kind;
      let optionPrice = o.surchargeCentavos ? "+" + peso(o.surchargeCentavos) : "Included";
      if (c.pricingGroup && config.upperLayoutVersion === 2 && kind !== "color") {
        try {
          const delta = priceDesign(selectOption(config,c.id,kind,o.id)).unitCentavos - priceDesign(config).unitCentavos;
          optionPrice = selected ? "Selected" : delta === 0 ? "Included in upper" : (delta > 0 ? "+" : "−") + peso(Math.abs(delta)) + " / pair";
        } catch { /* Invalid older choices remain visible for explicit replacement. */ }
      }
      b.setAttribute(
        "aria-label",
        c.pricingGroup && config.upperLayoutVersion === 2 && kind !== "color" ? label + " · " + optionPrice : label + (o.surchargeCentavos ? " +" + peso(o.surchargeCentavos) : ""),
      );
      b.title = b.getAttribute("aria-label");
      b.setAttribute("aria-pressed", String(selected));
      if (kind === "color") {
        const hex = o.hex || colors.find((x) => x.id === o.colorId).hex;
        b.style.setProperty("--swatch", hex);
        const rgb = hex.match(/[a-f0-9]{2}/gi).map((v) => parseInt(v, 16));
        b.style.color =
          rgb[0] * 0.299 + rgb[1] * 0.587 + rgb[2] * 0.114 > 150
            ? "#191919"
            : "#ffffff";
        b.append(el("span", selected ? "\u2713" : "", "workspace-color-check"));
        b.tabIndex = selected || (!selectedOption && i === 0) ? 0 : -1;
        b.addEventListener("keydown", (e) => {
          if (
            ![
              "ArrowLeft",
              "ArrowRight",
              "ArrowUp",
              "ArrowDown",
              "Home",
              "End",
            ].includes(e.key)
          )
            return;
          e.preventDefault();
          const index =
            e.key === "Home"
              ? 0
              : e.key === "End"
                ? available.length - 1
                : (i +
                    (e.key === "ArrowRight" || e.key === "ArrowDown"
                      ? 1
                      : available.length - 1)) %
                  available.length;
          run(async () => {
            config = selectOption(config, c.id, kind, available[index].id);
            await changed();
            choices
              .querySelector('[data-option-id="' + available[index].id + '"]')
              ?.focus();
          });
        });
      } else {
        const sample = el(
          "span",
          undefined,
          "workspace-sample " +
            (kind === "finish"
              ? "sample-" + finishes.find((f) => f.id === o.finishId).mode
              : "sample-" + patterns.find((p) => p.id === o.patternId).key),
        );
        sample.setAttribute("aria-hidden", "true");
        const thumb = el("img");
        thumb.alt = "";
        const selectedColor =
          colors.find(
            (c) =>
              c.id === options.find((o) => o.id === row.colorOptionId)?.colorId,
          ) || colors[0];
        if (kind === "pattern")
          thumb.src = patternSample(
            patterns.find((p) => p.id === o.patternId).key,
            optionColorHex(row.colorOptionId),
            row.patternToneMode,
          );
        else
          thumb.src = asset(
            "assets/materials/surface-v2/sample-" +
              finishes.find((f) => f.id === o.finishId).mode +
              ".png",
          );
        sample.append(thumb);
        b.prepend(sample);
        b.append(
          el(
            "small",
            optionPrice,
          ),
        );
      }
      list.append(b);
    }
    group.append(el("p", labelFor(selectedOption), "workspace-selected-name"));
    if (kind === "pattern" && selectedOption?.patternId !== 2401) {
      const toneGroup = el("div", undefined, "workspace-pattern-tones");
      toneGroup.setAttribute("role", "group");
      toneGroup.setAttribute("aria-label", "Pattern tone");
      const hex = optionColorHex(row.colorOptionId);
      for (const mode of toneModes) {
        const b = button(
          mode[0].toUpperCase() + mode.slice(1),
          async () => {
            config = selectPatternTone(config, c.id, mode);
            await changed();
            choices.querySelector('[data-tone="' + mode + '"]')?.focus();
          },
          "workspace-tone",
        );
        b.dataset.tone = mode;
        b.setAttribute("aria-label", "Pattern tone " + mode);
        b.setAttribute("aria-pressed", String(row.patternToneMode === mode));
        b.title =
          mode === "auto" ? "Auto: " + resolvePatternTone(hex, mode) : mode;
        toneGroup.append(b);
      }
      group.append(toneGroup);
    }
    renderPriceAndStatus();
  }
  function renderAccessorySection(section) {
    const value = accessoryConfig(config);
    const categories =
      section.accessory === "tongue"
        ? [
            ["logo", "Logo"],
            ...(value.tongueLogoId === 3100 ? [] : [["label", "Logo Color"]]),
          ]
        : [
            ["charm", "Design"],
            ...(value.charmDesignId === 3300 ? [] : [["metal", "Finish"]]),
          ];
    if (!categories.some(([kind]) => kind === category))
      category = categories[0][0];
    tabs.replaceChildren();
    for (const [i, [kind, label]] of categories.entries()) {
      const tab = button(
        label,
        () => {
          category = kind;
          renderTray();
          tabs.querySelector('[data-category="' + kind + '"]').focus();
        },
        "workspace-tab",
      );
      tab.dataset.category = kind;
      tab.id = "category-" + kind;
      tab.setAttribute("role", "tab");
      tab.setAttribute("aria-controls", "workspace-options");
      tab.setAttribute("aria-selected", String(category === kind));
      tab.tabIndex = category === kind ? 0 : -1;
      tab.addEventListener("keydown", (e) => {
        if (!["ArrowLeft", "ArrowRight", "Home", "End"].includes(e.key)) return;
        e.preventDefault();
        const next =
          e.key === "Home"
            ? 0
            : e.key === "End"
              ? categories.length - 1
              : (i + (e.key === "ArrowRight" ? 1 : categories.length - 1)) %
                categories.length;
        category = categories[next][0];
        renderTray();
        tabs.querySelector('[data-category="' + category + '"]').focus();
      });
      tabs.append(tab);
    }
    const kind = category,
      field = accessoryFields[kind],
      available = availableAccessories(kind, template.id).filter(
        o => o.id !== 3100 || template.attachments.logoOnly || value.tongueLogoId === 3100,
      );
    const group = el(
        "fieldset",
        undefined,
        "workspace-option-group workspace-accessories" +
          (kind === "label" ? " workspace-color" : ""),
      ),
      list = el("div", undefined, "workspace-option-list");
    group.disabled = !!pending;
    group.append(el("legend", categories.find(([k]) => k === kind)[1]), list);
    choices.id = "workspace-options";
    choices.setAttribute("role", "tabpanel");
    choices.setAttribute("aria-labelledby", "category-" + kind);
    choices.replaceChildren(group);
    for (const o of available) {
      const selected = value[field] === o.id;
      const b = button(
        "",
        async () => {
          config = selectAccessory(config, kind, o.id);
          await changed();
          choices.querySelector('[data-accessory-id="' + o.id + '"]').focus();
        },
        "workspace-option" +
          (kind === "label" ? "" : " workspace-accessory-option"),
      );
      b.dataset.accessoryId = o.id;
      b.setAttribute("aria-label", o.name);
      b.title = o.name;
      b.setAttribute("aria-pressed", String(selected));
      if (kind === "label") {
        b.style.setProperty("--swatch", o.key === "white" ? "#fff" : "#191919");
        b.style.color = o.key === "white" ? "#191919" : "#fff";
        const check = el(
          "span",
          selected ? "\u2713" : "",
          "workspace-color-check",
        );
        check.setAttribute("aria-hidden", "true");
        b.append(check);
      } else {
        const preview = el("span", undefined, "workspace-accessory-preview");
        preview.setAttribute("aria-hidden", "true");
        if (kind === "metal") {
          const sample = el(
            "span",
            undefined,
            "workspace-metal-sample workspace-metal-" + o.key,
          );
          preview.append(sample);
        } else if ((kind === "charm" && o.key === "none") || (o.id === 3100 && template.attachments.logoOnly)) {
          preview.append(el("span", "\u2014", "workspace-no-charm"));
        } else {
          const img = el("img");
          img.alt = "";
          img.width = 52;
          img.height = 52;
          img.src =
            kind === "logo" && o.asset
              ? o.asset
              : asset(
                  "assets/accessories/" +
                    (kind === "logo"
                      ? "original"
                      : "charm-" +
                        o.key +
                        "-" +
                        accessoryChoice("metal", value.charmFinishId, template.id).key) +
                    ".png",
                );
          if (kind === "logo") preview.classList.add("workspace-logo-preview");
          preview.append(img);
        }
        const shortName =
          {
            3100: template.attachments.logoOnly ? "No logo" : "Original",
            3101: "Icon",
            3102: "Full Logo",
            3302: "Lace Bar",
            3401: "Silver",
            3402: "Black",
          }[o.id] || o.name;
        b.append(preview, el("span", shortName, "workspace-accessory-name"));
      }
      list.append(b);
    }
    const selected = accessoryChoice(kind, value[field], template.id);
    const summary = el(
      "p",
      selected.name +
        (selected.surchargeCentavos
          ? " \u00b7 +" + peso(selected.surchargeCentavos) + " / pair"
          : selected.id === 3100 && template.attachments.logoOnly ? "" : " \u00b7 Included"),
      "workspace-selected-name",
    );
    if (section.accessory === "charm")
      summary.append(
        el("span", "One matching charm per shoe.", "workspace-accessory-note"),
      );
    group.append(summary);
  }
  function renderPriceAndStatus() {
    try {
      const p = priceDesign(busy && lastGoodConfig ? lastGoodConfig : config);
      price.textContent = peso(p.unitCentavos);
      priceDetails.replaceChildren(
        el("p", "Base pair " + peso(p.baseCentavos)),
        ...p.upgrades.map((x) => el("p", x.label + " +" + peso(x.centavos))),
        el("strong", "Per pair " + peso(p.unitCentavos)),
      );
    } catch {
      price.textContent = "Complete your choices";
      priceDetails.replaceChildren(
        el("p", "Choose replacements for unavailable options."),
      );
    }
    price.setAttribute('aria-label','Calculated price per pair: '+price.textContent);
    price.title='Calculated price per pair. Size, quantity and delivery are confirmed at checkout.';
    status.textContent = busy
      ? "Updating your pair..."
      : pending ? "Review update" : dirty()
        ? "Unsaved changes"
        : savedId
          ? "Saved"
          : "Not saved";
    status.dataset.saveState=busy||pending?'updating':dirty()?'unsaved':savedId?'saved':'new';
    status.title=dirty()?'Save Draft to keep an editable copy of these changes.':'Review Design checks your choices before checkout.';
    saveAsNew.disabled = menuSave.disabled = save.disabled = finish.disabled =
      !viewer ||
      !!pending ||
      busy ||
      materialError ||
      !!validateAppearance(config).length;
    updateNotice();
  }
  async function changed() {
    await apply(true);
  }
  let applyNumber = 0;
  async function apply(persistChange = false) {
    if (!viewer) return;
    const current = ++applyNumber,
      candidate = clone(config);
    busy = true;
    materialError = false;
    lastFailedConfig = null;
    renderTray();
    try {
      const result = await viewer.apply(candidate);
      if (current !== applyNumber || result?.applied === false) return;
      lastGoodConfig = clone(candidate);
      config = candidate;
      busy = false;
      renderTray();
    } catch (e) {
      if (current !== applyNumber) return;
      lastFailedConfig = candidate;
      if (lastGoodConfig) {
        config = clone(lastGoodConfig);
        materialError = viewerUnavailable;
      } else materialError = true;
      throw Error(
        e.message +
          (lastGoodConfig
            ? " Your previous working appearance and price are kept."
            : ""),
      );
    } finally {
      if (current === applyNumber) {
        busy = false;
        renderTray();
      }
    }
    if (persistChange && current === applyNumber) await persist();
  }
  function changePart(i, fromPointer = false) {
    if (i < 0 || i >= sections.length) return;
    if (template.presentation?.focusVisibleParts && i === active) {
      viewer?.focusPart(sections[i].id, {fromPointer});
      return;
    }
    active = i;
    category = "color";
    renderTray();
    viewer?.focusPart(sections[i].id, { fromPointer });
  }
  async function loadViewer() {
    viewerUnavailable = false;
    loading.hidden = false;
    loading.replaceChildren(el("span", "Loading your shoe..."));
    viewer?.dispose();
    viewer = null;
    renderTray();
    try {
      viewer = await createViewer(canvas, template, {
        onPartSelect: (id) =>
          changePart(sections.findIndex((c) => c.id === id), true),
        onAutoChange: (value) => (auto.checked = value),
        onError: (message) => {
          viewerUnavailable = true;
          materialError = true;
          loading.hidden = false;
          loading.replaceChildren(
            el("p", message),
            button("Retry 3D view", loadViewer),
          );
          renderTray();
        },
      });
      await apply();
      loading.hidden = true;
      if (
        savedId &&
        !pending &&
        JSON.stringify(config) === baseline &&
        !validateAppearance(config).length
      )
        await run(() =>
          repo.refreshSavedDesignPreview(savedId, config, viewer.capture()),
        );
    } catch (e) {
      materialError = true;
      loading.replaceChildren(
        el("p", e.message),
        button("Retry 3D view", loadViewer),
      );
      renderTray();
    }
  }
  function openReview() {
    if (!viewer || busy || pending || materialError) return;
    const errors = validateDesign(config);
    if (errors.length) throw Error(errors.join(" "));
    editor.hidden = true;
    review.hidden = false;
    renderReview();
    const heading = review.querySelector("h1");
    heading.tabIndex = -1;
    heading.focus({ preventScroll: true });
    window.scrollTo(0, 0);
  }
  function renderReview() {
    const focusedId = review.contains(document.activeElement)
      ? document.activeElement.id
      : null;
    const reviewHeader = el("div", undefined, "workspace-review-header");
    reviewHeader.append(
      button("Back to edit", () => {
        review.hidden = true;
        editor.hidden = false;
        renderPriceAndStatus();
        window.scrollTo(0, 0);
      }),
      el("h1", "Review your design"),
    );
    const image = el("img");
    image.src = viewer.capture();
    image.alt = config.name + " custom shoe preview";
    image.className = "workspace-review-image";
    const info = el("div", undefined, "workspace-review-info"),
      reviewError = el("p", undefined, "workspace-error");
    reviewError.id = "review-error";
    reviewError.setAttribute("role", "alert");
    const designLabel = el("label", "Design name"),
      designName = el("input");
    designName.id = "review-name";
    designLabel.htmlFor = designName.id;
    designName.value = config.name;
    designName.maxLength = 80;
    designName.addEventListener("change", () =>
      run(async () => {
        config.name = designName.value.trim();
        await persist();
      }),
    );
    const designCard = el("section", undefined, "workspace-review-card");
    designCard.append(el("h2", "Your pair"));
    const nameField = el("div", undefined, "workspace-review-field");
    nameField.append(designLabel, designName);
    const sizeHead = el("div", undefined, "workspace-size-header");
    const sizeTitle = el("h3", "Size");sizeTitle.id="review-size-title";
    sizeHead.append(
      sizeTitle,
      button("Size guide", () => guide.showModal(), "text-button"),
    );
    const sizes = el("div", undefined, "workspace-sizes");
    sizes.setAttribute("role", "group");sizes.setAttribute("aria-labelledby", sizeTitle.id);
    const selectedSizeRow = config.size !== null
      ? template.sizes.find((row) => row.value === config.size) || null
      : null;
    const selectedSizeStock = template.stockTracked && selectedSizeRow
      ? Number(selectedSizeRow.stock ?? 0)
      : null;
    if (selectedSizeStock !== null && selectedSizeStock > 0 && config.quantity > selectedSizeStock) {
      config.quantity = selectedSizeStock;
    }
    for (const s of template.sizes) {
      const hasStock = !template.stockTracked || Number(s.stock ?? 0) > 0;
      const available = Boolean(s.enabled) && hasStock;
      const b = button(s.value, async () => {
        config.size = s.value;
        if (template.stockTracked && Number(s.stock ?? 0) > 0 && config.quantity > Number(s.stock)) {
          config.quantity = Number(s.stock);
        }
        await persist();
        renderReview();
      });
      b.id = "review-size-" + s.value;
      b.disabled = !available;
      b.setAttribute(
        "aria-label",
        "Size " + s.value + (available ? (template.stockTracked ? ", " + s.stock + " available" : "") : " out of stock"),
      );
      b.setAttribute("aria-pressed", String(config.size === s.value));
      sizes.append(b);
    }
    let sizeStockNote = null;
    if (template.stockTracked) {
      sizeStockNote = el("p", "", "workspace-size-stock");
      sizeStockNote.setAttribute("aria-live", "polite");
      if ((template.totalStock ?? 0) <= 0) {
        sizeStockNote.textContent = "This template is currently out of stock.";
        sizeStockNote.classList.add("is-empty");
      } else if (config.size === null) {
        sizeStockNote.textContent = "Select a size to see available stock. Crossed-out sizes are out of stock.";
      } else if (selectedSizeStock <= 0) {
        sizeStockNote.textContent = "Size " + config.size + " is currently out of stock. Choose another available size.";
        sizeStockNote.classList.add("is-empty");
      } else if (selectedSizeStock <= 5) {
        sizeStockNote.textContent = "Only " + selectedSizeStock + (selectedSizeStock === 1 ? " pair" : " pairs") + " left in Size " + config.size + ".";
        sizeStockNote.classList.add("is-low");
      } else {
        sizeStockNote.textContent = selectedSizeStock + " pairs available in Size " + config.size + ".";
        sizeStockNote.classList.add("is-ok");
      }
    }
    const qtyLabel = el("label", "Quantity"),
      qty = el("select");
    qty.id = "review-quantity";
    qtyLabel.htmlFor = qty.id;
    const maxQty = selectedSizeStock !== null
      ? Math.min(template.maxQuantity, Math.max(1, selectedSizeStock))
      : template.maxQuantity;
    for (let i = 1; i <= maxQty; i++) {
      const o = el("option", i);
      o.value = i;
      qty.append(o);
    }
    qty.value = String(Math.min(config.quantity, maxQty));
    qty.disabled = template.stockTracked && ((template.totalStock ?? 0) <= 0 || (selectedSizeStock !== null && selectedSizeStock <= 0));
    qty.addEventListener("change", () =>
      run(async () => {
        config.quantity = Number(qty.value);
        await persist();
        renderReview();
      }),
    );
    const qtyField=el("div",undefined,"workspace-review-field");qtyField.append(qtyLabel,qty);
    designCard.append(nameField,sizeHead,sizes);
    if (sizeStockNote) designCard.append(sizeStockNote);
    designCard.append(qtyField);
    const p = priceDesign(config),
      bill = el("section", undefined, "workspace-review-card workspace-review-bill");
    bill.append(el("h2","Price summary"));
    const priceLines=el("dl",undefined,"workspace-price-lines");
    for(const [label,amount] of [["Base pair",peso(p.baseCentavos)],...p.upgrades.map(x=>[x.label,"+"+peso(x.centavos)])]){
      const row=el("div");row.append(el("dt",label),el("dd",amount));priceLines.append(row);
    }
    const total=el("div",undefined,"workspace-review-total");
    total.append(el("span","Design subtotal"),el("strong",peso(p.lineCentavos)));
    bill.append(priceLines,total,el("small",peso(p.unitCentavos)+" per pair \u00d7 "+config.quantity));
    const revisionNotes = el('textarea');revisionNotes.id='revision-notes';revisionNotes.maxLength=1500;revisionNotes.value=session.revisionNotes||'';
    revisionNotes.addEventListener('input',()=>{session.revisionNotes=revisionNotes.value;run(persist);});
    const contactFields = el('section', undefined, 'workspace-review-card workspace-request-fields');
    contactFields.append(el('h2','Delivery details'),el('p','Delivery fee is calculated at checkout.','workspace-review-help'));
    session.requestDetails ||= {};
    const details = session.requestDetails;
    function requestField(labelText, name, initial = '', type = 'text') {
      const multiline=['delivery_address','notes'].includes(name);
      const label = el('label', labelText), field = el(multiline?'textarea':'input');
      field.id = 'request-' + name; field.name = name;if(multiline)field.rows=name==='notes'?3:2;else field.type = type;
      field.value = details[name] ?? initial; field.maxLength = name === 'notes' ? 1500 : name === 'delivery_address' ? 400 : name === 'contact_name' ? 120 : 32;
      label.htmlFor = field.id;
      field.autocomplete = name === 'contact_name' ? 'name' : name === 'contact_phone' ? 'tel' : name === 'delivery_address' ? 'street-address' : 'off';
      field.addEventListener('input', () => { details[name] = field.value; run(persist); });
      const wrapper=el('div',undefined,'workspace-review-field');wrapper.append(label,field);
      contactFields.append(wrapper); return field;
    }
    requestField('Full contact name', 'contact_name', document.body.dataset.contactName || '');
    requestField('Contact number', 'contact_phone', document.body.dataset.contactPhone || '', 'tel');
    const method = el('input');method.type='hidden';method.name='fulfillment';method.value='delivery';
    details.fulfillment='delivery';contactFields.append(method);
    requestField('Delivery address', 'delivery_address');
    requestField('Design notes (optional)', 'notes');
    const add = button(
      session.revisionRequestId ? "Submit revised design" : "Continue to checkout",
      async () => {
        add.disabled = true;
        try {
          config.name = designName.value.trim();
          const errors = validateDesign(config, { forCart: true });
          if (errors.length) throw Error(errors.join(" "));
          await viewer.readyMaterials();
          if(session.revisionRequestId){
            const response=await fetch(new URL('../../../controllers/design_revision.php',import.meta.url),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({request:session.revisionRequestId,version:session.revisionVersion,submission_key:session.revisionSubmissionKey,csrf_token:document.body.dataset.studioCsrf,config,preview:viewer.capture(),notes:revisionNotes.value})});
            const result=await response.json();if(!response.ok)throw Error(result.error);await repo.discardWorkspace(session.sessionId);navigateAway(new URL(result.redirect,siteRoot).href);return;
          }
          const submissionKey = crypto.randomUUID().replaceAll('-', '');
          for(const field of contactFields.querySelectorAll('input,textarea')) details[field.name]=field.value;
          details.fulfillment=method.value;
          await persist();
          const response=await fetch(new URL('../../../controllers/studio_request.php',import.meta.url), {
            method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},
            body:JSON.stringify({...details,config,preview:viewer.capture(),submission_key:submissionKey,csrf_token:document.body.dataset.studioCsrf || document.body.dataset.requestCsrf}),
            signal:AbortSignal.timeout(30000)
          });
          const result=await response.json();
          if(!response.ok || !result.success)throw Error(result.message || 'Your request could not be submitted.');
          // Keep the working design until checkout creates an order successfully.
          navigateAway(new URL(result.redirect,siteRoot).href);
        } catch (e) {
          reviewError.textContent = e.message;
          add.disabled = false;
        }
      },
      "studio-primary",
    );
    const actions=el("div",undefined,"workspace-review-actions");
    actions.append(reviewError,add,button("Save draft", () => {
        config.name = designName.value.trim();
        openSave();
      },"workspace-review-save"),
      el(
        "p",
        "Your selected options determine the price. Confirm delivery and payment at checkout.",
        "studio-privacy",
      ),
    );
    info.append(designCard,bill,...(session.revisionRequestId?[]:[contactFields]));
    if(session.revisionRequestId){const label=el('label','Explain your revision');label.htmlFor='revision-notes';const revisionCard=el('section',undefined,'workspace-review-card workspace-review-field');revisionCard.append(label,revisionNotes);info.append(revisionCard);qty.disabled=true;}
    info.append(actions);
    const selected = el("details", undefined, "workspace-selection-summary");
    selected.append(el("summary", "All selected parts"));
    for (const c of visibleComponents(template)) {
      const s = config.selections.find((s) => s.componentId === c.id);
      selected.append(
        el(
          "p",
          c.name +
            ": " +
            [s.colorOptionId, s.finishOptionId, s.patternOptionId]
              .map((id) => labelFor(options.find((o) => o.id === id)))
              .join(" / ") +
            (options.find((o) => o.id === s.patternOptionId)?.patternId !== 2401
              ? " / " + s.patternToneMode + " tone"
              : ""),
        ),
      );
    }
    for (const choice of accessorySnapshot(config).selections.filter(
      (o) => o.applicable,
    ))
      selected.append(
        el(
          "p",
          (choice.kind === "logo"
            ? accessorySections(template)[0].name
            : choice.kind === "label"
              ? "Logo Color"
              : choice.kind === "charm"
                ? "Charms"
                : "Charm finish") +
            ": " +
            choice.label,
        ),
      );
    const grid = el("div", undefined, "workspace-review-grid");
    const preview=el("div",undefined,"workspace-review-preview");
    preview.append(image,selected);
    grid.append(preview, info);
    review.replaceChildren(reviewHeader, grid);
    if (focusedId)
      review
        .querySelector("#" + CSS.escape(focusedId))
        ?.focus({ preventScroll: true });
  }
  const leaveDialog = dialog("Leave this design?"),
    leaveError = el("p", undefined, "workspace-error"),
    leaveActions = el("div", undefined, "studio-dialog-actions");
  leaveError.setAttribute("role", "alert");
  let leaveDestination = null;
  function navigateAway(destination) {
    leaving = true;
    location.assign(destination);
  }
  const saveAndLeave = button("Save and Leave", async () => {
    saveAndLeave.disabled = true;
    discardAndLeave.disabled = true;
    try {
      // Use the current review name, even if its change event has not fired.
      const candidate = clone(config);
      if (!review.hidden) candidate.name = review.querySelector("#review-name")?.value.trim() || "";
      await saveCurrent(candidate);
      if (!leaveDialog.open) return;
      await repo.discardWorkspace(session.sessionId);
      navigateAway(leaveDestination);
    } catch (e) {
      leaveError.textContent = "Could not save your design. " + e.message;
    } finally {
      saveAndLeave.disabled = false;
      discardAndLeave.disabled = false;
    }
  }, "studio-primary");
  const discardAndLeave = button("Discard Changes", async () => {
    try {
      await repo.discardWorkspace(session.sessionId);
      navigateAway(leaveDestination);
    } catch (e) { leaveError.textContent = e.message; }
  });
  leaveActions.append(saveAndLeave, discardAndLeave, button("Keep Editing", () => leaveDialog.close()));
  leaveDialog.append(el("p", "You have unsaved changes. Save your design before leaving."), leaveError, leaveActions);
  root.addEventListener("click", e => {
    const a = e.target.closest("a[href]");
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ||
        a.target === "_blank" || a.hasAttribute("download")) return;
    if (!dirty()) return;
    e.preventDefault();
    leaveDestination = a.href;
    leaveError.textContent = "";
    leaveDialog.showModal();
  });
  window.addEventListener("beforeunload", (e) => {
    if (dirty() && !leaving) {
      e.preventDefault();
      e.returnValue = "";
    }
  });
  document.addEventListener("click", (e) => {
    if (!partPicker.contains(e.target)) partPicker.open = false;
    if (!viewMenu.contains(e.target)) viewMenu.open = false;
    if (!moreMenu.contains(e.target)) setMore(false);
    if (!breakdown.contains(e.target)) breakdown.open = false;
  });
  document.addEventListener("keydown", e => {
    if (e.key !== "Escape") return;
      if (themeMenu.open) { e.preventDefault(); themeMenu.open = false; themeSummary.focus(); }
    if (!menuPanel.hidden) { e.preventDefault(); setMore(false, true); }
    if (breakdown.open) { breakdown.open = false; breakdown.querySelector("summary").focus(); }
  });
  renderTray();
  await loadViewer();
}
