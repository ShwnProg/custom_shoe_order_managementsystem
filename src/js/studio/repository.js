import { resolvePatternTone } from "./appearance.js";
import { PRESENTATION_VERSION } from "./data.js";
// Future PHP API boundaries: replace async method bodies with authenticated fetch calls.
// MOCK_CUSTOMER_ID is prototype ownership only; the server must use its session user ID.
import {
  template,
  options,
  MOCK_CUSTOMER_ID,
  clone,
  colors,
  finishes,
  patterns,
} from "./data.js";
import { migrateDesign, validateDesign, validateAppearance } from "./state.js";
import { priceDesign } from "./pricing.js";
import {
  accessoryConfig,
  accessorySnapshot,
  accessoryOptions,
} from "./accessory-data.js";
const key = "soleform_custom_designs_v1",
  draftKey = "soleform_custom_workspace_v1",
  cartKey = "soleform_cart";
const uuid = () => crypto.randomUUID();
function read(key, fallback) {
  let text;
  try {
    text = localStorage.getItem(key);
  } catch {
    throw Error(
      "Your browser could not access saved designs. Check storage settings.",
    );
  }
  if (!text) return clone(fallback);
  try {
    return JSON.parse(text);
  } catch {
    throw Error(
      "Saved data could not be read. It has been preserved; clear the affected browser storage only if you want to discard it.",
    );
  }
}
function write(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch {
    throw Error(
      "Your browser could not save this change. Storage may be full or blocked.",
    );
  }
}
function all() {
  const value = read(key, []);
  if (!Array.isArray(value))
    throw Error("The saved design list is invalid and has been preserved.");
  return value;
}
export async function listTemplates() {
  return template.enabled ? [clone(template)] : [];
}
export async function getTemplateBySlug(slug) {
  return slug === template.slug ? clone(template) : null;
}
export async function getTemplateOptions(id) {
  return id === template.id ? clone([...options, ...accessoryOptions]) : [];
}
export async function listSavedDesigns() {
  return clone(all().filter((d) => d.customerId === MOCK_CUSTOMER_ID));
}
export async function getSavedDesign(id) {
  return clone(
    all().find((d) => d.id === id && d.customerId === MOCK_CUSTOMER_ID) || null,
  );
}
export async function saveDesign({ id = null, config, preview = null }) {
  const errors = validateDesign(config);
  if (errors.length) throw Error(errors.join(" "));
  const rows = all();
  const existing = id
    ? rows.find((d) => d.id === id && d.customerId === MOCK_CUSTOMER_ID)
    : null;
  if (id && !existing)
    throw Error("This saved design is no longer available to update.");
  const stamp = new Date().toISOString(),
    row = {
      id: existing?.id || uuid(),
      customerId: MOCK_CUSTOMER_ID,
      config: { ...clone(config), accessories: accessoryConfig(config) },
      pricingSnapshot: priceDesign(config),
      accessorySnapshot: accessorySnapshot(config),
      preview,
      previewPresentationVersion: PRESENTATION_VERSION,
      createdAt: existing?.createdAt || stamp,
      updatedAt: stamp,
    };
  if (existing) rows[rows.indexOf(existing)] = row;
  else rows.push(row);
  write(key, rows);
  return clone(row);
}
// Only refresh derived imagery for the same saved configuration. Do not touch
// timestamps, prices, workspace state or immutable cart/order snapshots.
export async function refreshSavedDesignPreview(id, config, preview) {
  if (validateAppearance(config).length || !preview) return false;
  const rows = all(),
    saved = rows.find((d) => d.id === id && d.customerId === MOCK_CUSTOMER_ID);
  if (
    !saved ||
    saved.previewPresentationVersion === PRESENTATION_VERSION ||
    JSON.stringify(migrateDesign(saved.config).config) !==
      JSON.stringify(config)
  )
    return false;
  saved.preview = preview;
  saved.previewPresentationVersion = PRESENTATION_VERSION;
  write(key, rows);
  return true;
}
export async function loadWorkspace() {
  const value = read(draftKey, null);
  return value?.customerId === MOCK_CUSTOMER_ID ? clone(value) : null;
}
export async function persistWorkspace(state) {
  write(draftKey, { ...clone(state), customerId: MOCK_CUSTOMER_ID });
}
export async function addDesignToCart(config, preview) {
  const errors = validateDesign(config, { forCart: true });
  if (errors.length) throw Error(errors.join(" "));
  const pricing = priceDesign(config),
    cart = read(cartKey, []);
  if (!Array.isArray(cart))
    throw Error(
      "The cart could not be read. Its saved contents have been preserved.",
    );
  const cartItemId = uuid();
  const row = {
    id: -(Date.now() + Math.floor(Math.random() * 10000)),
    cartItemId,
    type: "custom_design",
    customerId: MOCK_CUSTOMER_ID,
    name: config.name,
    category: "Custom pair",
    price: pricing.unitCentavos / 100,
    unitPriceCentavos: pricing.unitCentavos,
    quantity: config.quantity,
    stock: template.maxQuantity,
    image: preview || "",
    templateId: template.id,
    configuration: { ...clone(config), accessories: accessoryConfig(config) },
    selectionSnapshot: config.selections.map((s) => ({
      patternToneMode: s.patternToneMode,
      resolvedPatternTone: resolvePatternTone(
        colors.find(
          (c) =>
            c.id === options.find((o) => o.id === s.colorOptionId)?.colorId,
        )?.hex || "#ffffff",
        s.patternToneMode,
      ),
      pattern:
        patterns.find(
          (p) =>
            p.id ===
            options.find(
              (o) =>
                o.id === s.patternOptionId && o.componentId === s.componentId,
            )?.patternId,
        )?.name || "Solid",
      component: template.components.find((c) => c.id === s.componentId).name,
      color: colors.find(
        (c) =>
          c.id ===
          options.find(
            (o) => o.id === s.colorOptionId && o.componentId === s.componentId,
          ).colorId,
      ).name,
      finish: finishes.find(
        (f) =>
          f.id ===
          options.find(
            (o) => o.id === s.finishOptionId && o.componentId === s.componentId,
          ).finishId,
      ).name,
    })),
    pricingSnapshot: clone(pricing),
    accessorySnapshot: accessorySnapshot(config),
    createdAt: new Date().toISOString(),
    requiresBusinessReview: true,
  };
  cart.push(row);
  write(cartKey, cart);
  return clone(row);
}
export async function getCart() {
  const rows = read(cartKey, []);
  if (!Array.isArray(rows)) throw Error("Your cart could not be read.");
  let changed = false;
  for (const row of rows) {
    if (row.type !== "custom_design" || row.customerId !== MOCK_CUSTOMER_ID)
      continue;
    try {
      const config = { ...clone(row.configuration), quantity: row.quantity };
      const errors = validateDesign(config, { forCart: true });
      if (errors.length) throw Error(errors.join(" "));
      const pricing = priceDesign(config);
      if (
        JSON.stringify(row.pricingSnapshot) !== JSON.stringify(pricing) ||
        row.price !== pricing.unitCentavos / 100 ||
        row.unitPriceCentavos !== pricing.unitCentavos ||
        row.pricingError
      ) {
        row.configuration = config;
        row.price = pricing.unitCentavos / 100;
        row.unitPriceCentavos = pricing.unitCentavos;
        row.pricingSnapshot = pricing;
        delete row.pricingError;
        changed = true;
      }
    } catch (e) {
      if (row.pricingError !== e.message) {
        row.pricingError = e.message;
        changed = true;
      }
    }
  }
  if (changed) write(cartKey, rows);
  return clone(rows);
}
export async function removeCartItem(id) {
  write(
    cartKey,
    (await getCart()).filter(
      (r) => (r.cartItemId || r.variantId || r.id) !== id,
    ),
  );
}
