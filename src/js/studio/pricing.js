import { validateAppearance } from "./state.js";
import { getTemplate, componentsFor, options, colors, finishes, patterns } from "./data.js";
import { accessorySnapshot } from "./accessory-data.js";
export const peso = (centavos) =>
  new Intl.NumberFormat("en-PH", {
    style: "currency",
    currency: "PHP",
    maximumFractionDigits: centavos % 100 ? 2 : 0,
  }).format(centavos / 100);
export function priceDesign(config) {
  const template = getTemplate(config?.templateId);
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
  const grouped = new Map();
  let unitCentavos = template.basePriceCentavos;
  for (const c of componentsFor(config)) {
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
      if (c.pricingGroup && config.upperLayoutVersion === 2) {
        const key=c.pricingGroup+':'+o.kind;
        const current=grouped.get(key);
        if (!current || current.option.surchargeCentavos < o.surchargeCentavos) grouped.set(key,{option:o,component:c});
        continue;
      }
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
  for (const {option:o,component:c} of grouped.values()) {
    unitCentavos += o.surchargeCentavos;
    if (o.surchargeCentavos) upgrades.push({optionId:o.id,componentId:c.id,label:'Upper (side panels + toe box) / '+(o.kind==='finish'?finishes.find(f=>f.id===o.finishId).name:patterns.find(p=>p.id===o.patternId).name),centavos:o.surchargeCentavos});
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
