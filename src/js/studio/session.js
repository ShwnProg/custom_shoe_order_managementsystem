import { activateTemplate, getTemplate, clone } from "./data.js";
import { defaultDesign } from "./state.js";
import * as repo from "./repository.js";

// URL intent and session identity are separate from saved record identity.
// The caller replaces the URL once, so reloads restore this exact session.
export async function enterWorkspace(href) {
  const address = new URL(href), params = address.searchParams;
  const slug = params.get("template");
  if (slug && !getTemplate(slug)) throw Error("This template is unavailable. Choose an available template.");
  let template = getTemplate(slug || 101);
  const mode = params.get("mode"), id = mode === "new" ? null : params.get("design");
  const sessionId = params.get("session") || crypto.randomUUID();
  let state;
  if (params.has("session")) {
    state = await repo.loadWorkspace(sessionId);
    if (!state) throw Error("This working draft is no longer available. Open Saved Designs or start a new design.");
    if (!slug) template = getTemplate(state.config.templateId);
    if (!template || state.config.templateId !== template.id || (id && id !== state.savedId) ||
        (mode === "new" && state.savedId))
      throw Error("This draft belongs to a different design. Choose the correct design from Saved Designs.");
  } else {
    if (mode === "resume") throw Error("Choose a working draft to resume.");
    if(!id&&!params.has('revisionRequest')&&template.availableForNew===false)throw Error('This template is archived for new designs. Existing saved designs are kept.');
    let config = defaultDesign(template.id);
    if (id) {
      const saved = await repo.getSavedDesign(id);
      if (!saved) throw Error("This saved design is unavailable or cannot be accessed. Return to Saved Designs.");
      config = clone(saved.config);
      if (!slug) template = getTemplate(config.templateId);
      if (!template || config.templateId !== template.id) throw Error("This saved design belongs to another or unavailable template. Return to Saved Designs.");
    } else if (mode === "edit") throw Error("Choose a saved design to edit.");
    state = { sessionId, config, savedId: id, baseline: JSON.stringify(config), updatedAt: new Date().toISOString() };
    if (params.has('revisionRequest')) {
      const response = await fetch(new URL('../../../controllers/design_revision.php?request='+encodeURIComponent(params.get('revisionRequest')),import.meta.url),{cache:'no-store'});
      const revision=await response.json();if(!response.ok)throw Error(revision.error);
      state.config=revision.config;state.savedId=null;state.baseline=JSON.stringify(revision.config);
      state.revisionRequestId=revision.request;state.revisionVersion=revision.version;state.revisionSubmissionKey=crypto.randomUUID().replaceAll('-','');
      template=getTemplate(revision.config.templateId);
    }
    await repo.persistWorkspace(state);
  }
  if (state.savedId && !(await repo.getSavedDesign(state.savedId)))
    throw Error("This saved design is unavailable or cannot be accessed. Return to Saved Designs.");
  activateTemplate(template.id);
  params.set("session", sessionId);
  params.set("template", template.slug);
  params.set("mode", state.savedId ? "edit" : "new");
  if (state.savedId) params.set("design", state.savedId);
  else params.delete("design");
  return { ...clone(state), sessionId, href: address.href };
}
