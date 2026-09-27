<?php
/** @var array $summary */
?>
<article class="order-summary-card">
    <p><?= htmlspecialchars($summary['label'], ENT_QUOTES, 'UTF-8') ?></p>
    <strong><?= (int) $summary['value'] ?></strong>
    <span><?= htmlspecialchars($summary['description'], ENT_QUOTES, 'UTF-8') ?></span>
</article>
