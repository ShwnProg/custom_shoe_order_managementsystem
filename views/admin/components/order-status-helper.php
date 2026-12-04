<?php
/**
 * Shared read-only Orders presentation helper.
 * Single status vocabulary (Sentence case + fixed semantic tone) across all
 * Orders list pages and Manage/Detail pages. Never modifies backend state.
 */

if (!function_exists('admin_order_status_badge')) {
    /**
     * Normalize an order or request state into [label, tone, needs_action].
     * Tones: 'warning' (needs action), 'neutral' (waiting for customer),
     *        'info' (in progress), 'success' (completed), 'danger' (closed).
     */
    function admin_order_status_badge(array $row): array
    {
        $kind = $row['kind'] ?? 'request';
        $source = $row['source'] ?? ($row['shoe_source'] ?? ($kind === 'ready' ? 'ready' : 'own'));
        $status = (string) ($row['status'] ?? '');
        $fulfillment = (string) ($row['fulfillment_status'] ?? ($row['fulfillment'] ?? 'unconfirmed'));
        $paymentMethod = (string) ($row['payment_method'] ?? 'card');
        $pendingPayments = (int) ($row['pending_payments'] ?? 0);
        $paid = $kind === 'ready' ? $status === 'paid' : !empty($row['payment_verified']);
        $workflowV1 = (int) ($row['workflow_version'] ?? 0) === 1;

        // Closed states (danger)
        if ($status === 'cancelled' || $fulfillment === 'cancelled') {
            return ['label' => 'Cancelled', 'tone' => 'danger', 'needs_action' => false];
        }
        if ($status === 'rejected') {
            return ['label' => 'Rejected', 'tone' => 'danger', 'needs_action' => false];
        }
        if ($status === 'declined' && $source !== 'studio') {
            return ['label' => 'Quote declined', 'tone' => 'danger', 'needs_action' => false];
        }

        // Completed states (success)
        if ($status === 'completed' || $fulfillment === 'completed') {
            return ['label' => 'Completed', 'tone' => 'success', 'needs_action' => false];
        }

        if(DeliveryWorkflow::paused($row))return ['label'=>DeliveryWorkflow::exceptionSummary($row)['label'],'tone'=>'warning','needs_action'=>($row['exception_status']??'')!=='returning'];
        // Pending payment verification always needs admin action (warning)
        if ($pendingPayments > 0 && !$paid) {
            return ['label' => 'Verify payment', 'tone' => 'warning', 'needs_action' => true];
        }

        // Waiting for customer states (neutral)
        if ($status === 'changes_requested') {
            return ['label' => 'Changes requested', 'tone' => 'neutral', 'needs_action' => false];
        }
        if ($kind === 'request' && $source === 'studio' && in_array($status, ['under_review', 'quoted', 'declined'], true)) {
            return ['label' => 'Checkout needed', 'tone' => 'neutral', 'needs_action' => false];
        }
        if ($status === 'quoted') {
            return ['label' => 'Quote sent', 'tone' => 'neutral', 'needs_action' => false];
        }

        // Reference review needs admin action (warning)
        if ($status === 'under_review') {
            return ['label' => 'Needs review', 'tone' => 'warning', 'needs_action' => true];
        }

        // Workflow v1 fulfillment stages
        if ($workflowV1) {
            if ($fulfillment === 'unconfirmed') {
                if ($paymentMethod === 'cod' || $paid) {
                    return ['label' => 'Needs confirmation', 'tone' => 'warning', 'needs_action' => true];
                }
                return ['label' => 'Awaiting payment', 'tone' => 'neutral', 'needs_action' => false];
            }
            if ($fulfillment === 'confirmed') {
                return ['label' => 'Confirmed', 'tone' => 'info', 'needs_action' => false];
            }
            if ($fulfillment === 'production') {
                return ['label' => 'In production', 'tone' => 'info', 'needs_action' => false];
            }
            if ($fulfillment === 'quality_check') {
                return ['label' => 'Quality check', 'tone' => 'info', 'needs_action' => false];
            }
            if ($fulfillment === 'packing') {
                return ['label' => 'Preparing shipment', 'tone' => 'info', 'needs_action' => false];
            }
            if ($fulfillment === 'shipped') {
                return ['label' => 'Shipped', 'tone' => 'info', 'needs_action' => false];
            }
            if ($fulfillment === 'delivered') {
                if (!$paid && $paymentMethod === 'cod' && $pendingPayments > 0) {
                    return ['label' => 'Verify payment', 'tone' => 'warning', 'needs_action' => true];
                }
                return ['label' => 'Delivered', 'tone' => 'info', 'needs_action' => false];
            }
        }

        // Legacy / non-v1 fulfillment & request states
        if ($status === 'shipped' || ($kind === 'ready' && $fulfillment === 'shipped')) {
            return ['label' => 'Shipped', 'tone' => 'info', 'needs_action' => false];
        }
        if ($status === 'ready_for_pickup' || ($kind === 'ready' && $fulfillment === 'pickup')) {
            return ['label' => 'Ready for pickup', 'tone' => 'neutral', 'needs_action' => false];
        }
        if ($status === 'in_production') {
            return ['label' => 'In production', 'tone' => 'info', 'needs_action' => false];
        }
        if ($status === 'quality_check') {
            return ['label' => 'Quality check', 'tone' => 'info', 'needs_action' => false];
        }

        if (!$paid && $status !== 'cod_pending' && $paymentMethod !== 'cod') {
            return ['label' => 'Awaiting payment', 'tone' => 'neutral', 'needs_action' => false];
        }

        if ($kind === 'request' && $source === 'own' && (empty($row['shoes_received']) || empty($row['shoes_inspected']))) {
            if (!empty($row['shoes_received'])) {
                return ['label' => 'Needs review', 'tone' => 'warning', 'needs_action' => true];
            }
            return ['label' => 'Awaiting drop-off', 'tone' => 'neutral', 'needs_action' => false];
        }

        if ($kind === 'request') {
            return ['label' => 'Ready for production', 'tone' => 'warning', 'needs_action' => true];
        }

        if ($fulfillment === 'packing') {
            return ['label' => 'Preparing shipment', 'tone' => 'info', 'needs_action' => false];
        }
        if ($fulfillment === 'confirmed') {
            return ['label' => 'Confirmed', 'tone' => 'info', 'needs_action' => false];
        }

        return ['label' => 'Needs confirmation', 'tone' => 'warning', 'needs_action' => true];
    }

    function admin_render_status_badge(array $badge): void
    {
        $tone = $badge['tone'] ?? 'neutral';
        $label = $badge['label'] ?? 'Pending';
        echo '<span class="ui-badge ui-badge--' . request_escape($tone) . '">' . request_escape($label) . '</span>';
    }
}
