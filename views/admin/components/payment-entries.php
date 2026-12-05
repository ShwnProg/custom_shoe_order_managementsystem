<div class="ops-table-wrap"><table class="ops-table admin-compact-table"><caption class="sr-only">Submitted payment and refund entries awaiting review</caption><thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Entry</th><th scope="col" class="admin-number">Amount</th><th scope="col">Submitted</th></tr></thead><tbody>
<?php
/**
 * View context supplied by the including page/controller.
 * @var array $rows
 */
 foreach($rows as $entry): ?>
<tr><td><a class="request-link" href="<?= request_escape(admin_request_url(AdminDashboard::context($entry),(int)$entry['id'])) ?>"><?= request_escape(AdminDashboard::reference($entry)) ?></a><small><?= request_escape(AdminDashboard::type($entry)) ?></small></td><td><?= request_escape($entry['firstname'].' '.$entry['lastname']) ?></td><td><?= request_escape(ucfirst($entry['entry_kind']).' #'.$entry['payment_id']) ?></td><td class="admin-number"><?= request_money((int)$entry['amount_centavos']) ?></td><td><?= request_escape(date('M j, Y',strtotime($entry['relevant_date']))) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
