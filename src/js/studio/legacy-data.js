// Editable sample catalog. Prices are integer centavos; these are not production quotes.
export const root = new URL("../../../", import.meta.url);
export const asset = (path) => new URL(path, root).href;
export const MOCK_CUSTOMER_ID = "mock-customer-soleform-001";
export const colors = [
    { id: 2101, name: "Cloud White", hex: "#ffffff", enabled: true },
    { id: 2102, name: "Ink Black", hex: "#292a2b", enabled: true },
    { id: 2103, name: "Warm Stone", hex: "#ad9c85", enabled: true },
    { id: 2104, name: "Forest", hex: "#435b4d", enabled: true },
    { id: 2105, name: "Deep Navy", hex: "#34465f", enabled: true },
];
export const finishes = [
    { id: 2201, name: "Original textured finish", mode: "original", enabled: true },
    { id: 2202, name: "Matte finish", mode: "matte", enabled: true },
];
export const template = {
    id: 101,
    slug: "white-court",
    name: "Low-Top Sneaker",
    configurationVersion: 1,
    enabled: true,
    description:
        "A low-top lace-up with stitched panels, a textured upper, a curved side stripe, and a clean cupsole.",
    basePriceCentavos: 820000,
    model: asset("assets/models/white-court-v1.glb"),
    preview: asset("assets/models/white-court-preview.png"),
    mapping: asset("assets/models/component-mapping.json"),
    maxQuantity: 5,
    sizes: Array.from({ length: 10 }, (_, i) => ({
        value: 36 + i,
        enabled: i !== 9,
        footCm: (23 + i * 0.65).toFixed(1),
    })),
    components: [
        {
            id: 1101,
            name: "Main body",
            mesh: "right_shoe",
            description:
                "The main outer surface, including its upper and sidewall. These areas change together.",
        },
        {
            id: 1102,
            name: "Footbed & base",
            mesh: "right_shoe_insole",
            description: "The lower and inner assembly, kept together as one surface.",
        },
        {
            id: 1103,
            name: "Overlays & laces",
            mesh: "upper_details_laces_right",
            description: "The overlay details and laces are linked and change together.",
        },
    ],
};
// Stable compatibility rows model template_component_options, not free-form styling.
export const options = template.components.flatMap((c) => [
    ...colors.map((color) => ({
        id: c.id * 1000 + color.id - 2000,
        componentId: c.id,
        kind: "color",
        colorId: color.id,
        surchargeCentavos: 0,
        enabled: color.enabled,
    })),
    {
        id: c.id * 1000 + 201,
        componentId: c.id,
        kind: "finish",
        finishId: 2201,
        surchargeCentavos: 0,
        enabled: true,
    },
    ...(c.id === 1101
        ? [
              {
                  id: c.id * 1000 + 202,
                  componentId: c.id,
                  kind: "finish",
                  finishId: 2202,
                  surchargeCentavos: 50000,
                  enabled: true,
              },
          ]
        : []),
]);
export const clone = (value) => JSON.parse(JSON.stringify(value));
