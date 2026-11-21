<?php
$hints = [
    'requests' => 'Review designs, send quotes, and respond to revisions.',
    'payments' => 'Check accepted quotes and confirm payments.',
    'production' => 'Receive shoes, record inspections, and update workshop progress.',
    'fulfillment' => 'Manage shipping, pickup, and completed orders.',
];
$filters = CustomDesignRequests::ADMIN_FILTERS[$section];
?>
<section aria-label="<?= request_escape($sectionTitle) ?>">
    <div class="admin-section-heading"><p><?= request_escape($hints[$section]) ?></p></div>
    <form class="admin-filters" action="<?= request_escape(admin_request_url()) ?>" method="get">
        <?php if ($section !== 'requests'): ?><input type="hidden" name="view" value="<?= request_escape($section) ?>"><?php endif; ?>
        <div class="admin-field">
            <label for="admin-search">Search requests</label>
            <div class="admin-search"><?= customer_icon('search') ?><input id="admin-search" type="search" name="q" value="<?= request_escape($context['q'] ?? '') ?>" placeholder="Request number or customer name" maxlength="100"></div>
        </div>
        <div class="admin-field">
            <label for="admin-status">Status</label>
            <select name="status" id="admin-status">
                <?php foreach ($filters as $key => [$label]): ?>
                    <option value="<?= request_escape($key) ?>" <?= ($context['status'] ?? '') === $key ? 'selected' : '' ?>><?= request_escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-filter-actions">
            <button class="request-primary" type="submit">Apply</button>
            <?php if (isset($context['q']) || isset($context['status'])): ?><a class="admin-text-link" href="<?= request_escape(admin_request_url(['view' => $section])) ?>">Clear filters</a><?php endif; ?>
        </div>
    </form>
    <?php if ($rows): ?>
        <?php require __DIR__ . '/request-table.php'; ?>
    <?php else: ?>
        <div class="admin-empty">
            <h2>No matching requests</h2>
            <p><?= isset($context['q']) || isset($context['status']) ? 'Try another search or status.' : 'Requests will appear here when they reach this stage.' ?></p>
        </div>
    <?php endif; ?>
    <?php if ($page > 1 || $hasNext): ?>
        <nav class="admin-pagination" aria-label="Request pages">
            <?php if ($page > 1): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p' => $page > 2 ? $page - 1 : null] + $context)) ?>">Previous</a><?php endif; ?>
            <span>Page <?= $page ?></span>
            <?php if ($hasNext): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p' => $page + 1] + $context)) ?>">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

