import { resolvePatternTone } from "./appearance.js";
import { presentationVersion } from "./data.js";
// Guests keep device-local designs; authenticated views use the owning PHP session.
import {
  root,
  templates,
  getTemplate,
  visibleComponents,
  options,
  optionColorHex,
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
const customerId = globalThis.document?.body?.dataset.studioCustomerId || MOCK_CUSTOMER_ID;
const csrf = globalThis.document?.body?.dataset.studioCsrf;
async function savedApi({ id, body } = {}) {
  const url = new URL("controllers/studio_designs.php", root);
  if (id) url.searchParams.set("id", id);
  const response = await fetch(url, body ? {
    method: "POST", headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
    credentials: "same-origin", body: JSON.stringify(body),
  } : { credentials: "same-origin" });
  const result = await response.json();
  if (response.status === 404 && !body) return { design: null };
  if (!response.ok) throw Error(result.error || "Saved designs could not be loaded. Your working draft is kept.");
  return result;
}
const sessionPrefix = `veltra_workspace_v2:${encodeURIComponent(customerId)}:`;
const sessionKey = id => {
  if (!/^[a-zA-Z0-9-]{1,80}$/.test(id)) throw Error("This design session is invalid.");
  return sessionPrefix + id;
};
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
  return clone(templates.filter(t => t.enabled));
}
export async function getTemplateBySlug(slug) {
  return clone(getTemplate(slug));
}
export async function getTemplateOptions(id) {
  const t = getTemplate(id);
  return t ? clone([...options.filter(o => visibleComponents(t).some(c => c.id === o.componentId)), ...accessoryOptions.filter(o => o.templateId === id)]) : [];
}
export async function listSavedDesigns() {
  const local = all().filter(d => d.customerId === customerId);
  const { designs } = csrf ? await savedApi() : {designs:[]};
  const result = [...designs.map(d=>({...d,savedToAccount:true})), ...local.filter(d => !d.savedToAccount && !designs.some(r => r.id === d.id))];
  if (globalThis.document?.createElement) for (const row of result) {
    if (!getTemplate(row.config.templateId)?.presentationVersion || row.previewPresentationVersion === presentationVersion(row.config) || validateAppearance(row.config).length) continue;
    try {
      const { renderDesignPreview } = await import("./previews.js");
      const preview = await renderDesignPreview(row.config);
      if (await refreshSavedDesignPreview(row.id,row.config,preview)) {
        row.preview=preview; row.previewPresentationVersion=presentationVersion(row.config);
      }
    } catch { /* Preserve the existing preview and saved configuration for retry. */ }
  }
  return clone(result);
}
export async function getSavedDesign(id) {
  if (csrf) {
    const { design } = await savedApi({ id });
    if (design) return clone({...design,savedToAccount:true});
  }
  return clone(
    all().find((d) => d.id === id && d.customerId === customerId && (!csrf || !d.savedToAccount)) || null,
  );
}
export async function deleteDesign(id) {
  if (csrf) await savedApi({body:{action:'delete',id}});
  write(key, all().filter(d => d.id !== id || d.customerId !== customerId));
}
export async function saveDesign({ id = null, config, preview = null }) {
  const errors = validateDesign(config);
  if (errors.length) throw Error(errors.join(" "));
  const rows = all();
  const localExisting = id
    ? rows.find((d) => d.id === id && d.customerId === customerId)
    : null;
  const existing = localExisting || (id && csrf ? await getSavedDesign(id) : null);
  if (id && !existing)
    throw Error("This saved design is no longer available to update.");
  if (existing && existing.config.templateId !== config.templateId)
    throw Error("Choose Save as New to save a different shoe template.");
  const stamp = new Date().toISOString(),
    row = {
      id: existing?.id || uuid(),
      customerId,
      config: { ...clone(config), accessories: accessoryConfig(config) },
      pricingSnapshot: priceDesign(config),
      accessorySnapshot: accessorySnapshot(config),
      preview,
      previewPresentationVersion: presentationVersion(config),
      createdAt: existing?.createdAt || stamp,
      updatedAt: stamp,
    };
  if (csrf) { Object.assign(row, (await savedApi({ body: row })).design); row.savedToAccount=true; }
  if (localExisting) rows[rows.indexOf(localExisting)] = row;
  else rows.push(row);
  write(key, rows);
  return clone(row);
}
// Only refresh derived imagery for the same saved configuration. Do not touch
// timestamps, prices, workspace state or immutable cart/order snapshots.
export async function refreshSavedDesignPreview(id, config, preview) {
  if (validateAppearance(config).length || !preview) return false;
  const rows = all(),
    localSaved = rows.find((d) => d.id === id && d.customerId === customerId);
  const remote = csrf ? (await savedApi({id})).design : null;
  const saved = remote || localSaved;
  if (
    !saved ||
    saved.previewPresentationVersion === presentationVersion(config) ||
    JSON.stringify(migrateDesign(saved.config).config) !==
      JSON.stringify(config)
  )
    return false;
  if (remote) await savedApi({body:{action:"refresh_preview",id,config,preview}});
  saved.preview = preview;
  saved.previewPresentationVersion = presentationVersion(config);
  const latest = all(), index = latest.findIndex(d => d.id === id && d.customerId === customerId);
  if (index >= 0 && JSON.stringify(latest[index].config) === JSON.stringify(saved.config)) {
    latest[index].preview = preview; latest[index].previewPresentationVersion = saved.previewPresentationVersion;
    write(key, latest);
  }
  return true;
}
export async function loadWorkspace(sessionId = null) {
  const value = read(sessionId ? sessionKey(sessionId) : draftKey, null);
  return value?.customerId === customerId ? clone(value) : null;
}
export async function persistWorkspace(state) {
  write(state.sessionId ? sessionKey(state.sessionId) : draftKey, {
    ...clone(state), customerId,
  });
}
export async function discardWorkspace(sessionId) {
  try { localStorage.removeItem(sessionKey(sessionId)); }
  catch { throw Error("Your working draft could not be discarded. Please try again."); }
}
export async function listWorkspaceDrafts() {
  // Copy the old draft once. Keep the original data for compatibility; never
  // migrate it into a saved design or silently resume it on a new entry.
  const marker = sessionPrefix + "migration-complete";
  if (!read(marker, false)) {
    const legacy = await loadWorkspace();
    if (legacy?.config && !(await loadWorkspace("legacy-workspace")))
      await persistWorkspace({ ...legacy, sessionId: "legacy-workspace" });
    write(marker, true);
  }
  const drafts = [];
  for (let i = 0; i < localStorage.length; i++) {
    const storageKey = localStorage.key(i);
    if (!storageKey?.startsWith(sessionPrefix) || storageKey === marker) continue;
    const draft = read(storageKey, null);
    if (draft?.customerId === customerId && draft.config && draft.sessionId &&
        JSON.stringify(draft.config) !== draft.baseline) drafts.push(clone(draft));
  }
  drafts.sort((a, b) => (b.updatedAt || "").localeCompare(a.updatedAt || ""));
  const seen = new Set();
  return drafts.filter((draft) => {
    // The same design name can describe different work. Compare both the
    // design and its context before grouping copies in the recovery list.
    const details = Object.entries(draft.requestDetails ?? {}).sort(([a], [b]) => a.localeCompare(b));
    const signature = JSON.stringify([
      draft.config, draft.savedId ?? null, details, draft.submissionKey ?? null,
      draft.legacyCartKey ?? null, draft.revisionRequestId ?? null,
      draft.revisionVersion ?? null, draft.revisionNotes ?? "",
    ]);
    if (seen.has(signature)) return false;
    seen.add(signature);
    return true;
  });
}
export async function recoverCartDesign(itemKey) {
  const row=(await getCart()).find(r => (r.cartItemId || r.variantId || r.id) === itemKey && r.type === 'custom_design' && r.customerId === customerId);
  if(!row)throw Error('This custom design is unavailable for this account.');
  const config={...clone(row.configuration),quantity:row.quantity};
  const template=getTemplate(config.templateId);
  if(!template)throw Error('This template is unavailable. Your design is kept in the cart.');
  const sessionId=uuid();
  await persistWorkspace({sessionId,config,savedId:null,baseline:'',legacyCartKey:itemKey,updatedAt:new Date().toISOString()});
  return {sessionId,slug:template.slug};
}
export async function addDesignToCart(config, preview, savedDesignId = null) {
  const template = getTemplate(config?.templateId);
  const errors = validateDesign(config, { forCart: true });
  if (errors.length) throw Error(errors.join(" "));
  const pricing = priceDesign(config),
    cart = read(cartKey, []);
  if (!Array.isArray(cart))
    throw Error(
      "The cart could not be read. Its saved contents have been preserved.",
    );
  const existingIndex = savedDesignId
    ? cart.findIndex(row => row.type === "custom_design" && row.customerId === customerId && row.sourceSavedDesignId === savedDesignId)
    : -1;
  const cartItemId = existingIndex >= 0 ? cart[existingIndex].cartItemId : uuid();
  const row = {
    id: -(Date.now() + Math.floor(Math.random() * 10000)),
    cartItemId,
    ...(savedDesignId ? { sourceSavedDesignId: savedDesignId } : {}),
    type: "custom_design",
    customerId,
    name: config.name,
    category: "Custom pair",
    price: pricing.unitCentavos / 100,
    unitPriceCentavos: pricing.unitCentavos,
    quantity: config.quantity,
    stock: template.maxQuantity,
    image: preview || "",
    previewPresentationVersion: presentationVersion(config),
    templateId: template.id,
    templateName: template.name,
    configuration: { ...clone(config), accessories: accessoryConfig(config) },
    selectionSnapshot: config.selections.filter(s => visibleComponents(template).some(c => c.id === s.componentId)).map((s) => ({
      componentId: s.componentId,
      patternToneMode: s.patternToneMode,
      resolvedPatternTone: resolvePatternTone(
        optionColorHex(s.colorOptionId),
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
      color: options.find(o => o.id === s.colorOptionId)?.label || colors.find(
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
    requiresBusinessReview: false,
  };
  if (existingIndex >= 0) cart[existingIndex] = row;
  else cart.push(row);
  write(cartKey, cart);
  return clone(row);
}
export async function getCart() {
  const rows = read(cartKey, []);
  if (!Array.isArray(rows)) throw Error("Your cart could not be read.");
  let changed = false;
  for (const row of rows) {
    if (row.type !== "custom_design" || row.customerId !== customerId)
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
  if (globalThis.document?.createElement) for (const row of rows) {
    if (row.type !== "custom_design" || row.customerId !== customerId || row.pricingError ||
      !getTemplate(row.configuration?.templateId)?.presentationVersion || row.previewPresentationVersion === presentationVersion(row.configuration)) continue;
    try {
      const { renderDesignPreview } = await import("./previews.js");
      const preview = await renderDesignPreview(row.configuration), current = read(cartKey, []);
      const target = current.find(r => r.cartItemId === row.cartItemId && r.customerId === customerId);
      if (target && JSON.stringify(target.configuration) === JSON.stringify(row.configuration) && target.image === row.image) {
        target.image = preview; target.previewPresentationVersion = presentationVersion(row.configuration); write(cartKey, current);
      }
    } catch { /* A preview refresh must never remove or alter a cart design. */ }
  }
  return clone(read(cartKey, []));
}
export async function removeCartItem(id) {
  write(
    cartKey,
    (await getCart()).filter(
      (r) => (r.customerId && r.customerId !== customerId) || (r.cartItemId || r.variantId || r.id) !== id,
    ),
  );
}
