<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array|null $order
 * @var array|null $readyOrder
 */

/** @var array $flowRecord The caller has resolved one of the two order sources. */
$flowRecord = $readyOrder ?: $order;
$flowKind = $readyOrder ? 'ready' : 'request';
$flowWork = AdminOperations::enabled($conn) ? (new AdminOperations($conn))->work($flowKind, $flowRecord) : [];
$flowProgress = OrderPresentation::progress($flowKind, $flowRecord, $flowWork);
$flowAction = !empty($customerStage['action']);
$flowDescription = (string) ($customerStage['description'] ?? '');
$flowLabel = (string) ($customerStage['label'] ?? 'In progress');
$flowTarget = match ($flowLabel) {
    'Quote Ready' => '#order-quote',
    'Checkout Needed' => '#order-checkout',
    'Awaiting Payment' => '#payment-records-title',
    'Ready for Pickup', 'Awaiting Shoe Inspection' => '#fulfillment-title',
    'Changes Needed' => '#order-design',
    default => '',
};
if (DeliveryWorkflow::managed($flowRecord) && $flowKind === 'request' && $flowRecord['shoe_source'] === 'own' && empty($flowRecord['shoes_received']) && $flowLabel === 'Awaiting Shoe Inspection') {
    $flowTarget = '#order-quote';
}
$flowButton = match ($flowLabel) {
    'Quote Ready' => 'Review your quote',
    'Checkout Needed' => 'Continue to checkout',
    'Awaiting Payment' => 'View payment options',
    'Ready for Pickup' => 'View pickup details',
    'Awaiting Shoe Inspection' => DeliveryWorkflow::managed($flowRecord) ? 'View shipping instructions' : 'View drop-off details',
    'Changes Needed' => 'Review feedback',
    default => '',
};

$orderCategoryLabel = $flowKind === 'ready'
    ? 'Ready-to-wear'
    : (($flowRecord['shoe_source'] ?? '') === 'studio' ? '3D design' : 'Reference customization');

$closedTitle = match ($flowRecord['status'] ?? '') {
    'rejected' => 'Request rejected',
    'declined' => 'Quote declined',
    default => 'Order cancelled',
};

$badgeTone = !empty($flowProgress['closed'])
    ? 'danger'
    : (!empty($flowProgress['completed']) ? 'success' : ($flowAction ? 'warning' : 'info'));

$eyebrowText = (!empty($flowProgress['closed']) || !empty($flowProgress['completed']))
    ? $orderCategoryLabel
    : ($flowAction ? 'Action needed from you' : 'Waiting for VELTRA');

$tracker = [
    'eyebrow' => $eyebrowText,
    'summary' => !empty($flowProgress['closed']) ? '' : $flowDescription,
    'badge' => ['label' => $flowLabel, 'tone' => $badgeTone],
    'action' => ($flowAction && $flowTarget)
        ? ['href' => $flowTarget, 'label' => $flowButton]
        : ((!empty($flowProgress['closed']) || !empty($flowProgress['completed'])) ? ['href' => '#order-history', 'label' => 'View history'] : null),
    'progress' => $flowProgress,
    'closedTitle' => $closedTitle,
    'closedCopy' => $flowDescription,
    'cardClass' => 'flow-status-card',
    'ariaLabel' => 'Order progress',
];
require __DIR__ . '/order-tracker.php';
