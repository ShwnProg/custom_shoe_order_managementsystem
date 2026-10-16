export const PRESENTATION_VERSION = "pair-v2-surface-v2-attachments-v2";
// Editable prototype catalog; confirm all new appearances and prices with the business before production.
export const root = new URL("../../../", import.meta.url);
export const asset = (path) => new URL(path, root).href;
export const MOCK_CUSTOMER_ID = "mock-customer-soleform-001";
export const colors = [
  {
    id: 2101,
    name: "Cloud White",
    hex: "#ffffff",
    enabled: true,
  },
  {
    id: 2107,
    name: "Ivory",
    hex: "#f1ede2",
    enabled: true,
  },
  {
    id: 2108,
    name: "Cream",
    hex: "#e9dfc6",
    enabled: true,
  },
  {
    id: 2109,
    name: "Sand",
    hex: "#cdbb9e",
    enabled: true,
  },
  {
    id: 2103,
    name: "Warm Stone",
    hex: "#ad9c85",
    enabled: true,
  },
  {
    id: 2110,
    name: "Taupe",
    hex: "#92877b",
    enabled: true,
  },
  {
    id: 2111,
    name: "Light Gray",
    hex: "#c9c9c6",
    enabled: true,
  },
  {
    id: 2112,
    name: "Charcoal",
    hex: "#515252",
    enabled: true,
  },
  {
    id: 2102,
    name: "Ink Black",
    hex: "#292a2b",
    enabled: true,
  },
  {
    id: 2113,
    name: "Blush",
    hex: "#d9b3b6",
    enabled: true,
  },
  {
    id: 2114,
    name: "Pink",
    hex: "#e681a1",
    enabled: true,
  },
  {
    id: 2115,
    name: "Red",
    hex: "#b92b35",
    enabled: true,
  },
  {
    id: 2106,
    name: "Oxblood",
    hex: "#793b3c",
    enabled: true,
  },
  {
    id: 2116,
    name: "Orange",
    hex: "#ce623b",
    enabled: true,
  },
  {
    id: 2117,
    name: "Mustard",
    hex: "#b88e35",
    enabled: true,
  },
  {
    id: 2118,
    name: "Yellow",
    hex: "#e1bd49",
    enabled: true,
  },
  {
    id: 2119,
    name: "Sage",
    hex: "#a7b3a2",
    enabled: true,
  },
  {
    id: 2120,
    name: "Olive",
    hex: "#767c4d",
    enabled: true,
  },
  {
    id: 2104,
    name: "Forest",
    hex: "#435b4d",
    enabled: true,
  },
  {
    id: 2121,
    name: "Sky Blue",
    hex: "#a7c6d7",
    enabled: true,
  },
  {
    id: 2122,
    name: "Royal Blue",
    hex: "#3659a0",
    enabled: true,
  },
  {
    id: 2105,
    name: "Deep Navy",
    hex: "#34465f",
    enabled: true,
  },
  {
    id: 2123,
    name: "Lavender",
    hex: "#b5a4cc",
    enabled: true,
  },
  {
    id: 2124,
    name: "Purple",
    hex: "#725683",
    enabled: true,
  },
  {
    id: 2125,
    name: "Brown",
    hex: "#745644",
    enabled: true,
  },
];
export const finishes = [
  { id: 2201, name: "Original", mode: "original", enabled: true },
  {
    id: 2202,
    name: "Matte",
    mode: "matte",
    roughness: 1,
    specularLimit: 0,
    environmentScale: 0.55,
    normalScale: 0.75,
    enabled: true,
  },
  {
    id: 2203,
    name: "Canvas weave",
    mode: "woven",
    normal: asset("assets/materials/surface-v2/construction-normal.png"),
    base: asset("assets/materials/surface-v2/construction-base.png"),
    detailNormal: asset("assets/materials/surface-v2/woven-normal-tile.png"),
    detailColor: asset("assets/materials/surface-v2/woven-color-tile.png"),
    roughness: 0.94,
    detailRepeat: 64,
    detailStrength: 0.72,
    specularIntensity: 0.35,
    sheen: 0.65,
    enabled: true,
  },
  {
    id: 2204,
    name: "Fine grain",
    mode: "grain",
    normal: asset("assets/materials/surface-v2/construction-normal.png"),
    base: asset("assets/materials/surface-v2/construction-base.png"),
    detailNormal: asset("assets/materials/surface-v2/grain-normal-tile.png"),
    detailColor: asset("assets/materials/surface-v2/grain-color-tile.png"),
    roughness: 0.48,
    detailRepeat: 6,
    detailStrength: 0.55,
    specularIntensity: 0.85,
    sheen: 0,
    enabled: true,
  },
];
export const patterns = [
  { id: 2401, name: "Solid", key: "solid", enabled: true },
  { id: 2402, name: "Pinstripe", key: "pinstripe", density: 88, enabled: true },
  {
    id: 2403,
    name: "Microcheck",
    key: "microcheck",
    density: 144,
    enabled: true,
  },
];
export const template = {
  id: 101,
  slug: "white-court",
  name: "VELTRA Court",
  configurationVersion: 2,
  enabled: true,
  category: "Customizable Low Top",
  description:
    "A low-top court silhouette with stitched panels and a clean cupsole.",
  basePriceCentavos: 240000,
  model: asset("assets/models/white-court-v2.glb"),
  preview: asset("assets/models/white-court-pair-preview.png"),
  mapping: asset("assets/models/component-mapping-v2.json"),
  attachments: {
    version: "court-attachments-v2",
    mapping: asset("assets/models/court-attachments-v2.json"),
    symbolGeometry: asset("assets/brand/veltra-symbol-contours.json"),
  },
  maxQuantity: 5,
  sizes: Array.from({ length: 10 }, (_, i) => ({
    value: 36 + i,
    enabled: i !== 9,
    footCm: (23 + i * 0.65).toFixed(1),
  })),
  components: [
    {
      id: 1201,
      name: "Outer side panel",
      mesh: "outer_panel",
      sourceMesh: "right_shoe",
      islandKeys: [95],
      sourceComponentId: 1101,
      view: "outer",
      triangles: 3887,
      fabric: true,
      description:
        "Outer panel, eyelet facing and baked side stripe change together.",
    },
    {
      id: 1202,
      name: "Inner side panel",
      mesh: "inner_panel",
      sourceMesh: "right_shoe",
      islandKeys: [111],
      sourceComponentId: 1101,
      view: "inner",
      triangles: 3955,
      fabric: true,
      description:
        "Inner panel, eyelet facing and baked side stripe change together.",
    },
    {
      id: 1203,
      name: "Vamp & tongue",
      mesh: "vamp_tongue",
      sourceMesh: "right_shoe",
      islandKeys: [131],
      sourceComponentId: 1101,
      view: "front",
      triangles: 964,
      fabric: true,
      description:
        "The toe and tongue form one continuous panel and change together.",
    },
    {
      id: 1204,
      name: "Heel panel",
      mesh: "heel_panel",
      sourceMesh: "right_shoe",
      islandKeys: [6854],
      sourceComponentId: 1101,
      view: "rear",
      triangles: 1764,
      fabric: true,
      description: "The independent rear counter panel.",
    },
    {
      id: 1205,
      name: "Footbed",
      mesh: "footbed",
      sourceMesh: "right_shoe",
      islandKeys: [145],
      sourceComponentId: 1101,
      view: "top",
      triangles: 503,
      fabric: false,
      description: "The interior footbed surface.",
    },
    {
      id: 1206,
      name: "Collar lining",
      mesh: "collar_lining",
      sourceMesh: "right_shoe",
      islandKeys: [7762],
      sourceComponentId: 1101,
      view: "top",
      triangles: 86,
      fabric: false,
      description: "The independent inside collar wall.",
    },
    {
      id: 1207,
      name: "Laces",
      mesh: "laces",
      sourceMesh: "upper_details_laces_right",
      islandKeys: [967],
      sourceComponentId: 1103,
      view: "top",
      triangles: 4032,
      fabric: false,
      description:
        "The lace geometry changes independently of the panels and eyelets.",
    },
    {
      id: 1208,
      name: "Top eyelets",
      mesh: "top_eyelets",
      sourceMesh: "upper_details_laces_right",
      islandKeys: [2380, 2588, 2808, 2188],
      sourceComponentId: 1103,
      view: "top",
      triangles: 1600,
      fabric: false,
      description:
        "The two raised top eyelets. The other holes keep their panel appearance.",
    },
    {
      id: 1209,
      name: "Midsole",
      mesh: "midsole",
      sourceMesh: "right_shoe",
      islandKeys: [3, 7235],
      sourceComponentId: 1101,
      view: "side",
      triangles: 3618,
      fabric: false,
      description: "The rubber sidewall, separate from the outsole and trim.",
    },
    {
      id: 1210,
      name: "Outsole",
      mesh: "outsole",
      sourceMesh: "right_shoe_insole",
      islandKeys: null,
      sourceComponentId: 1102,
      view: "bottom",
      triangles: 62436,
      fabric: false,
      description:
        "The tread and sole core. Select this part to see the underside.",
    },
    {
      id: 1211,
      name: "Sole trim",
      mesh: "sole_trim",
      sourceMesh: "upper_details_laces_right",
      islandKeys: [3214, 3674],
      sourceComponentId: 1103,
      view: "side",
      triangles: 1492,
      fabric: false,
      description: "The upper and lower piping change together.",
    },
  ],
};
export const options = template.components.flatMap((c) => [
  ...colors.map((color) => ({
    id: c.id * 1000 + color.id - 2000,
    componentId: c.id,
    kind: "color",
    colorId: color.id,
    surchargeCentavos: 0,
    enabled: true,
  })),
  ...finishes
    .filter((f) => f.id <= 2202 || c.fabric)
    .map((f) => ({
      id: c.id * 1000 + f.id - 2000,
      componentId: c.id,
      kind: "finish",
      finishId: f.id,
      surchargeCentavos: f.id === 2203 ? 35000 : f.id === 2204 ? 50000 : 0,
      enabled: true,
    })),
  ...patterns
    .filter((p) => p.id === 2401 || c.fabric)
    .map((p) => ({
      id: c.id * 1000 + p.id - 2100,
      componentId: c.id,
      kind: "pattern",
      patternId: p.id,
      surchargeCentavos: p.id === 2402 ? 20000 : p.id === 2403 ? 25000 : 0,
      enabled: true,
    })),
]);
// Preserve the one historical paid matte upgrade exactly, without multiplying it across split parts.
options.push({
  id: 1201902,
  componentId: 1201,
  kind: "finish",
  finishId: 2202,
  label: "Legacy matte upgrade",
  surchargeCentavos: 50000,
  enabled: true,
  legacyOnly: true,
});
export const materialBase = (finish, pattern) =>
  asset(
    "assets/materials/" +
      (finish.mode === "woven"
        ? "woven"
        : finish.mode === "grain"
          ? "grain"
          : "original") +
      "-" +
      pattern.key +
      ".png",
  );
export const clone = (value) => JSON.parse(JSON.stringify(value));
