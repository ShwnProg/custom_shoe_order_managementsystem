import { getTemplate, visibleComponents, componentsFor, options, clone, colors } from "./data.js";

// Role order follows the stable Street component IDs 2201–2212:
// upper, toe, collar/interior, tongue, heel, strap, laces, facing,
// sole/outsole, hardware, side accents, heel badge.
const palette = (id, name, ids) => ({ id, name,
  colors: Object.fromEntries([...ids.map((colorId, index) => [2201 + index, colorId]),[2213,ids[0]]]
    .filter(([componentId]) => visibleComponents(getTemplate(102)).some(c => c.id === componentId))) });
export const streetThemes = [
  palette("ivory-stone", "Ivory & Stone", [2107,2111,2111,2107,2111,2111,2107,2111,2107,2102,2102,2102]),
  palette("black-white", "Black & White", [2102,2102,2102,2102,2102,2102,2101,2102,2101,2101,2101,2101]),
  palette("sand-cream", "Sand & Cream", [2108,2109,2109,2108,2109,2109,2108,2109,2108,2125,2125,2125]),
  palette("navy-gray", "Navy & Light Gray", [2105,2105,2111,2111,2105,2105,2111,2105,2101,2111,2111,2111]),
  palette("blush-ivory", "Blush & Ivory", [2113,2107,2107,2113,2107,2107,2107,2107,2107,2110,2110,2110]),
];
export function themesFor(templateId) {
  const allowed=getTemplate(templateId)?.allowedThemes;
  return templateId === 102 ? streetThemes.filter(t=>(!allowed||allowed.includes(t.id))&&Object.values(t.colors).every(id=>colors.find(c=>c.id===id)?.selectable!==false)) : [];
}
export function themeSwatches(theme) {
  return [...new Set(Object.values(theme.colors))].map(id => colors.find(c => c.id === id));
}
// Themes resolve only to existing allowed choices. No theme metadata is persisted
// or priced, and no material, pattern, accessory or order field is replaced.
export function applyColorTheme(config, themeId) {
  const template = getTemplate(config?.templateId);
  const theme = themesFor(template?.id).find(t => t.id === themeId);
  if (!template || (!theme && themeId !== "original") || template.id !== 102)
    throw Error("This color theme is unavailable for this template.");
  const next = clone(config);
  for (const component of componentsFor(config)) {
    const option = options.find(o => o.componentId === component.id &&
      o.kind === "color" && o.enabled && (themeId === "original"
        ? o.preserveSource : !o.preserveSource && o.colorId === theme.colors[component.id]));
    const row = next.selections?.find(s => s.componentId === component.id);
    if (!row || !option) throw Error("Update this design before applying a color theme.");
    row.colorOptionId = option.id;
  }
  return next;
}
// Undo only the colors changed by the theme; later non-color edits survive.
export function restoreThemeColors(config, before) {
  const next = clone(config);
  if (config.templateId !== before.templateId) throw Error("Cannot undo colors from another template.");
  for (const row of next.selections.filter(s => componentsFor(config).some(c => c.id === s.componentId)))
    row.colorOptionId = before.selections.find(s => s.componentId === row.componentId).colorOptionId;
  return next;
}
