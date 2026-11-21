<section aria-label="Ready-Made Orders">
    <form class="admin-filters" action="<?= request_escape(admin_request_url()) ?>" method="get">
        <input type="hidden" name="view" value="ready">
        <div class="admin-field"><label for="admin-search">Search orders</label><div class="admin-search"><?= customer_icon('search') ?><input id="admin-search" type="search" name="q" maxlength="100" value="<?= request_escape($context['q'] ?? '') ?>" placeholder="Order number or customer name"></div></div>
        <div class="admin-field"><label for="admin-status">Payment / fulfillment status</label><select id="admin-status" name="status">
            <?php foreach (admin_request_filters('ready') as $key=>[$label]): ?><option value="<?= request_escape($key) ?>" <?= ($context['status']??'')===$key?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?>
        </select></div>
        <div class="admin-filter-actions"><button class="request-primary" type="submit">Apply</button><?php if(isset($context['q'])||isset($context['status'])): ?><a href="<?= request_escape(admin_request_url(['view'=>'ready'])) ?>">Clear filters</a><?php endif; ?></div>
    </form>
    <?php require __DIR__ . '/ready-table.php'; ?>
    <?php if($page>1||$hasNext): ?><nav class="admin-pagination" aria-label="Ready-made order pages">
        <?php if($page>1): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p'=>$page>2?$page-1:null]+$context)) ?>">Previous</a><?php endif; ?>
        <span>Page <?= (int)$page ?></span>
        <?php if($hasNext): ?><a class="request-secondary" href="<?= request_escape(admin_request_url(['p'=>$page+1]+$context)) ?>">Next</a><?php endif; ?>
    </nav><?php endif; ?>
</section>
