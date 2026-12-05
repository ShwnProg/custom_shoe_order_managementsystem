<?php
/**
 * View context supplied by the including page/controller.
 * @var string $productShopUrl
 */
?>
<noscript
    ><p class="container">
        Enable JavaScript to view product variants and purchase controls.
        <a href="<?= htmlspecialchars($productShopUrl, ENT_QUOTES, 'UTF-8') ?>">Return to shop</a>.
    </p></noscript
>
<main id="main-content" class="shop-page product-page">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a data-shop-link="" href="<?= htmlspecialchars($productShopUrl, ENT_QUOTES, 'UTF-8') ?>">Customize &amp; Shop</a><span aria-hidden="true">/</span
            ><span id="crumb-category">Low Top</span><span aria-hidden="true">/</span
            ><span id="crumb-name" aria-current="page">Classic Low-Top Sneaker</span>
        </nav>
        <div id="product-error" class="empty-product" hidden>
            <p class="eyebrow">VELTRA / SHOP</p>
            <h1>Pair not found.</h1>
            <p>This style may no longer be available. Find your next everyday pair in the shop.</p>
            <a data-shop-link="" href="<?= htmlspecialchars($productShopUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-primary">Back to shop</a>
        </div>
        <section id="product-content" class="product-layout" aria-label="Product details" hidden>
            <div class="gallery">
                <button
                    class="gallery-main"
                    id="enlarge"
                    type="button"
                    aria-label="Enlarge product image"
                >
                    <img id="main-image" width="1536" height="1024" alt="" /><span
                        class="zoom-hint"
                        aria-hidden="true"
                        >↗</span
                    >
                </button>
                <div id="thumbnails" class="thumbnails" aria-label="Product views"></div>
                <p id="gallery-caption" class="gallery-caption"></p>
            </div>
            <div class="product-info">
                <p id="product-category" class="eyebrow"></p>
                <h1 id="product-name"></h1>
                <p id="product-price" class="detail-price" aria-live="polite" aria-atomic="true"></p><p id="price-help" class="field-help"></p>
                <p id="product-description" class="product-description"></p>
                <p class="ready-note">Ready-to-wear shoes · Order as shown</p>
                <fieldset class="color-field">
                    <legend>Color <span id="color-name"></span></legend>
                    <div id="colors" class="color-options"></div>
                </fieldset>
                <fieldset class="size-field" aria-describedby="size-help selection-error">
                    <legend>Select Size</legend>
                    <button class="size-guide-link" id="guide-open" type="button">
                        Size Guide ↗
                    </button>
                    <div class="sizes" id="sizes"></div>
                    <p class="field-help" id="size-help">
                        Crossed-out sizes are unavailable in this color.
                    </p>
                </fieldset>
                <div class="quantity-stock">
                    <div>
                        <label for="quantity">Quantity</label>
                        <div class="quantity-control">
                            <button type="button" id="qty-minus" aria-label="Decrease quantity">
                                −</button
                            ><input
                                id="quantity"
                                type="number"
                                inputmode="numeric"
                                min="1"
                                max="1"
                                value="1"
                            /><button type="button" id="qty-plus" aria-label="Increase quantity">
                                +
                            </button>
                        </div>
                    </div>
                    <p id="availability" class="availability" aria-live="polite">
                        Select a size to check stock
                    </p>
                </div>
                <p id="selection-error" class="inline-error" role="alert"></p>
                <div class="purchase-actions">
                    <button type="button" class="btn-primary" id="add-cart">
                        Add to Cart <span aria-hidden="true">↗</span></button
                    ><button type="button" class="buy-now" id="buy-now">Buy Now</button>
                </div>
                <p id="cart-feedback" class="cart-feedback" role="status" aria-live="polite"></p>
                <p class="product-customization-note"><a id="request-customization" href="<?= htmlspecialchars(storefront_url('design-request', ['product' => is_string($_GET['slug'] ?? null) ? $_GET['slug'] : 'form-one-low']), ENT_QUOTES, 'UTF-8') ?>">Request customization ↗</a><small>Upload a reference for this pair. VELTRA will send a quote before payment.</small></p>
            </div>
        </section>
        <section
            hidden
            aria-label="Product information"
            class="product-accordions"
            id="product-information"
        >
            <details open>
                <summary>Product Details</summary>
                <p id="product-details"></p>
            </details>
            <details>
                <summary>Materials &amp; Care</summary>
                <p>
                    Sample care notes: brush away loose dirt and spot clean with a soft, damp cloth.
                    Air dry away from direct heat. Confirm final materials and care instructions
                    before publishing.
                </p>
            </details>
            <details>
                <summary>Delivery &amp; Returns</summary>
                <p>
                    Delivery options, fees, and return eligibility will be confirmed at checkout.
                    Sample content — replace with the store's approved delivery and returns policy.
                </p>
            </details>
        </section>
        <section
            class="related-section"
            id="related-section"
            aria-labelledby="related-title"
            hidden
        >
            <div class="related-heading">
                <div>
                    <p class="eyebrow">THE EVERYDAY COLLECTION</p>
                    <h2 id="related-title">You May Also Like</h2>
                </div>
                <a data-shop-link="" href="<?= htmlspecialchars($productShopUrl, ENT_QUOTES, 'UTF-8') ?>">Explore all pairs ↗</a>
            </div>
            <ul class="product-grid" id="related-products"></ul>
        </section>
        <footer class="product-footer">
            <span>VELTRA</span>
            <p>Made for your everyday.</p>
            <a data-shop-link="" href="<?= htmlspecialchars($productShopUrl, ENT_QUOTES, 'UTF-8') ?>">Back to shop ↑</a>
        </footer>
    </div>
</main>
<dialog id="size-guide" aria-labelledby="guide-title">
    <div class="dialog-heading">
        <h2 id="guide-title">Find your fit.</h2>
        <button type="button" data-close="" aria-label="Close size guide">×</button>
    </div>
    <p>Sample size guide</p>
    <p>
        Measure heel to longest toe while standing. These are illustrative foot lengths, not
        verified product measurements.
    </p>
    <table>
        <caption>
            Sample foot length in centimeters
        </caption>
        <thead>
            <tr>
                <th scope="col">Size</th>
                <th scope="col">Foot length (cm)</th>
            </tr>
        </thead>
        <tbody id="guide-rows"></tbody>
    </table>
    <p>Between sizes? Confirm the fit with VELTRA before ordering.</p>
</dialog>
<dialog id="image-viewer" class="image-viewer" aria-labelledby="viewer-title">
    <div class="dialog-heading">
        <h2 id="viewer-title">Product view</h2>
        <button type="button" data-close="" aria-label="Close enlarged image">×</button>
    </div>
    <div class="viewer-image"><img id="viewer-image" alt="" /></div>
    <p id="viewer-caption"></p>
</dialog>
<dialog id="static-cart" aria-labelledby="cart-title">
    <div class="dialog-heading">
        <h2 id="cart-title">Your cart</h2>
        <button type="button" data-close="" aria-label="Close cart">×</button>
    </div>
    <div id="static-cart-content"></div>
    <p>Prototype cart · No payment or order processing.</p>
</dialog>
