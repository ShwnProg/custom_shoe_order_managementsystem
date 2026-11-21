import { getTemplate, catalogAccessories, clone } from "./data.js";

export const ACCESSORY_VERSION = "court-attachments-v2";
export const accessorySections = [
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
// Editable prototype prices. Charm surcharges cover TWO matching accessories.
export const accessoryOptions = catalogAccessories;
export const accessoryFields = {
  logo: "tongueLogoId",
  label: "labelTreatmentId",
  charm: "charmDesignId",
  metal: "charmFinishId",
};
export function defaultAccessories({ legacy = false } = {}) {
  return {
    assetVersion: ACCESSORY_VERSION,
    tongueLogoId: legacy ? 3100 : 3101,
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
  if (!getTemplate(config.templateId)?.attachments) return undefined;
  const a = config.accessories;
  if (!a) return defaultAccessories({ legacy: true });
  const known = ["court-attachments-v1", ACCESSORY_VERSION].includes(
    a.assetVersion,
  );
  return {
    ...a,
    assetVersion: known ? ACCESSORY_VERSION : a.assetVersion,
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
export const accessoryChoice = (kind, id, templateId = 101) =>
  accessoryOptions.find(
    (o) =>
      o.kind === kind &&
      o.id === id &&
      o.enabled &&
      o.templateId === templateId,
  );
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
  return Object.entries(accessoryFields)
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
    selections: Object.entries(accessoryFields).map(([kind, field]) => {
      const o = accessoryChoice(kind, value[field], config.templateId);
      const applicable = !(
        (kind === "label" && value.tongueLogoId === 3100) ||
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
