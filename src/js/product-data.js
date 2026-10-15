/* Mock repository: replace these async bodies with fetch() calls to a PHP API. */
(function () {
    "use strict";
    const root = new URL("../../", document.currentScript.src);
    const asset = (path) => new URL(path, root).href;
    const sizes = Array.from({ length: 10 }, (_, i) => ({
        id: 36 + i,
        eu: 36 + i,
        footCm: (23 + i * 0.65).toFixed(1),
    }));
    const definitions = [
        [
            1,
            "form-one-low",
            "Form One Low",
            "Low Top",
            8200,
            "form-one-low.png",
            "An easy silhouette, a grounded sole, and neutral tones that go with your everyday. Form One Low keeps things simple, down to the last stitch.",
        ],
        [
            2,
            "studio-high",
            "Studio High",
            "High Top",
            9800,
            "studio-high.png",
            "A higher profile with a clean finish. An understated pair for days that move from the studio to the street.",
        ],
        [
            3,
            "ease-slip",
            "Ease Slip",
            "Slip On",
            6700,
            "ease-slip.png",
            "An easy-on silhouette with a quiet, minimal finish. Keep your daily rotation uncomplicated.",
        ],
        [
            4,
            "placeholder-name-4",
            "Placeholder name 4",
            "High Top",
            8900,
            null,
            "A sample style from the upcoming SOLEFORM collection. Product photography and final specifications are pending.",
        ],
        [
            5,
            "placeholder-name-5",
            "Placeholder name 5",
            "Low Top",
            7400,
            null,
            "A sample low-top style. Product photography and final specifications are pending.",
        ],
        [
            6,
            "placeholder-name-6",
            "Placeholder name 6",
            "Slip On",
            6200,
            null,
            "A sample slip-on style. This pair is currently unavailable.",
        ],
    ];
    const products = definitions.map(([id, slug, name, category, price, file, description]) => {
        const colors = [
            ["Ivory / Stone", "#dfd8c9"],
            ["Black / White", "#272726"],
            ["Sand / Brown", "#b79773"],
        ].map(([name, swatch], i) => ({ id: id * 10 + i + 1, productId: id, name, swatch }));
        const images = colors.flatMap((color, i) => {
            const src =
                i === 0 && file
                    ? asset("src/images/customer/" + file)
                    : asset("images/products/placeholder.svg");
            return (
                i === 0 && file
                    ? ["Side profile", "Toe & stitching detail", "Heel detail"]
                    : ["Colorway preview"]
            ).map((label, j) => ({
                id: id * 100 + i * 10 + j + 1,
                productId: id,
                colorId: color.id,
                src,
                label,
                view: j === 1 ? "toe" : j === 2 ? "heel" : "side",
                available: !!(i === 0 && file),
            }));
        });
        if (id === 1) {
            images.splice(
                0,
                images.length,
                ...colors.flatMap((color, row) =>
                    ["Side profile", "Front three-quarter", "Rear three-quarter"].map(
                        (label, column) => ({
                            id: id * 100 + row * 10 + column + 1,
                            productId: id,
                            colorId: color.id,
                            src:
                                row === 0 && column === 0
                                    ? asset("src/images/customer/form-one-low.png")
                                    : asset("images/products/form-one-gallery.png"),
                            label,
                            view: "side",
                            available: true,
                            sample: !(row === 0 && column === 0),
                            spriteColumn: row === 0 && column === 0 ? null : column,
                            spriteRow: row === 0 && column === 0 ? null : row,
                        }),
                    ),
                ),
            );
        }
        const variants = colors.flatMap((color, ci) =>
            sizes.map((size) => ({
                id: id * 10000 + ci * 100 + size.id,
                productId: id,
                colorId: color.id,
                sizeId: size.id,
                sku: "SF-" + id + "-" + (ci + 1) + "-" + size.eu,
                price,
                stock:
                    id === 6
                        ? 0
                        : (size.eu + ci + id) % 5 === 0
                          ? 0
                          : id === 3
                            ? 2
                            : 3 + ((size.eu + ci) % 6),
            })),
        );
        return {
            id,
            slug,
            name,
            category,
            price,
            description,
            colors,
            images,
            variants,
            details:
                "Sample specifications: " +
                category.toLowerCase() +
                " silhouette, lace-up or easy-on construction, and a textured sole. Ready pairs are sold in the selected color and size; this style is not customizable.",
        };
    });
    window.SoleformData = {
        root: root.href,
        asset,
        sizes,
        products,
        async getProductBySlug(slug) {
            return products.find((p) => p.slug === slug) || null;
        },
        async getRelatedProducts(productId) {
            return products.filter((p) => p.id !== productId).slice(0, 3);
        },
        async getVariant(productId, colorId, sizeId) {
            return (
                products
                    .find((p) => p.id === productId)
                    ?.variants.find((v) => v.colorId === colorId && v.sizeId === sizeId) || null
            );
        },
        async getVariantById(id) {
            return products.flatMap((p) => p.variants).find((v) => v.id === id) || null;
        },
    };
})();
