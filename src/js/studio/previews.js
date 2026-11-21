import { getTemplate, presentationVersion } from "./data.js";
import { validateAppearance } from "./state.js";

const pending = new Map();
// Derived imagery only. Never rewrite a configuration, price or order record.
export function renderDesignPreview(config) {
  if (validateAppearance(config).length) return Promise.reject(Error("This saved appearance needs review before its preview can be refreshed."));
  const key = presentationVersion(config) + JSON.stringify(config);
  if (!pending.has(key)) {
    pending.set(key, (async () => {
      const { createViewer } = await import("./viewer.js");
      const holder = document.createElement("div");
      holder.style.cssText = "position:fixed;left:-10000px;top:0;width:640px;height:640px;pointer-events:none";
      holder.setAttribute("aria-hidden", "true"); document.body.append(holder);
      holder.inert = true;
      let viewer;
      try {
        viewer = await createViewer(holder,getTemplate(config.templateId));
        await viewer.apply(config);
        return viewer.capture();
      } finally { viewer?.dispose(); holder.remove(); }
    })().catch(error => { pending.delete(key); throw error; }));
    if (pending.size > 10) pending.delete(pending.keys().next().value);
  }
  return pending.get(key);
}
