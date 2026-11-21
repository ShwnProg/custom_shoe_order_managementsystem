<?php
$cards = [
    ['review', 'New requests', 'bag', ['status' => 'review']],
    ['payment', 'Payments to verify', 'shield', ['view' => 'payments']],
    ['inspection', 'Shoes to inspect', 'check', ['view' => 'production', 'status' => 'inspection']],
    ['production', 'Orders in production', 'settings', ['view' => 'production', 'status' => 'working']],
];
?>
<section class="admin-overview" aria-labelledby="overview-title">
    <div class="admin-section-heading"><h2 id="overview-title">Work overview</h2><p>See which requests need attention.</p></div>
    <div class="admin-cards">
        <?php foreach ($cards as [$key, $label, $icon, $destination]): ?>
            <a class="admin-card" href="<?= request_escape(admin_request_url($destination)) ?>">
                <span class="admin-card-icon"><?= customer_icon($icon) ?></span>
                <strong class="admin-card-count"><?= (int) $counts[$key] ?></strong>
                <span class="admin-card-label"><?= request_escape($label) ?><?= customer_icon('arrow') ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<section class="admin-activity" aria-labelledby="activity-title">
    <div class="admin-section-heading admin-section-heading--split">
        <h2 id="activity-title">Recently updated</h2>
        <a class="admin-text-link" href="<?= request_escape(admin_request_url()) ?>">View all requests <?= customer_icon('arrow') ?></a>
    </div>
    <?php if ($rows): ?>
        <?php require __DIR__ . '/request-table.php'; ?>
    <?php else: ?>
        <div class="admin-empty"><p>New requests and status updates will appear here.</p></div>
    <?php endif; ?>
</section>

