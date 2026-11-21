import { getTemplate, presentationVersion } from "./data.js";
import { renderDesignPreview } from "./previews.js";

const record = document.querySelector("[data-studio-request-preview]");
if (record) {
  const data = JSON.parse(record.textContent);
  if (getTemplate(data.config?.templateId)?.presentationVersion && data.version !== presentationVersion(data.config)) {
    const image = document.querySelector('[data-studio-reference-preview] img');
    if (image) renderDesignPreview(data.config).then(async preview => {
      image.src = preview;
      image.closest("a").href = URL.createObjectURL(await (await fetch(preview)).blob());
      image.dataset.presentationVersion = presentationVersion(data.config);
    }).catch(() => { /* Keep the private original available if WebGL cannot load. */ });
  }
}
