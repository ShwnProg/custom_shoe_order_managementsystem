<?php if(!AdminOperations::enabled($conn)): ?><p class="request-notice">Ready-made operations need migration 020. Existing records remain available for review.</p><?php endif; ?>
<?php require __DIR__ . '/../../customer/components/ready-order-detail.php'; ?>
