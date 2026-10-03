<?php
/** @var array $savedItem */
$isDraft = ($savedItem['type'] ?? '') === 'customization_draft'
    && ($savedItem['customizationStatus'] ?? '') === 'draft'
    && !empty($savedItem['customizationId']);
$itemName = (string) ($savedItem['name'] ?? 'Saved shoe');
$actionLabel = $isDraft ? 'Continue design' : 'View shoe';
$actionUrl = app_url((string) ($savedItem['actionUrl'] ?? 'views/customer/collection.php'));
?>
<article
    class="saved-item-card"
    data-saved-item
    data-saved-item-id="<?= htmlspecialchars((string) $savedItem['id'], ENT_QUOTES, 'UTF-8') ?>"
    data-saved-item-type="<?= htmlspecialchars((string) $savedItem['type'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="saved-item-card__visual">
        <a href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($actionLabel . ': ' . $itemName, ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= htmlspecialchars(app_url((string) $savedItem['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($itemName . ' shoe', ENT_QUOTES, 'UTF-8') ?>">
        </a>
        <button
            class="saved-item-card__remove"
            type="button"
            aria-label="Remove <?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?> from saved designs"
            aria-pressed="true"
            title="Remove from saved designs"
            data-remove-saved-item>
            <?= customer_icon('heart') ?>
        </button>
    </div>
    <div class="saved-item-card__body">
        <p class="saved-item-card__meta">
            <?php if ($isDraft): ?><span>Draft</span><i aria-hidden="true"></i><?php endif; ?>
            <?= htmlspecialchars((string) $savedItem['productName'], ENT_QUOTES, 'UTF-8') ?>
        </p>
        <h2><a href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8') ?></a></h2>
        <p class="saved-item-card__activity"><?= htmlspecialchars((string) $savedItem['activity'], ENT_QUOTES, 'UTF-8') ?></p>
        <a class="saved-item-card__action" href="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') ?> <?= customer_icon('arrow') ?>
        </a>
    </div>
</article>
