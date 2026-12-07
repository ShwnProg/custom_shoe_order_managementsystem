<?php
/** @var array|null $order */
/** @var array|null $readyOrder */
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 */
require_once __DIR__ . '/order-status-helper.php';

$manageReady = (bool) $readyOrder;
$manageKind = $manageReady ? 'ready' : 'request';
/** @var array $manageOrder The caller has resolved one of the two order sources. */
$manageOrder = $manageReady ? $readyOrder : $order;
if (AdminOperations::enabled($conn)) {
    $manageOps = new AdminOperations($conn);
    $manageOrder = $manageOps->order($manageKind, (int) $manageOrder['id']);
    $manageWork = $manageOps->work($manageKind, $manageOrder);
    $manageReceived = $manageOps->totals($manageKind, (int) $manageOrder['id'])['received'];
    $managePending = (int) $manageOps->query("SELECT COUNT(*) FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'", [$manageKind, (int) $manageOrder['id']])->fetchColumn();
} else {
    $manageWork = ['fulfillment' => 'unconfirmed'];
    $manageReceived = $manageReady && $manageOrder['status'] === 'paid' ? (int) $manageOrder['total_centavos'] : 0;
    $managePending = 0;
}
$manageRules = OrderManagement::rules($manageKind, $manageOrder, $manageWork, $manageReceived);
$flowProgress = OrderPresentation::progress($manageKind, $manageOrder, $manageWork);
$manageStatus = (string) ($manageOrder['status'] ?? '');
$manageStage = (string) ($manageWork['fulfillment'] ?? 'unconfirmed');
$manageBadge = admin_order_status_badge([
    'kind' => $manageKind,
    'source' => $manageReady ? 'ready' : ($manageOrder['shoe_source'] ?? 'own'),
    'status' => $manageStatus,
    'fulfillment_status' => $manageStage,
    'payment_method' => $manageOrder['payment_method'] ?? 'card',
    'payment_verified' => $manageOrder['payment_verified'] ?? 0,
    'shoes_received' => $manageOrder['shoes_received'] ?? 0,
    'shoes_inspected' => $manageOrder['shoes_inspected'] ?? 0,
    'workflow_version' => $manageOrder['workflow_version'] ?? 0,
    'pending_payments' => $managePending,
    'exception_status'=>$manageWork['exception_status']??null,'exception_type'=>$manageWork['exception_type']??null,
]);

$categoryLabel = $manageRules['ready'] ? 'Ready-to-wear' : ($manageRules['studio'] ? '3D design' : 'Reference customization');

// Concise role-adapted summary for Admin (responsible role + current state, avoiding duplicate paragraphs).
$adminSummary = '';
if ($flowProgress['completed']) {
    $adminSummary = 'Order fulfilled and payment settled.';
} elseif (!$flowProgress['closed']) {
    if(DeliveryWorkflow::paused($manageWork)){$adminSummary=DeliveryWorkflow::exceptionSummary($manageWork)['description'];}
    elseif ($managePending > 0) {
        $managedCod = DeliveryWorkflow::managed($manageOrder) && ($manageOrder['payment_method'] ?? 'card') === 'cod' && $manageStage === 'delivered';
        $handler = $managedCod && !empty($manageWork['assignee']) ? 'Assigned Staff' : 'Admin';
        $adminSummary = $handler . ' · Payment entry awaiting verification.';
    } elseif (DeliveryWorkflow::managed($manageOrder) && ($manageReady || !in_array($manageStatus, ['under_review', 'changes_requested', 'quoted', 'declined'], true))) {
        if (!empty($manageWork['confirmed_at'])) {
            $handler = empty($manageWork['assignee']) ? 'Admin' : 'Assigned Staff';
            $stageText = ucfirst(str_replace('_', ' ', $manageStage));
            $adminSummary = $handler . ' · ' . $stageText . '.';
        } elseif (($manageOrder['payment_method'] ?? 'card') === 'cod' || $manageReceived >= (int) ($manageOrder['due_centavos'] ?? 0)) {
            $adminSummary = 'Admin · Ready to confirm and choose a handler.';
        } else {
            $adminSummary = 'Waiting for customer · Payment required before confirmation.';
        }
    } elseif (!$manageReady && $manageStatus === 'under_review' && !$manageRules['studio']) {
        $adminSummary = 'Admin action · Review design details and send a quote.';
    } elseif (in_array($manageStatus, ['quoted', 'changes_requested', 'awaiting_payment'], true) || ($manageRules['studio'] && $manageStatus === 'under_review')) {
        $adminSummary = 'Waiting for customer · Next step is with the customer.';
    } else {
        $adminSummary = 'Admin · ' . $manageRules['next'];
    }
}

$closedTitle = match ($manageStatus) {
    'rejected' => 'Request rejected',
    'declined' => 'Quote declined',
    default => 'Order cancelled',
};

// Preserve requirement flags for legacy (non-v1) custom orders without cluttering modern v1 orders.
$legacyChecks = null;
if (!$flowProgress['closed'] && !$flowProgress['completed'] && !$manageReady && !DeliveryWorkflow::managed($manageOrder) && in_array($manageStatus, ['accepted', 'in_production', 'quality_check'], true)) {
    $legacyChecks = ['Payment verified' => !empty($manageOrder['payment_verified'])];
    if ($manageRules['own']) {
        $legacyChecks['Shoes received'] = !empty($manageOrder['shoes_received']);
        $legacyChecks['Inspection passed'] = !empty($manageOrder['shoes_inspected']);
    }
    if ($manageStatus === 'quality_check') {
        $legacyChecks['QC passed'] = ($manageWork['qc_state'] ?? 'pending') === 'pass';
    }
}

$tracker = [
    'eyebrow' => $categoryLabel,
    'summary' => $adminSummary,
    'badge' => $manageBadge,
    'progress' => $flowProgress,
    'closedTitle' => $closedTitle,
    'closedCopy' => 'No further fulfillment actions are available for this order.',
    'checks' => $legacyChecks,
    'ariaLabel' => 'Order progress',
];
require __DIR__ . '/../../customer/components/order-tracker.php';
