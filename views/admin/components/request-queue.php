<?php
$filters = admin_request_filters($section);
?>
<section aria-label="<?= request_escape($sectionTitle) ?>">
    <?php if(in_array($section,['production','fulfillment'],true)): ?><div class="admin-section-heading"><h2><?= $section==='production'?'Custom shoe production':'Custom shoe fulfillment' ?></h2><p><?= $section==='production'?'Receive customer shoes, start paid jobs, and complete quality checks.':'Manage quality-approved orders, dispatch, pickup, and completion.' ?></p></div><?php elseif($section==='payments'): ?><div class="admin-section-heading admin-section-heading--split"><div><h2>Submitted entries</h2><p>Review payment and refund records that require staff verification.</p></div><a class="request-secondary" href="<?= request_escape(admin_request_url(['view'=>'payments'])) ?>">All payment orders</a></div><?php endif; ?>
    <form class="admin-filters" action="<?= request_escape(admin_request_url()) ?>" method="get">
        <?php if ($section !== 'requests'): ?><input type="hidden" name="view" value="<?= request_escape($section) ?>"><?php endif; ?>
        <div class="admin-field">
            <label for="admin-search"><?= $section==='payments'&&($context['status']??'')==='entries'?'Search entries':($section === 'requests' ? 'Search requests' : 'Search orders') ?></label>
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
    <?php if (isset($context['q']) || isset($context['status'])): ?><p class="admin-filter-feedback">Filtered by <?= isset($context['q'])?'&ldquo;'.request_escape($context['q']).'&rdquo;':'' ?><?= isset($context['q'],$context['status'])?' &middot; ':'' ?><?= isset($context['status'])?request_escape($filters[$context['status']][0]):'' ?></p><?php endif; ?>
    <?php if ($rows): ?>
        <div class="admin-results-bar"><p><strong><?= count($rows) ?></strong> records on this page</p><p>Page <?= (int)$page ?></p></div>
        <?php require __DIR__ . (($context['status']??'')==='entries'&&$section==='payments'?'/payment-entries.php':'/request-table.php'); ?>
    <?php else: ?>
        <div class="admin-empty">
            <h2><?= $section==='payments'&&($context['status']??'')==='entries'?'No entries to review':(isset($context['q'])||isset($context['status'])?($section==='studio'?'No matching 3D design orders':'No matching requests'):match($section){'studio'=>'No 3D design orders yet','production'=>'No orders awaiting production','fulfillment'=>'No orders awaiting fulfillment','payments'=>'No payments awaiting review',default=>'No customization requests yet'}) ?></h2>
            <p><?= isset($context['q'])||isset($context['status'])?'Try another search or clear the filters.':'New records will appear here when they reach this stage.' ?></p>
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

