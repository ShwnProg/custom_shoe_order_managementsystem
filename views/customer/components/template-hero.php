<?php
/**
 * View context supplied by the including page/controller.
 * @var array $templates
 */
?>
<section class="template-hero">
    <div class="customer-container template-hero__grid">
        <div class="template-hero__copy">
            <p class="overline">THE VELTRA COLLECTION</p>
            <h1>Find your<br>next pair.</h1>
            <p>Choose a style to order as shown, or personalize the materials, colors, and finishing details.</p>
            <div class="button-row">
                <a class="button button--dark" href="#shoe-collection">Browse collection <?= customer_icon('arrow') ?></a>
                <a class="button button--light" href="#saved-design">Continue saved design</a>
            </div>
        </div>
        <div class="template-hero__visual" aria-label="Featured customizable shoe silhouette">
            <span>FORM 01 <small>A CUSTOMIZABLE FOUNDATION</small></span>
            <img src="<?= htmlspecialchars(app_url($templates[0]['image']), ENT_QUOTES, 'UTF-8') ?>" alt="Classic Low-Top Sneaker shoe">
            <p><strong><?= count($templates) ?></strong><span>styles to explore</span></p>
        </div>
    </div>
</section>
