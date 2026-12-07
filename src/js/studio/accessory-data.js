import { getTemplate, catalogAccessories, clone } from "./data.js";

export const ACCESSORY_VERSION = "court-attachments-v2";
const courtSections = [
      {
        id: 1301,
        name: "Tongue Branding",
        description: "Official VELTRA artwork applied directly to the tongue.",
        accessory: "tongue",
        view: "tongue",
      },
      {
        id: 1302,
        name: "Charms",
        description: "One matching accessory per shoe.",
        accessory: "charm",
        view: "charm",
      },
    ];
export const accessorySections = template =>
  !template?.attachments ? [] : template.attachments.logoOnly
    ? [{ ...courtSections[0], name: "VELTRA Branding", description: "Apply the VELTRA logo to the canvas upper of both shoes." }]
    : courtSections;
// Editable prototype prices. Charm surcharges cover TWO matching accessories.
export const accessoryOptions = catalogAccessories;
export const accessoryFields = {
  logo: "tongueLogoId",
  label: "labelTreatmentId",
  charm: "charmDesignId",
  metal: "charmFinishId",
};
export function defaultAccessories({ legacy = false, template } = {}) {
  return {
    assetVersion: template?.attachments?.version ?? ACCESSORY_VERSION,
    tongueLogoId: legacy || template?.attachments?.logoOnly ? 3100 : 3101,
    labelTreatmentId: 3201,
    logoColorId: 3201,
    attachmentType: "none",
    charmDesignId: 3300,
    charmFinishId: 3401,
  };
}
// V1 labels named their fabric background: white label = black ink (3201).
// Normalize a copy; immutable saved/order snapshots are never rewritten here.
export const accessoryConfig = (config) => {
  const template = getTemplate(config.templateId);
  if (!template?.attachments) return undefined;
  const a = config.accessories;
  if (!a) return defaultAccessories({ legacy: true, template });
  const legacyCourt = template.id === 101 && a.assetVersion === "court-attachments-v1";
  return {
    ...a,
    assetVersion: legacyCourt ? ACCESSORY_VERSION : a.assetVersion,
    logoColorId: a.logoColorId ?? a.labelTreatmentId,
    labelTreatmentId: a.logoColorId ?? a.labelTreatmentId,
    attachmentType:
      a.charmDesignId === 3300
        ? "none"
        : a.charmDesignId === 3302
          ? "lace"
          : "eyelet",
  };
};
const logoKind = kind => kind === "logo" || kind === "label";
export function availableAccessories(kind, templateId) {
  const template = getTemplate(templateId);
  if (!template?.attachments || (template.attachments.logoOnly && !logoKind(kind))) return [];
  return accessoryOptions
    .filter(o => o.kind === kind && o.enabled && o.templateId === (template.attachments.logoOnly ? 101 : templateId))
    .map(o => template.attachments.logoOnly && o.id === 3100 ? { ...o, name: "No logo" } : o);
}
export const accessoryChoice = (kind, id, templateId = 101) =>
  availableAccessories(kind, templateId).find(o => o.id === id);
export function validateAccessories(config) {
  const template = getTemplate(config?.templateId);
  if (!template?.attachments)
    return config.accessories
      ? ["Accessories are unavailable for this template."]
      : [];
  const value = accessoryConfig(config);
  if (value.assetVersion !== template.attachments.version)
    return [
      "This accessory asset version is unavailable. Your saved copy is kept.",
    ];
  if (template.attachments.logoOnly && (value.charmDesignId !== 3300 || value.charmFinishId !== 3401))
    return ["Charms are unavailable for this template."];
  return Object.entries(accessoryFields)
    .filter(([kind]) => !template.attachments.logoOnly || logoKind(kind))
    .filter(([kind, field]) => !accessoryChoice(kind, value[field], config.templateId))
    .map(([kind]) => "Choose an available " + kind + " option.");
}
export function selectAccessory(config, kind, id) {
  const template = getTemplate(config?.templateId);
  if (!template?.attachments || !accessoryChoice(kind, id, config.templateId))
    throw Error("This accessory is unavailable for this template.");
  const next = clone(config);
  next.accessories = clone(accessoryConfig(config));
  next.accessories[accessoryFields[kind]] = id;
  if (kind === "label") next.accessories.logoColorId = id;
  next.accessories = accessoryConfig(next);
  return next;
}
export function accessorySnapshot(config) {
  const template = getTemplate(config?.templateId);
  if (!template?.attachments)
    return {
      templateId: config.templateId,
      configurationVersion: config.configurationVersion,
      assetVersion: null,
      selections: [],
    };
  const value = accessoryConfig(config);
  return {
    templateId: config.templateId,
    configurationVersion: config.configurationVersion,
    modelAsset: new URL(template.model).pathname.split("/").pop(),
    assetVersion: value.assetVersion,
    logoColorId: value.logoColorId,
    attachmentType: value.attachmentType,
    selections: Object.entries(accessoryFields).filter(([kind]) => !template.attachments.logoOnly || logoKind(kind)).map(([kind, field]) => {
      const o = accessoryChoice(kind, value[field], config.templateId);
      const applicable = !(
        ((kind === "label" || (template.attachments.logoOnly && kind === "logo")) && value.tongueLogoId === 3100) ||
        (kind === "metal" && value.charmDesignId === 3300)
      );
      return {
        kind,
        optionId: o?.id,
        label: o?.name || "Unavailable",
        asset: o?.asset || null,
        applicable,
        surchargeCentavos: applicable ? o?.surchargeCentavos || 0 : 0,
      };
    }),
  };
}
