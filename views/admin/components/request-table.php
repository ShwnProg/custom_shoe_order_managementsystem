<?php require_once __DIR__ . '/../../customer/components/request-status.php'; ?>
<section class="admin-queue" aria-label="Request results">
    <div class="admin-queue-head admin-queue-grid" aria-hidden="true">
        <span><?= $section === 'studio' ? 'Order reference' : 'Request' ?></span><span>Customer</span><span><?= $section === 'studio' ? 'Template / preview' : 'Shoe source' ?></span>
        <span><?= ['payments'=>'Payment status','production'=>'Production stage','fulfillment'=>'Fulfillment stage'][$section]??'Request status' ?></span><span>Last update</span><span></span>
    </div>
    <ul class="admin-queue-list">
        <?php foreach ($rows as $row):
            $requestId = (int) $row['id'];
            $requestNumber = request_number($requestId);
            $rowContext = $section === 'dashboard' ? ['view'=>$row['shoe_source'] === 'studio' ? 'studio' : 'requests'] : $context;
            $requestUrl = admin_request_url($rowContext, $requestId);
            $name = trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email'];
            $shoe = json_decode($row['shoe_snapshot'] ?? 'null', true);
            $updated = new DateTimeImmutable($row['updated_at']);
        ?>
        <li class="admin-queue-row admin-queue-grid">
            <div class="admin-queue-id">
                <a href="<?= request_escape($requestUrl) ?>"><?= request_escape($requestNumber) ?></a>
                <?php if ($section === 'payments' && $row['quote_total'] !== null): ?><small><?= request_money((int) $row['quote_total']) ?></small><?php endif; ?>
            </div>
            <div class="admin-queue-customer"><span class="sr-only">Customer </span><?= request_escape($name) ?></div>
            <div class="admin-queue-shoe">
                <span class="sr-only">Shoe source </span><?= ['own' => 'Customer-owned', 'catalog' => 'Catalog customization', 'studio' => '3D Design Order'][$row['shoe_source']] ?? 'Unclassified source' ?>
                <?php if (!empty($shoe['name'])): ?><small><?= request_escape($shoe['template_name'] ?? $shoe['name']) ?></small><?php endif; ?>
                <?php if ($row['shoe_source'] === 'studio'): ?><img class="admin-order-preview" src="<?= request_escape(request_image_url('reference',$requestId)) ?>" alt="Submitted 3D design preview" loading="lazy"><?php endif; ?>
            </div>
            <div class="admin-queue-status">
                <?php if ($section === 'payments'): ?>
                    <span class="request-status" data-status="<?= $row['payment_verified'] ? 'completed' : 'under_review' ?>"><?= $row['payment_verified'] ? 'Verified' : 'Awaiting verification' ?></span>
                <?php else: ?>
                    <?php render_request_status($row['status']); ?>
                <?php endif; ?>
            </div>
            <time class="admin-queue-date" datetime="<?= request_escape($updated->format(DateTimeInterface::ATOM)) ?>"><span class="sr-only">Last update </span><?= request_escape($updated->format('M j, Y')) ?></time>
            <a class="admin-row-link" href="<?= request_escape($requestUrl) ?>" aria-label="View <?= $section === 'studio' ? 'order' : 'request' ?> <?= request_escape($requestNumber) ?>"><?= $section === 'studio' ? 'View Order' : 'View Request' ?> <?= customer_icon('chevron') ?></a>
        </li>
        <?php endforeach; ?>
    </ul>
</section>

