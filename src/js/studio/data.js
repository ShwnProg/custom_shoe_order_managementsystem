import sourceCatalog from "../../../assets/models/studio-catalog.json" with { type: "json" };
let catalog = sourceCatalog;
if (typeof window !== 'undefined') {
  const response = await fetch(new URL('../../../controllers/studio_catalog.php', import.meta.url), {cache:'no-store'});
  if (!response.ok) throw Error('The customization catalog is temporarily unavailable. Reload to try again.');
  catalog = await response.json();
}
export const PRESENTATION_VERSION = "pair-v2-surface-v2-attachments-v2";
export const root = new URL("../../../", import.meta.url);
export const asset = path => new URL(path, root).href;
export const MOCK_CUSTOMER_ID = "mock-customer-soleform-001";
export const clone = value => JSON.parse(JSON.stringify(value));
const localAssets = value => JSON.parse(JSON.stringify(value), (key, value) =>
  typeof value === "string" && value.startsWith("assets/") ? asset(value) : value);
export const colors = catalog.colors;
export const finishes = localAssets(catalog.finishes);
export const patterns = catalog.patterns;
export const templates = localAssets(catalog.templates);
export const visibleComponents = template => (template?.components || [])
  .filter(c => !c.retired).sort((a,b) => (a.editorOrder ?? a.id) - (b.editorOrder ?? b.id));
export const getTemplate = idOrSlug => templates.find(t =>
  t.enabled && (t.id === idOrSlug || t.slug === idOrSlug)) || null;
export const componentsFor = config => visibleComponents(getTemplate(config?.templateId))
  .filter(c => !c.introducedUpperLayout || (config.upperLayoutVersion || 1) >= c.introducedUpperLayout);
export function componentSelection(config, component) {
  const own = config.selections?.find(s => s.componentId === component.id);
  if (own || !component.legacyParentId) return own;
  const parent = config.selections?.find(s => s.componentId === component.legacyParentId);
  if (!parent) return undefined;
  return {...parent,componentId:component.id,...Object.fromEntries(['colorOptionId','finishOptionId','patternOptionId'].map(key=>[key,component.id*1000+parent[key]-component.legacyParentId*1000]))};
}
export const presentationVersion = config => getTemplate(config?.templateId)?.presentationVersion || PRESENTATION_VERSION;
// Pure data operations resolve their configuration instead of using the open workspace.
export let template = getTemplate(globalThis.location
  ? new URL(globalThis.location.href).searchParams.get("template") : null) || getTemplate(101);
export function activateTemplate(idOrSlug) {
  const selected = getTemplate(idOrSlug);
  if (!selected) throw Error("This template is unavailable. Choose an available template.");
  template = selected;
  return selected;
}
export const options = templates.flatMap(t => t.components.flatMap(c => [
  ...(t.replaceBaseColor ? [{id:c.id*1000+100,componentId:c.id,kind:"color",colorId:2101,hex:c.originalHex,label:"Original color",preserveSource:true,surchargeCentavos:0,enabled:true}] : []),
  ...colors.map(color => ({id:c.id*1000+color.id-2000,componentId:c.id,kind:"color",colorId:color.id,surchargeCentavos:0,enabled:color.enabled,selectable:color.selectable!==false})),
  ...finishes.filter(f => f.id<=2202 || c.fabric).map(f => ({id:c.id*1000+f.id-2000,componentId:c.id,kind:"finish",finishId:f.id,surchargeCentavos:f.surchargeCentavos,enabled:f.enabled,selectable:f.selectable!==false})),
  ...patterns.filter(p => p.id===2401 || c.fabric).map(p => ({id:c.id*1000+p.id-2100,componentId:c.id,kind:"pattern",patternId:p.id,surchargeCentavos:p.surchargeCentavos,enabled:p.enabled,selectable:p.selectable!==false})),
]));
options.push(...catalog.legacyOptions);
export const optionColorHex = id => {
  const option = options.find(o => o.id === id && o.kind === "color");
  return option?.hex || colors.find(c => c.id === option?.colorId)?.hex || "#ffffff";
};
export const catalogAccessories = localAssets(catalog.accessoryOptions);
export const materialBase = (finish, pattern) => asset("assets/materials/" +
  (finish.mode === "woven" ? "woven" : finish.mode === "grain" ? "grain" : "original") + "-" + pattern.key + ".png");
