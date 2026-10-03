<?php

function render_customer_page_header(
    string $eyebrow,
    string $title,
    string $description,
    ?array $meta = null
): void {
    $metaAttributes = $meta['attributes'] ?? [];
    ?>
    <header class="customer-page-header">
        <div class="customer-container customer-page-header__inner">
            <p class="customer-page-header__eyebrow"><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></p>
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="customer-page-header__description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
            <span class="customer-page-header__wordmark" aria-hidden="true">SOLEFORM</span>
            <?php if ($meta !== null): ?>
                <p class="customer-page-header__meta"<?php foreach ($metaAttributes as $name => $value): ?> <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?><?= $value === true ? '' : '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"' ?><?php endforeach; ?>><?= htmlspecialchars($meta['text'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    </header>
    <?php
}
