<?php

require_once __DIR__ . '/paths.php';

function ready_checkout_url(int $variant, int $quantity): string
{
    return app_url('views/customer/checkout.php') . '?' . http_build_query(['variant' => $variant, 'quantity' => $quantity]);
}

function ready_order_url(int $id): string
{
    return app_url('views/customer/orders.php') . '?ready=' . $id;
}

function ready_order_number(int $id): string
{
    return 'VP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function ready_delivery_fee(): ?int
{
    $db=$GLOBALS['conn']??null;
    if($db instanceof PDO&&AdminOperations::enabled($db)){
        $shop=(new AdminSettings(new AdminOperations($db)))->get('shop',[]);
        if(isset($shop['delivery_centavos']))return (int)$shop['delivery_centavos'];
    }
    $fee = getenv('READY_PAIR_DELIVERY_CENTAVOS');
    $value = filter_var($fee, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    return $value === false ? null : $value;
}

