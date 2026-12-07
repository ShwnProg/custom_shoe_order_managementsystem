import { SURFACE_VERSION, toneModes } from "./appearance.js";
import { template as activeTemplate, getTemplate, visibleComponents, componentsFor, componentSelection, options, clone } from "./data.js";
import {
  recoverLegacyOptions as normalizeV1,
  validateAppearance as validateV1,
} from "./legacy-state.js";
import { options as oldOptions } from "./legacy-data.js";
import {
  accessoryConfig,
  defaultAccessories,
  validateAccessories,
} from "./accessory-data.js";
export function defaultDesign(templateId = activeTemplate.id) {
  const template = getTemplate(templateId);
  if (!template) throw Error("This template is unavailable. Choose another template.");
  return {
    templateId: template.id,
    configurationVersion: 2,
    ...(template.upperLayoutVersion ? {upperLayoutVersion:template.upperLayoutVersion} : {}),
    appearanceVersion: SURFACE_VERSION,
    name: "My " + template.name,
    size: null,
    quantity: 1,
    ...(template.attachments ? { accessories: defaultAccessories({ template }) } : {}),
    selections: visibleComponents(template).map((c) => ({
      componentId: c.id,
      colorOptionId: c.id * 1000 + (c.defaultColorOffset || 101),
      finishOptionId: c.id * 1000 + 201,
      patternOptionId: c.id * 1000 + 301,
      patternToneMode: "auto",
    })),
  };
}
export function validateAppearance(config) {
  const template = getTemplate(config?.templateId);
  if (!template) return ["This template is unavailable. Choose another template; your saved copy is kept."];
  if (config.configurationVersion !== template.configurationVersion)
    return ["Update this saved design to edit its individual parts."];
  if (
    !Array.isArray(config.selections) ||
    config.selections.length < componentsFor(config).length ||
    config.selections.length > template.components.length
  )
    return [
      "Some parts need a selection. Reset the design or choose a replacement.",
    ];
  const errors = [];
  if (template.upperLayoutVersion && ![undefined,1,2].includes(config.upperLayoutVersion)) errors.push("Choose an available upper layout.");
  if (config.selections.some(s => !template.components.some(c => c.id === s?.componentId)))
    errors.push("Choose an available shoe part.");
  if (config.appearanceVersion !== SURFACE_VERSION)
    errors.push("Update the surface settings for this design before editing.");
  for (const c of template.components) {
    const rows = config.selections.filter((s) => s?.componentId === c.id);
    if (c.retired && rows.length === 0) continue;
    if (c.introducedUpperLayout && (config.upperLayoutVersion || 1) < c.introducedUpperLayout) {
      if (rows.length) errors.push("Confirm the upper layout update before adding new parts.");
      continue;
    }
    if (rows.length !== 1) {
      errors.push(c.name + ": choose a replacement.");
      continue;
    }
    const row = rows[0];
    if (!toneModes.includes(row.patternToneMode))
      errors.push(c.name + ": choose an available pattern tone.");
    for (const [key, kind] of [
      ["colorOptionId", "color"],
      ["finishOptionId", "finish"],
      ["patternOptionId", "pattern"],
    ])
      if (
        !options.some(
          (o) =>
            o.id === row[key] &&
            o.componentId === c.id &&
            o.kind === kind &&
            o.enabled,
        )
      )
        errors.push(c.name + ": choose an available " + kind + ".");
  }
  return errors.concat(validateAccessories(config));
}
export function validateDesign(config, { forCart = false } = {}) {
  const errors = validateAppearance(config);
  if (errors.length) return errors;
  const template = getTemplate(config.templateId);
  if (forCart && template.availableForNew === false)
    errors.push('This template is archived for new orders. Your saved design is kept.');
  if (forCart && template.stockTracked && (template.totalStock ?? 0) <= 0)
    errors.push('This template is currently out of stock. Your saved design is kept.');
  if (forCart && config.selections.some(s => [s.colorOptionId, s.finishOptionId, s.patternOptionId].some(id => options.find(o => o.id === id)?.selectable === false)))
    errors.push('An option is archived for new orders. Choose an available option; your saved copy is kept.');
  if (
    config.size !== null &&
    !template.sizes.some((s) => s.enabled && s.value === config.size)
  )
    errors.push(
      template.stockTracked
        ? "Size " + config.size + " is currently out of stock. Choose another available size."
        : "Choose an available size.",
    );
  if (forCart && config.size === null)
    errors.push("Select a size before adding this design to your cart.");
  const chosenSize = config.size !== null
    ? template.sizes.find((s) => s.value === config.size)
    : null;
  if (
    forCart &&
    template.stockTracked &&
    chosenSize &&
    Number.isFinite(chosenSize.stock) &&
    chosenSize.stock > 0 &&
    config.quantity > chosenSize.stock
  )
    errors.push(
      "Only " +
        chosenSize.stock +
        (chosenSize.stock === 1 ? " pair is" : " pairs are") +
        " available in Size " +
        config.size +
        ".",
    );
  if (
    !Number.isInteger(config.quantity) ||
    config.quantity < 1 ||
    config.quantity > template.maxQuantity
  )
    errors.push("Choose a quantity from 1 to " + template.maxQuantity + ".");
  if (
    typeof config.name !== "string" ||
    !config.name.trim() ||
    config.name.length > 80
  )
    errors.push("Give your design a name of 1 to 80 characters.");
  return errors;
}
export function selectOption(config, componentId, kind, optionId) {
  if (getTemplate(config?.templateId)?.components.find(c => c.id === componentId)?.retired)
    throw Error("This detail has been removed from the template. Its older selections are kept for compatibility.");
  if (
    !options.some(
      (o) =>
        o.id === optionId &&
        o.componentId === componentId &&
        o.kind === kind &&
        o.enabled,
    )
  )
    throw Error("This choice is unavailable for that part.");
  const next = clone(config),
    row = next.selections.find((s) => s.componentId === componentId);
  if (!row) throw Error("Update or reset this design first.");
  row[
    {
      color: "colorOptionId",
      finish: "finishOptionId",
      pattern: "patternOptionId",
    }[kind]
  ] = optionId;
  return next;
}
export function recoverLegacyOptions(config) {
  return { config: clone(config), migrated: false };
}
export function migrateDesign(config) {
  const template = getTemplate(config?.templateId);
  if (!template) throw Error("This template is unavailable. Choose another template; your saved copy is kept.");
  if (config?.configurationVersion === 2) {
    const next = clone(config);
    if (template.attachments) next.accessories = accessoryConfig(next);
    if (
      config.appearanceVersion &&
      config.appearanceVersion !== SURFACE_VERSION
    )
      throw Error(
        "This surface version cannot be updated automatically. Its saved copy has been kept.",
      );
    const changed = next.appearanceVersion !== SURFACE_VERSION;
    next.appearanceVersion = SURFACE_VERSION;
    for (const row of next.selections || [])
      if (row.patternToneMode === undefined) row.patternToneMode = "auto";
    if (template.upperLayoutVersion && (next.upperLayoutVersion || 1) < template.upperLayoutVersion) {
      for (const c of visibleComponents(template).filter(c => c.introducedUpperLayout)) {
        const derived=componentSelection(next,c);
        if (!derived) throw Error("Choose an available upper selection before updating its layout. Your saved copy is kept.");
        next.selections.push(derived);
      }
      next.upperLayoutVersion = template.upperLayoutVersion;
      return {config:next,needsConfirmation:true,kind:'upper-layout'};
    }
    return { config: next, needsConfirmation: changed, kind: "appearance" };
  }
  if (config?.configurationVersion !== 1 || config.templateId !== 101)
    throw Error(
      "This design version cannot be updated automatically. Its saved copy has been kept.",
    );
  const normalized = normalizeV1(config).config;
  const next = defaultDesign(101);
  if (template.attachments)
    next.accessories = defaultAccessories({ legacy: true });
  next.name = config.name;
  next.size = config.size;
  next.quantity = config.quantity;
  for (const row of next.selections) {
    const c = template.components.find((c) => c.id === row.componentId),
      old = normalized.selections?.find(
        (s) => s?.componentId === c.sourceComponentId,
      );
    if (!old) {
      row.colorOptionId = null;
      row.finishOptionId = null;
      continue;
    }
    const color = oldOptions.find(
        (o) =>
          o.id === old.colorOptionId &&
          o.componentId === c.sourceComponentId &&
          o.kind === "color",
      ),
      finish = oldOptions.find(
        (o) =>
          o.id === old.finishOptionId &&
          o.componentId === c.sourceComponentId &&
          o.kind === "finish",
      );
    row.colorOptionId = color ? c.id * 1000 + color.colorId - 2000 : null;
    row.finishOptionId = finish ? c.id * 1000 + finish.finishId - 2000 : null;
    if (c.id === 1201 && finish?.finishId === 2202)
      row.finishOptionId = 1201902;
  }
  return {
    config: next,
    needsConfirmation: true,
    sourceValid: !validateV1(normalized).length,
  };
}

export function selectPatternTone(config, componentId, mode) {
  if (getTemplate(config?.templateId)?.components.find(c => c.id === componentId)?.retired)
    throw Error("This detail has been removed from the template.");
  if (!toneModes.includes(mode))
    throw Error("This pattern tone is unavailable.");
  const next = clone(config),
    row = next.selections.find((s) => s.componentId === componentId);
  if (!row) throw Error("Choose an available component.");
  row.patternToneMode = mode;
  return next;
}
