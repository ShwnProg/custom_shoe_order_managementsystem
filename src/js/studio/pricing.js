import { validateAppearance } from "./state.js";
import { template, options, colors, finishes, patterns } from "./data.js";
import { accessorySnapshot } from "./accessory-data.js";
export const peso = (centavos) =>
  new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
    maximumFractionDigits: centavos % 100 ? 2 : 0,
  }).format(centavos / 100);
export function priceDesign(config) {
  if (validateAppearance(config).length)
    throw Error("Choose available options before viewing a price.");
  if (
    config.templateId !== template.id ||
    config.configurationVersion !== template.configurationVersion ||
    !Number.isInteger(config.quantity) ||
    config.quantity < 1 ||
    config.quantity > template.maxQuantity
  )
    throw Error("This configuration needs attention before pricing.");
  const upgrades = [];
  let unitCentavos = template.basePriceCentavos;
  for (const c of template.components) {
    const s = config.selections?.find((s) => s.componentId === c.id);
    for (const id of [
      s?.colorOptionId,
      s?.finishOptionId,
      s?.patternOptionId,
    ]) {
      const o = options.find(
        (o) => o.id === id && o.componentId === c.id && o.enabled,
      );
      if (!o) throw Error("Choose available options before viewing a price.");
      unitCentavos += o.surchargeCentavos;
      if (o.surchargeCentavos)
        upgrades.push({
          optionId: o.id,
          componentId: c.id,
          label:
            c.name +
            " / " +
            (o.label ||
              (o.kind === "color"
                ? colors.find((x) => x.id === o.colorId).name
                : o.kind === "pattern"
                  ? patterns.find((x) => x.id === o.patternId).name
                  : finishes.find((x) => x.id === o.finishId).name)),
          centavos: o.surchargeCentavos,
        });
    }
  }
  for (const o of accessorySnapshot(config).selections) {
    if (!o.surchargeCentavos) continue;
    unitCentavos += o.surchargeCentavos;
    upgrades.push({
      optionId: o.optionId,
      componentId: o.kind === "charm" || o.kind === "metal" ? 1302 : 1301,
      label:
        (o.kind === "charm" || o.kind === "metal"
          ? "Matching lace charms / "
          : "Tongue branding / ") + o.label,
      centavos: o.surchargeCentavos,
    });
  }
  return {
    baseCentavos: template.basePriceCentavos,
    upgrades,
    unitCentavos,
    lineCentavos: unitCentavos * config.quantity,
  };
}
