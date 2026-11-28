(function () {
    "use strict";
    const root = new URL("../../", document.currentScript.src);
    const asset = path => new URL(path, root).href;
    const node = document.getElementById("veltra-catalog");
    const { sizes, products } = node ? JSON.parse(node.textContent) : { sizes: [], products: [] };

    for (const product of products) {
        for (const color of product.colors) {
            const hasPhotos = product.images.some(image => image.colorId === color.id && image.available);
            if (product.customCover && color === product.colors[0] && !product.images.some(image => image.colorId === color.id && image.label === 'Color photo')) {
                product.images.unshift({ id: -color.id, colorId: color.id, src: product.cover, label: "Product cover", view: "side", available: true });
            } else if (!hasPhotos && !product.images.some(image => image.colorId === color.id)) {
                product.images.push({ id: -color.id, colorId: color.id, src: asset("images/products/placeholder.svg"), label: "Color preview", view: "side", available: false });
            }
        }
    }

    window.SoleformData = {
        root: root.href, asset, products, sizes,
        async getProductBySlug(slug) {
            return products.find(product => product.slug === slug) || null;
        },
        async getRelatedProducts(productId) {
            return products.filter(product => product.id !== productId).slice(0, 3);
        },
        async getVariant(productId, colorId, sizeId) {
            return products.find(product => product.id === productId)
                ?.variants.find(variant => variant.colorId === colorId && variant.sizeId === sizeId) || null;
        },
        async getVariantById(id) {
            return products.flatMap(product => product.variants).find(variant => variant.id === id) || null;
        },
    };
})();
