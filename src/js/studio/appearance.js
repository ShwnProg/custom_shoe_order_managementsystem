export const SURFACE_VERSION = "surface-v2";
export const toneModes = ["auto", "light", "dark"];
export function relativeLuminance(hex) {
  const rgb = hex
    .match(/[a-f\d]{2}/gi)
    .map((v) => parseInt(v, 16) / 255)
    .map((v) =>
      v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4),
    );
  return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
}
export function resolvePatternTone(hex, mode = "auto") {
  if (mode === "light" || mode === "dark") return mode;
  const luminance = relativeLuminance(hex),
    contrast = (l) =>
      (Math.max(l, luminance) + 0.05) / (Math.min(l, luminance) + 0.05);
  return contrast(relativeLuminance("#f3f1eb")) >
    contrast(relativeLuminance("#202020"))
    ? "light"
    : "dark";
}
export function patternSample(key, hex, mode = "auto") {
  const ink = resolvePatternTone(hex, mode) === "light" ? "#f3f1eb" : "#202020";
  const shapes =
    key === "pinstripe"
      ? '<path d="M3 0v40M11 0v40M19 0v40M27 0v40M35 0v40" stroke="' +
        ink +
        '" stroke-width="2"/>'
      : key === "microcheck"
        ? '<defs><pattern id="p" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M0 0h5v5H0zM5 5h5v5H5z" fill="' +
          ink +
          '"/></pattern></defs><path fill="url(#p)" d="M0 0h40v40H0z"/>'
        : "";
  return (
    "data:image/svg+xml," +
    encodeURIComponent(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><path fill="' +
        hex +
        '" d="M0 0h40v40H0z"/>' +
        shapes +
        "</svg>",
    )
  );
}
