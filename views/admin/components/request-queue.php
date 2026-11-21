<?php
$filters = admin_request_filters($section);
?>
<section aria-label="<?= request_escape($sectionTitle) ?>">
    <form class="admin-filters" action="<?= request_escape(admin_request_url()) ?>" method="get">
        <?php if ($section !== 'requests'): ?><input type="hidden" name="view" value="<?= request_escape($section) ?>"><?php endif; ?>
        <div class="admin-field">
            <label for="admin-search"><?= $section==='payments'&&($context['status']??'')==='entries'?'Search entries':($section === 'studio' ? 'Search orders' : 'Search requests') ?></label>
            <div class="admin-search"><?= customer_icon('search') ?><input id="admin-search" type="search" name="q" value="<?= request_escape($context['q'] ?? '') ?>" placeholder="Request number or customer name" maxlength="100"></div>
        </div>
        <div class="admin-field">
            <label for="admin-status"><?= ['payments'=>'Payment status','production'=>'Production stage','fulfillment'=>'Fulfillment stage'][$section]??'Request status' ?></label>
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
        <?php require __DIR__ . (($context['status']??'')==='entries'&&$section==='payments'?'/payment-entries.php':'/request-table.php'); ?>
    <?php else: ?>
        <div class="admin-empty">
            <h2><?= $section==='payments'&&($context['status']??'')==='entries'?'No entries to review':($section === 'studio' ? 'No matching 3D design orders' : 'No matching requests') ?></h2>
            <?php if(isset($context['q'])): ?><p>Try another search.</p><?php endif; ?>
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

