<?php require_once __DIR__ . '/../../customer/components/request-status.php'; ?>
<section class="admin-queue" aria-label="Request results">
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table">
            <thead>
                <tr>
                    <th scope="col"><?= $section === 'studio' ? 'Order' : 'Request' ?></th>
                    <th scope="col">Customer</th>
                    <th scope="col"><?= $section === 'studio' ? 'Design &amp; model' : 'Shoe &amp; source' ?></th>
                    <th scope="col"><?= ['payments'=>'Payment status','production'=>'Production stage','fulfillment'=>'Fulfillment stage'][$section]??'Status' ?></th>
                    <th scope="col" class="ui-num">Updated</th>
                    <th scope="col" class="ui-num"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row):
                    $requestId = (int) $row['id'];
                    $requestNumber = request_number($requestId);
                    $rowContext = $section === 'dashboard' ? ['view'=>$row['shoe_source'] === 'studio' ? 'studio' : 'requests'] : $context;
                    $requestUrl = admin_request_url($rowContext, $requestId);
                    $name = trim($row['firstname'] . ' ' . $row['lastname']) ?: $row['email'];
                    $shoe = json_decode($row['shoe_snapshot'] ?? 'null', true);
                    $updated = new DateTimeImmutable($row['updated_at']);
                    $sourceLabel = ['own' => 'Customer-owned', 'catalog' => 'Catalog customization', 'studio' => '3D Design Order'][$row['shoe_source']] ?? 'Unclassified source';
                    $shoeTitle = !empty($shoe['name']) ? (string)$shoe['name'] : $sourceLabel;
                    $shoeSub = !empty($shoe['template_name']) && $shoe['template_name'] !== $shoeTitle ? ($shoe['template_name'] . ' · ' . $sourceLabel) : (!empty($shoe['name']) ? $sourceLabel : '');
                ?>
                <tr class="admin-queue-row" data-row-href="<?= request_escape($requestUrl) ?>">
                    <td>
                        <a class="ui-ref-link" href="<?= request_escape($requestUrl) ?>"><?= request_escape($requestNumber) ?></a>
                        <?php if ($section === 'payments' && $row['quote_total'] !== null): ?><small><?= request_money((int) $row['quote_total']) ?></small><?php endif; ?>
                    </td>
                    <td><?= request_escape($name) ?></td>
                    <td>
                        <div class="ui-item-cell">
                            <?php if ($row['shoe_source'] === 'studio'): ?><img class="ui-item-thumb" src="<?= request_escape(request_image_url('reference',$requestId)) ?>" alt="Submitted 3D design preview" loading="lazy"><?php endif; ?>
                            <div class="ui-item-copy">
                                <strong><?= request_escape($shoeTitle) ?></strong>
                                <?php if ($shoeSub !== ''): ?><small><?= request_escape($shoeSub) ?></small><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if ($section === 'payments'): ?>
                            <span class="request-status" data-status="<?= $row['payment_verified'] ? 'completed' : 'under_review' ?>"><?= $row['payment_verified'] ? 'Verified' : 'Awaiting verification' ?></span>
                        <?php else: ?>
                            <?php render_request_status($row['status'],$row['shoe_source']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="ui-num"><time datetime="<?= request_escape($updated->format(DateTimeInterface::ATOM)) ?>"><?= request_escape($updated->format('M j, Y')) ?></time></td>
                    <td class="ui-num"><a class="ui-btn--secondary" href="<?= request_escape($requestUrl) ?>" aria-label="View <?= $section === 'studio' ? 'order' : 'request' ?> <?= request_escape($requestNumber) ?>">Manage</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
