<?php

function order_status_config(string $status): array
{
    $key = strtolower(trim($status));
    $statuses = [
        'submitted' => ['label' => 'Submitted', 'tone' => 'info'],
        'approved' => ['label' => 'Approved', 'tone' => 'info'],
        'payment verified' => ['label' => 'Payment verified', 'tone' => 'success'],
        'in production' => ['label' => 'In production', 'tone' => 'production'],
        'completed' => ['label' => 'Completed', 'tone' => 'success'],
        'shipped' => ['label' => 'Shipped', 'tone' => 'info'],
        'delivered' => ['label' => 'Delivered', 'tone' => 'success'],
        'cancelled' => ['label' => 'Cancelled', 'tone' => 'danger'],
    ];

    return $statuses[$key] ?? ['label' => $status, 'tone' => 'info'];
}

function render_status_badge(string $status): void
{
    $config = order_status_config($status);
    ?>
    <span class="status-badge status-badge--<?= htmlspecialchars($config['tone'], ENT_QUOTES, 'UTF-8') ?>">
        <span aria-hidden="true"></span><?= htmlspecialchars($config['label'], ENT_QUOTES, 'UTF-8') ?>
    </span>
    <?php
}
