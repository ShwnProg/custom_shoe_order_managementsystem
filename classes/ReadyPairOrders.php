<?php

final class ReadyPairOrders
{
    public const STATUSES = [
        'awaiting_payment' => 'Awaiting payment',
        'cod_pending' => 'Awaiting cash on delivery',
        'paid' => 'Paid',
        'cancelled' => 'Cancelled',
    ];
    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery (COD)',
        'gcash' => 'GCash',
        'card' => 'Credit or debit card',
    ];

    public static function canCancel(string $status): bool
    {
        return in_array($status, ['awaiting_payment', 'cod_pending'], true);
    }

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function selection(int $variantId, bool $lock = false): ?array
    {
        $suffix = $lock ? ' FOR UPDATE' : '';
        $row = $this->query(
            'SELECT v.id, v.sku, v.price, v.stock_quantity, p.id AS product_id, p.slug, p.name,
                    c.name AS color, s.eu_size
             FROM product_variants v
             JOIN products p ON p.id = v.product_id
             JOIN product_colors c ON c.id = v.color_id
             JOIN sizes s ON s.id = v.size_id
             WHERE v.id = ? AND p.is_active = 1' . $suffix,
            [$variantId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['unit_centavos'] = (int) round((float) $row['price'] * 100);
        return $row;
    }

    public function listForCustomer(int $user): array
    {
        return $this->query(
            'SELECT o.id, o.status, o.product_snapshot, o.quantity, o.total_centavos, o.created_at,
                    (SELECT COUNT(*) FROM ready_pair_order_items AS i WHERE i.order_id = o.id) AS item_count
             FROM ready_pair_orders o WHERE o.user_id = ? ORDER BY o.id DESC',
            [$user]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForCustomer(int $user, int $id): ?array
    {
        return $this->query('SELECT * FROM ready_pair_orders WHERE user_id = ? AND id = ?', [$user, $id])
            ->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(int $user, int $variantId, int $quantity, array $input, ?int $deliveryFee): int
    {
        return $this->createLines($user, [$variantId => $quantity], [$variantId => $input['unit_centavos'] ?? null], $input, $deliveryFee);
    }

    public function orderItems(array $order): array
    {
        $items = $this->query('SELECT * FROM ready_pair_order_items WHERE order_id = ? ORDER BY variant_id', [$order['id']])->fetchAll(PDO::FETCH_ASSOC);
        return $items ?: [$order];
    }

    public function selections(array $quantities, bool $lock = false): array
    {
        $lines = [];
        ksort($quantities, SORT_NUMERIC);
        foreach ($quantities as $variantId => $quantity) {
            $selection = $this->selection($variantId, $lock);
            if (!$selection || $quantity < 1 || $quantity > (int) $selection['stock_quantity']) {
                throw new DomainException('A selected size or quantity is no longer available. Review your cart and try again.');
            }
            $lines[$variantId] = $selection + ['quantity' => $quantity];
        }
        return $lines;
    }

    public function createLines(int $user, array $quantities, array $expectedPrices, array $input, ?int $deliveryFee): int
    {
        $key = $input['checkout_key'] ?? null;
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)) {
            throw new DomainException('Reopen checkout and try again.');
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            // Serialize submissions from separate sessions for the same customer.
            $this->query('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE', [$user])->fetchColumn();
            $existing = $this->query('SELECT id FROM ready_pair_orders WHERE user_id = ? AND checkout_key = ?', [$user, $key])->fetchColumn();
            if ($existing) {
                if ($ownsTransaction) $this->db->commit();
                return (int) $existing;
            }

            $lines = $this->selections($quantities, true);
            if (!$lines) {
                throw new DomainException('Choose an available pair to place an order.');
            }

            $method = $input['fulfillment'] ?? '';
            if ($method !== 'pickup' && !($method === 'delivery' && $deliveryFee !== null)) {
                throw new DomainException('Choose an available fulfillment method.');
            }
            $payment = $input['payment_method'] ?? null;
            if (!is_string($payment) || !isset(self::PAYMENT_METHODS[$payment])) {
                throw new DomainException('Choose a valid payment method.');
            }
            if ($payment === 'cod' && $method !== 'delivery') {
                throw new DomainException('Choose delivery to use Cash on Delivery.');
            }
            $delivery = $method === 'delivery' ? $deliveryFee : 0;
            $expectedFee = $method === 'delivery' ? ($input['delivery_centavos'] ?? null) : '0';
            $subtotal = 0;
            foreach ($lines as $variantId => $line) {
                if (($expectedPrices[$variantId] ?? null) !== (string) $line['unit_centavos']) {
                    throw new DomainException('The price changed. Review the updated total before placing your order.');
                }
                $subtotal += $line['unit_centavos'] * $line['quantity'];
            }
            if ($expectedFee !== (string) $delivery) {
                throw new DomainException('The price changed. Review the updated total before placing your order.');
            }

            $name = $this->field($input, 'contact_name', 120);
            $phone = $this->field($input, 'contact_phone', 32);
            if (!preg_match('/^\+?[\d ().-]+$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
                throw new DomainException('Enter a valid contact number.');
            }
            $address = $method === 'delivery' ? $this->field($input, 'delivery_address', 400) : null;
            $first = reset($lines);
            $total = $subtotal + $delivery;
            $status = $payment === 'cod' ? 'cod_pending' : 'awaiting_payment';
            $this->query(
                'INSERT INTO ready_pair_orders (user_id, variant_id, checkout_key, product_snapshot, quantity,
                     unit_centavos, subtotal_centavos, delivery_centavos, total_centavos, fulfillment, payment_method, status, contact_name, contact_phone, delivery_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$user, $first['id'], $key, $this->snapshot($first), array_sum($quantities),
                 $first['unit_centavos'], $subtotal, $delivery, $total, $method, $payment, $status, $name, $phone, $address]
            );
            $id = (int) $this->db->lastInsertId();
            foreach ($lines as $variantId => $line) {
                $this->query('INSERT INTO ready_pair_order_items (order_id, variant_id, product_snapshot, quantity, unit_centavos) VALUES (?, ?, ?, ?, ?)',
                    [$id, $variantId, $this->snapshot($line), $line['quantity'], $line['unit_centavos']]);
                if ($payment === 'cod') {
                    $this->query('UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE id = ?', [$line['quantity'], $variantId]);
                }
            }
            if ($ownsTransaction) $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($ownsTransaction) $this->db->rollBack();
            throw $error;
        }
    }

    private function snapshot(array $line): string
    {
        return json_encode(array_intersect_key($line, array_flip(['name', 'slug', 'sku', 'color', 'eu_size'])), JSON_THROW_ON_ERROR);
    }

    public function cancel(int $user, int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $order = $this->query(
                'SELECT id, variant_id, quantity, status FROM ready_pair_orders WHERE id = ? AND user_id = ? FOR UPDATE',
                [$id, $user]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$order || $order['status'] === 'cancelled') {
                $this->db->commit();
                return (bool) $order;
            }
            if (!self::canCancel($order['status'])) {
                throw new DomainException('This order can no longer be cancelled online.');
            }
            if ($order['status'] === 'cod_pending') {
                foreach ($this->orderItems($order) as $item) {
                    $this->query('UPDATE product_variants SET stock_quantity = stock_quantity + ? WHERE id = ?',
                        [$item['quantity'], $item['variant_id']]);
                }
            }
            $this->query("UPDATE ready_pair_orders SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP WHERE id = ?", [$id]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function field(array $input, string $key, int $limit): string
    {
        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        if ($value === '' || mb_strlen($value) > $limit) {
            throw new DomainException('Enter a valid ' . str_replace('_', ' ', $key) . '.');
        }
        return $value;
    }
}

