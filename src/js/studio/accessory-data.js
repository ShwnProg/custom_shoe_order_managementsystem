import { asset, template, clone } from "./data.js";

export const ACCESSORY_VERSION = "court-attachments-v2";
export const accessorySections = template.attachments
  ? [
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
    ]
  : [];
// Editable prototype prices. Charm surcharges cover TWO matching accessories.
export const accessoryOptions = [
  {
    id: 3100,
    sectionId: 1301,
    kind: "logo",
    key: "original",
    name: "Original Tongue",
    surchargeCentavos: 0,
  },
  {
    id: 3101,
    sectionId: 1301,
    kind: "logo",
    key: "icon",
    name: "VELTRA Icon",
    asset: asset("assets/brand/veltra-symbol.png"),
    surchargeCentavos: 0,
  },
  {
    id: 3102,
    sectionId: 1301,
    kind: "logo",
    key: "full",
    name: "VELTRA Full Logo",
    asset: asset("assets/brand/veltra-logo.png"),
    surchargeCentavos: 0,
  },
  {
    id: 3201,
    sectionId: 1301,
    kind: "label",
    key: "black",
    name: "Black",
    surchargeCentavos: 0,
  },
  {
    id: 3202,
    sectionId: 1301,
    kind: "label",
    key: "white",
    name: "White",
    surchargeCentavos: 0,
  },
  {
    id: 3300,
    sectionId: 1302,
    kind: "charm",
    key: "none",
    name: "No Charm",
    surchargeCentavos: 0,
  },
  {
    id: 3301,
    sectionId: 1302,
    kind: "charm",
    key: "icon",
    name: "VELTRA Icon",
    surchargeCentavos: 25000,
  },
  {
    id: 3302,
    sectionId: 1302,
    kind: "charm",
    key: "bar",
    name: "Lace Bar (lace-mounted)",
    surchargeCentavos: 20000,
  },
  {
    id: 3303,
    sectionId: 1302,
    kind: "charm",
    key: "loop",
    name: "Loop",
    surchargeCentavos: 15000,
  },
  {
    id: 3401,
    sectionId: 1302,
    kind: "metal",
    key: "silver",
    name: "Brushed Silver",
    color: "#b9bdc1",
    metalness: 0.85,
    roughness: 0.43,
    surchargeCentavos: 0,
  },
  {
    id: 3402,
    sectionId: 1302,
    kind: "metal",
    key: "black",
    name: "Matte Black",
    color: "#222326",
    metalness: 0.12,
    roughness: 0.78,
    surchargeCentavos: 0,
  },
].map((o) => ({
  ...o,
  templateId: 101,
  enabled: true,
  assetVersion: ACCESSORY_VERSION,
}));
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
export const accessoryChoice = (kind, id) =>
  accessoryOptions.find(
    (o) =>
      o.kind === kind &&
      o.id === id &&
      o.enabled &&
      o.templateId === template.id,
  );
export function validateAccessories(config) {
  if (!template.attachments)
    return config.accessories
      ? ["Accessories are unavailable for this template."]
      : [];
  const value = accessoryConfig(config);
  if (value.assetVersion !== template.attachments.version)
    return [
      "This accessory asset version is unavailable. Your saved copy is kept.",
    ];
  return Object.entries(accessoryFields)
    .filter(([kind, field]) => !accessoryChoice(kind, value[field]))
    .map(([kind]) => "Choose an available " + kind + " option.");
}
export function selectAccessory(config, kind, id) {
  if (!template.attachments || !accessoryChoice(kind, id))
    throw Error("This accessory is unavailable for this template.");
  const next = clone(config);
  next.accessories = clone(accessoryConfig(config));
  next.accessories[accessoryFields[kind]] = id;
  if (kind === "label") next.accessories.logoColorId = id;
  next.accessories = accessoryConfig(next);
  return next;
}
export function accessorySnapshot(config) {
  if (!template.attachments)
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
      const o = accessoryChoice(kind, value[field]);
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
