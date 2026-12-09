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
    public const CHECKOUT_METHODS = ['card'=>'Credit or debit card', 'cod'=>'Cash on Delivery (COD)'];

    public static function checkoutMethods(PDO $db): array
    {
        return StripeCardPayments::available($db)?self::CHECKOUT_METHODS:['cod'=>self::CHECKOUT_METHODS['cod']];
    }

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
        $price=(new Catalog($this->db))->hasPriceOverride()?'COALESCE(v.price_override, p.base_price)':'v.price';
        $row = $this->query(
            'SELECT v.id, v.sku, '.$price.' AS price, v.stock_quantity, p.id AS product_id, p.slug, p.name,
                    c.name AS color, s.eu_size
             FROM product_variants v
             JOIN products p ON p.id = v.product_id
             JOIN product_colors c ON c.id = v.color_id
             JOIN sizes s ON s.id = v.size_id
             WHERE v.id = ? AND v.deleted_at IS NULL AND p.deleted_at IS NULL AND p.is_active = 1' . $suffix,
            [$variantId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['unit_centavos'] = (int) round((float) $row['price'] * 100);
        return $row;
    }

    public function listForCustomer(int $user): array
    {
        $work=AdminOperations::enabled($this->db)?"(SELECT fulfillment FROM admin_order_work w WHERE w.order_kind='ready' AND w.order_id=o.id)":"NULL";
        return $this->query(
            'SELECT o.id, o.status, o.product_snapshot, o.quantity, o.total_centavos, o.created_at, '.$work.' AS fulfillment_status,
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

    /** Admin callers authorize before using these read-only submitted-order queries. */
    public function adminQueue(string $status, string $search, int $limit, int $offset = 0, string $stage = ''): array
    {
        $ops=AdminOperations::enabled($this->db);$fulfillment=null;
        if($ops&&str_starts_with($status,'stage_')){$fulfillment=substr($status,6);if(!in_array($fulfillment,['unconfirmed','confirmed','packing','shipped','pickup','completed','dispatch'],true))throw new InvalidArgumentException('Unsupported fulfillment stage.');$status='';}
        if ($status !== '' && !isset(self::STATUSES[$status])) throw new InvalidArgumentException('Unsupported ready-to-wear status.');
        if (!in_array($stage,['','fulfillment','preparation'],true)) throw new InvalidArgumentException('Unsupported ready-to-wear stage.');
        $where = '1 = 1'; $params = [];
        if($fulfillment!==null){$where.=" AND o.status<>'cancelled' AND COALESCE((SELECT fulfillment FROM admin_order_work w WHERE w.order_kind='ready' AND w.order_id=o.id),'unconfirmed')=?";$params[]=$fulfillment;}
        if($fulfillment==='dispatch'){$params[count($params)-1]='packing';$where.=" AND o.status IN ('paid','cod_pending')";}
        if (in_array($stage,['fulfillment','preparation'],true)) $where .= " AND o.status IN ('cod_pending','paid')";
        if ($stage === 'preparation' && $ops) $where .= " AND COALESCE((SELECT fulfillment FROM admin_order_work w WHERE w.order_kind='ready' AND w.order_id=o.id),'unconfirmed') IN ('unconfirmed','confirmed','packing')";
        if ($status !== '') { $where .= ' AND o.status = ?'; $params[] = $status; }
        if ($search !== '') {
            $where .= " AND (LOCATE(?, CONCAT('VP-', LPAD(o.id, GREATEST(5,CHAR_LENGTH(o.id)), '0'))) > 0 OR LOCATE(?, CONCAT_WS(' ',u.firstname,u.lastname)) > 0)";
            array_push($params, $search, $search);
        }
        $limit=max(1,min(100,$limit)); $offset=max(0,$offset);
        $work=$ops?"(SELECT fulfillment FROM admin_order_work w WHERE w.order_kind='ready' AND w.order_id=o.id)":"NULL";
        return $this->query("SELECT o.*, u.firstname, u.lastname, u.email,
            $work AS fulfillment_status,
            (SELECT COUNT(*) FROM ready_pair_order_items i WHERE i.order_id=o.id) AS item_count
            FROM ready_pair_orders o JOIN users u ON u.user_id=o.user_id
            WHERE $where ORDER BY o.created_at DESC,o.id DESC LIMIT $limit OFFSET $offset",$params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForAdmin(int $id): ?array
    {
        return $this->query('SELECT o.*,u.firstname,u.lastname,u.email FROM ready_pair_orders o JOIN users u ON u.user_id=o.user_id WHERE o.id=?',[$id])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function adminCount(): int
    {
        return (int) $this->query('SELECT COUNT(*) FROM ready_pair_orders',[])->fetchColumn();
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
            if((int)$selection['unit_centavos']<1)throw new DomainException('This product is awaiting pricing and cannot be ordered yet.');
            $lines[$variantId] = $selection + ['quantity' => $quantity];
        }
        return $lines;
    }

    public function createLines(int $user, array $quantities, array $expectedPrices, array $input, ?int $deliveryFee): int
    {
        CustomerAccess::requireOwner($this->db,$user);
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
            if (DeliveryWorkflow::installed($this->db) && $method !== 'delivery') throw new DomainException('New orders require delivery.');
            if ($method !== 'pickup' && !($method === 'delivery' && $deliveryFee !== null)) {
                throw new DomainException('Choose an available fulfillment method.');
            }
            $payment = $input['payment_method'] ?? null;
            if (!is_string($payment) || !isset(self::checkoutMethods($this->db)[$payment])) {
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
            (new DeliveryWorkflow($this->db))->begin('ready',$id);
            foreach ($lines as $variantId => $line) {
                $this->query('INSERT INTO ready_pair_order_items (order_id, variant_id, product_snapshot, quantity, unit_centavos) VALUES (?, ?, ?, ?, ?)',
                    [$id, $variantId, $this->snapshot($line), $line['quantity'], $line['unit_centavos']]);
                // Card and COD both secure stock before accepting payment.
                $this->query('UPDATE product_variants SET stock_quantity = stock_quantity - ? WHERE id = ?', [$line['quantity'], $variantId]);
                Inventory::record($this->db,$variantId,(int)$line['stock_quantity'],(int)$line['stock_quantity']-$line['quantity'],$user,'order','Ready order stock reserved',['ready_order'=>$id]);
                if(AdminOperations::enabled($this->db))(new AdminOperations($this->db))->audit($user,'inventory',$variantId,'Ready order stock reserved',['quantity'=>(int)$line['stock_quantity']],['quantity'=>(int)$line['stock_quantity']-$line['quantity'],'ready_order'=>$id]);
            }
            if(AdminOperations::enabled($this->db)){
                $ops=new AdminOperations($this->db);$ops->work('ready',$ops->order('ready',$id),true);$ops->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind='ready' AND order_id=?",[$id]);(new OrderReservations($this->db))->deadline('ready',$id,$payment==='card');$ops->audit($user,'ready',$id,'Ready-to-wear order submitted',null,['quantity'=>array_sum($quantities),'total_centavos'=>$total]);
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

    public function cancel(int $user, int $id, ?string $reason = null): bool
    {
        if(AdminOperations::enabled($this->db)){
            $r=$this->findForCustomer($user,$id);if(!$r)return false;if($r['status']==='cancelled')return true;
            if(!$reason)throw new DomainException('Enter a cancellation reason in My Orders.');
            $ops=new AdminOperations($this->db);$w=$ops->work('ready',$r);$ops->act('ready',$id,$user,false,'cancel',['work_version'=>(string)$w['version'],'reason'=>$reason]);return true;
        }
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

