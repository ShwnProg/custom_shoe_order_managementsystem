<?php

final class TemplateInventory
{
    private static array $installedCache = [];

    public function __construct(private PDO $db) {}

    public static function installed(PDO $db): bool
    {
        $key = spl_object_id($db);
        if (!array_key_exists($key, self::$installedCache)) {
            self::$installedCache[$key] = (bool) $db->query(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='template_size_stock'"
            )->fetchColumn();
        }
        return self::$installedCache[$key];
    }

    public static function clearCache(): void
    {
        self::$installedCache = [];
    }

    public static function baseCatalog(): array
    {
        return json_decode(
            file_get_contents(__DIR__ . '/../assets/models/studio-catalog.json'),
            true,
            flags: JSON_THROW_ON_ERROR
        );
    }

    public static function validTemplateSize(int $templateId, int $euSize): bool
    {
        foreach (self::baseCatalog()['templates'] ?? [] as $tpl) {
            if ((int) ($tpl['id'] ?? 0) !== $templateId) {
                continue;
            }
            foreach ($tpl['sizes'] ?? [] as $size) {
                if ((int) ($size['value'] ?? 0) === $euSize) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function stockMap(PDO $db): array
    {
        if (!self::installed($db)) {
            return [];
        }
        $rows = $db->query(
            'SELECT id, template_id, eu_size, stock_quantity, version FROM template_size_stock ORDER BY template_id, eu_size'
        )->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['template_id']][(int) $row['eu_size']] = [
                'id' => (int) $row['id'],
                'stock_quantity' => (int) $row['stock_quantity'],
                'version' => (int) $row['version'],
            ];
        }
        return $map;
    }

    public static function record(
        PDO $db,
        int $templateId,
        int $euSize,
        int $before,
        int $after,
        ?int $actor,
        string $source,
        string $reason,
        array $context = [],
        ?string $key = null
    ): void {
        if (!self::installed($db)) {
            return;
        }
        if (!$db->inTransaction()) {
            throw new LogicException('Template inventory history requires the stock transaction.');
        }
        if ($before === $after && $source !== 'opening' && $source !== 'initial') {
            return;
        }
        $q = $db->prepare(
            'INSERT INTO template_inventory_movements (template_id, eu_size, actor_id, source, before_quantity, after_quantity, reason, order_kind, order_id, submission_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $orderId = $context['request_id'] ?? $context['order_id'] ?? null;
        $orderKind = $orderId !== null ? 'request' : null;
        $q->execute([$templateId, $euSize, $actor, $source, $before, $after, $reason, $orderKind, $orderId, $key]);
    }

    public function move(int $actor, array $in): int
    {
        if (!CatalogAccess::allowed($this->db, $actor)) {
            throw new DomainException('Admin or Staff access required to adjust template stock.');
        }
        if (!self::installed($this->db)) {
            throw new DomainException('Apply migration 034 before adjusting 3D template stock.');
        }
        $templateId = filter_var($in['template_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $euSize = filter_var($in['eu_size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 20, 'max_range' => 60]]);
        $quantity = filter_var($in['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99999]]);
        $before = filter_var($in['expected_stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $direction = $in['direction'] ?? '';
        $key = $in['submission_key'] ?? '';
        $reason = AdminOperations::text($in, 'reason', 1500, true);

        if (
            !$templateId || !$euSize || !$quantity || $before === false
            || !in_array($direction, ['in', 'out'], true)
            || !is_string($key) || !preg_match('/^[a-f0-9]{32}$/D', $key)
            || !self::validTemplateSize($templateId, $euSize)
        ) {
            throw new DomainException('Choose a template size, stock movement, and whole quantity.');
        }

        $ops = new AdminOperations($this->db);
        $this->db->beginTransaction();
        try {
            $ops->query(
                'INSERT IGNORE INTO template_size_stock (template_id, eu_size, stock_quantity) VALUES (?, ?, 0)',
                [$templateId, $euSize]
            );
            $row = $ops->query(
                'SELECT * FROM template_size_stock WHERE template_id = ? AND eu_size = ? FOR UPDATE',
                [$templateId, $euSize]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new DomainException('This template size is no longer available.');
            }
            $prior = $ops->query(
                'SELECT * FROM template_inventory_movements WHERE submission_key = ?',
                [$key]
            )->fetch(PDO::FETCH_ASSOC);
            $delta = $direction === 'in' ? $quantity : -$quantity;
            if ($prior) {
                if (
                    (int) $prior['actor_id'] !== $actor
                    || (int) $prior['template_id'] !== $templateId
                    || (int) $prior['eu_size'] !== $euSize
                    || ((int) $prior['after_quantity'] - (int) $prior['before_quantity']) !== $delta
                    || $prior['reason'] !== $reason
                ) {
                    throw new DomainException('This form was already used. Reload before recording another movement.');
                }
                $this->db->commit();
                return (int) $prior['id'];
            }
            if ((int) $row['stock_quantity'] !== $before) {
                throw new DomainException('Stock changed while you were editing. Review the latest available quantity before trying again.');
            }
            $after = $before + $delta;
            if ($after < 0) {
                throw new DomainException('Stock out cannot exceed the available quantity.');
            }
            if ($after > 99999) {
                throw new DomainException('Available stock cannot exceed 99,999 pairs per size.');
            }
            $ops->query(
                'UPDATE template_size_stock SET stock_quantity = ?, version = version + 1 WHERE id = ?',
                [$after, $row['id']]
            );
            self::record($this->db, $templateId, $euSize, $before, $after, $actor, 'manual', $reason, [], $key);
            $movementId = (int) $this->db->lastInsertId();
            $ops->audit(
                $actor,
                'template_inventory',
                (int) $row['id'],
                'Template stock ' . $direction,
                ['template_id' => $templateId, 'eu_size' => $euSize, 'quantity' => $before],
                ['template_id' => $templateId, 'eu_size' => $euSize, 'quantity' => $after, 'reason' => $reason]
            );
            $this->db->commit();
            return $movementId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public static function adjustForOrder(
        PDO $db,
        int $templateId,
        int $euSize,
        int $delta,
        ?int $actor,
        string $reason,
        int $requestId
    ): void {
        if (!self::installed($db) || $delta === 0) {
            return;
        }
        if (!$db->inTransaction()) {
            throw new LogicException('Template stock adjustment requires an active order transaction.');
        }
        if (!self::validTemplateSize($templateId, $euSize)) {
            throw new DomainException('This template size is unavailable.');
        }
        $ins = $db->prepare('INSERT IGNORE INTO template_size_stock (template_id, eu_size, stock_quantity) VALUES (?, ?, 0)');
        $ins->execute([$templateId, $euSize]);

        $sel = $db->prepare('SELECT id, stock_quantity FROM template_size_stock WHERE template_id = ? AND eu_size = ? FOR UPDATE');
        $sel->execute([$templateId, $euSize]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        $before = (int) ($row['stock_quantity'] ?? 0);
        $after = $before + $delta;
        if ($after < 0) {
            throw new DomainException('Size ' . $euSize . ' no longer has enough stock available for this template.');
        }
        $upd = $db->prepare('UPDATE template_size_stock SET stock_quantity = ?, version = version + 1 WHERE id = ?');
        $upd->execute([$after, $row['id']]);
        self::record($db, $templateId, $euSize, $before, $after, $actor, 'order', $reason, ['request_id' => $requestId]);
    }
}
