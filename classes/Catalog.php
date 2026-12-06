<?php

final class Catalog
{
    public const CATEGORIES = ['Low Top' => 'low-top', 'High Top' => 'high-top', 'Slip On' => 'slip-on'];
    public const PLACEHOLDER = 'images/products/placeholder.svg';

    private static array $schemaCache = [];

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    private function hasTable(string $table): bool
    {
        $key = spl_object_id($this->db) . ':table:' . $table;
        if (!array_key_exists($key, self::$schemaCache)) {
            self::$schemaCache[$key] = (bool) $this->query(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                [$table]
            )->fetchColumn();
        }
        return self::$schemaCache[$key];
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = spl_object_id($this->db) . ':col:' . $table . '.' . $column;
        if (!array_key_exists($key, self::$schemaCache)) {
            self::$schemaCache[$key] = (bool) $this->query(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
                [$table, $column]
            )->fetchColumn();
        }
        return self::$schemaCache[$key];
    }

    public function hasCategoriesTable(): bool
    {
        return $this->hasTable('product_categories');
    }

    public function hasPriceOverride(): bool
    {
        return $this->hasColumn('product_variants', 'price_override');
    }

    public function hasProductVersion(): bool
    {
        return $this->hasColumn('products', 'version');
    }

    public function categories(): array
    {
        if (!$this->hasCategoriesTable()) {
            $counts = $this->query('SELECT category, COUNT(*) FROM products WHERE deleted_at IS NULL GROUP BY category')->fetchAll(PDO::FETCH_KEY_PAIR);
            $rows = [];
            $i = 1;
            foreach (self::CATEGORIES as $name => $slug) {
                $rows[] = ['id' => $i, 'name' => $name, 'slug' => $slug, 'sort_order' => $i, 'product_count' => (int) ($counts[$name] ?? 0)];
                $i++;
            }
            return $rows;
        }
        return $this->query(
            'SELECT c.id, c.name, c.slug, c.sort_order,
                    (SELECT COUNT(*) FROM products p WHERE p.category = c.name AND p.deleted_at IS NULL) AS product_count
             FROM product_categories c
             ORDER BY c.sort_order, c.name, c.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function categoryMap(): array
    {
        $map = [];
        foreach ($this->categories() as $row) {
            $map[$row['name']] = $row['slug'];
        }
        return $map;
    }

    public function categorySlug(string $name): string
    {
        $map = $this->categoryMap();
        if (isset($map[$name])) {
            return $map[$name];
        }
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'category';
    }

    private function authorizeInventory(int $actor): ?AdminOperations
    {
        if (!(new CustomDesignRequests($this->db))->isAdmin($actor)) {
            throw new DomainException('Administrator access required.');
        }
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) {
            $ops->require($actor, 'inventory');
        }
        return $ops;
    }

    public function saveCategory(int $id, array $input, int $actor): int
    {
        $ops = $this->authorizeInventory($actor);
        if (!$this->hasCategoriesTable()) {
            throw new DomainException('Apply the latest database migration before managing categories.');
        }
        $name = is_string($input['category_name'] ?? null) ? trim(preg_replace('/\s+/', ' ', $input['category_name'])) : '';
        if ($name === '' || mb_strlen($name) > 40 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            throw new DomainException('Enter a category name up to 40 characters.');
        }
        $baseSlug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'category';
        $baseSlug = substr($baseSlug, 0, 50);

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            if ($this->query('SELECT id FROM product_categories WHERE LOWER(name) = LOWER(?) AND id <> ? FOR UPDATE', [$name, $id])->fetchColumn()) {
                throw new DomainException('A category with that name already exists.');
            }
            $slug = $baseSlug;
            $suffix = 2;
            while ($this->query('SELECT id FROM product_categories WHERE slug = ? AND id <> ? FOR UPDATE', [$slug, $id])->fetchColumn()) {
                $slug = $baseSlug . '-' . $suffix++;
            }
            if ($id === 0) {
                $sort = (int) $this->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM product_categories FOR UPDATE')->fetchColumn();
                $this->query('INSERT INTO product_categories (name, slug, sort_order) VALUES (?, ?, ?)', [$name, $slug, $sort]);
                $id = (int) $this->db->lastInsertId();
                if ($ops) $ops->audit($actor, 'product', $id, 'Category added', null, ['name' => $name, 'slug' => $slug]);
            } else {
                $existing = $this->query('SELECT id, name, slug FROM product_categories WHERE id = ? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
                if (!$existing) {
                    throw new DomainException('Category not found.');
                }
                $this->query('UPDATE product_categories SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
                if ($existing['name'] !== $name) {
                    $this->query('UPDATE products SET category = ? WHERE category = ?', [$name, $existing['name']]);
                }
                if ($ops) $ops->audit($actor, 'product', $id, 'Category renamed', $existing, ['name' => $name, 'slug' => $slug]);
            }
            if ($ownsTransaction) $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function deleteCategory(int $id, int $reassignToId, int $actor): array
    {
        $ops = $this->authorizeInventory($actor);
        if (!$this->hasCategoriesTable()) {
            throw new DomainException('Apply the latest database migration before managing categories.');
        }
        if ($id < 1) {
            throw new DomainException('Choose a category to delete.');
        }
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $totalCategories = (int) $this->query('SELECT COUNT(*) FROM product_categories FOR UPDATE')->fetchColumn();
            if ($totalCategories <= 1) {
                throw new DomainException('Keep at least one category in the catalog.');
            }
            $category = $this->query('SELECT id, name, slug FROM product_categories WHERE id = ? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$category) {
                throw new DomainException('Category not found.');
            }
            $activeProducts = (int) $this->query('SELECT COUNT(*) FROM products WHERE category = ? AND deleted_at IS NULL FOR UPDATE', [$category['name']])->fetchColumn();
            $targetName = null;
            if ($activeProducts > 0) {
                if ($reassignToId < 1 || $reassignToId === $id) {
                    throw new DomainException('Reassign the ' . $activeProducts . ' ' . ($activeProducts === 1 ? 'product' : 'products') . ' in “' . $category['name'] . '” to another category before deleting it.');
                }
                $target = $this->query('SELECT id, name FROM product_categories WHERE id = ? FOR UPDATE', [$reassignToId])->fetch(PDO::FETCH_ASSOC);
                if (!$target) {
                    throw new DomainException('Choose a valid replacement category.');
                }
                $targetName = $target['name'];
                $this->query('UPDATE products SET category = ? WHERE category = ? AND deleted_at IS NULL', [$targetName, $category['name']]);
            }
            $this->query('DELETE FROM product_categories WHERE id = ?', [$id]);
            if ($ops) {
                $ops->audit($actor, 'product', $id, 'Category deleted', $category, ['reassigned_products' => $activeProducts, 'reassigned_to' => $targetName]);
            }
            if ($ownsTransaction) $this->db->commit();
            return ['name' => $category['name'], 'reassigned' => $activeProducts, 'target_name' => $targetName];
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function products(bool $includeHidden = false, int $id = 0, bool $archived = false): array
    {
        $hasOverride = $this->hasPriceOverride();
        $priceExpr = $hasOverride ? 'COALESCE(v.price_override, p2.base_price)' : 'v.price';
        $inheritExpr = $hasOverride ? 'SUM(v.price_override IS NULL)' : '0';
        $overrideExpr = $hasOverride ? 'SUM(v.price_override IS NOT NULL)' : '0';
        return $this->query(
            "SELECT p.*,
                COALESCE(s.total, 0) AS total_stock,
                COALESCE(s.maximum, 0) AS max_stock,
                COALESCE(s.variant_count, 0) AS variant_count,
                COALESCE(s.color_count, 0) AS color_count,
                COALESCE(s.min_price, p.base_price) AS min_price,
                COALESCE(s.max_price, p.base_price) AS max_price,
                COALESCE(s.inheriting_count, 0) AS inheriting_count,
                COALESCE(s.override_count, 0) AS override_count,
                EXISTS(SELECT 1 FROM product_covers pc WHERE pc.product_id = p.id) AS custom_cover,
                (SELECT i.image_url FROM product_images i WHERE i.product_id = p.id
                 AND i.photography_available = 1 AND i.sprite_column IS NULL
                 ORDER BY i.sort_order, i.id LIMIT 1) AS original_cover
             FROM products p LEFT JOIN (
                 SELECT v.product_id,
                        SUM(v.stock_quantity) AS total,
                        MAX(v.stock_quantity) AS maximum,
                        COUNT(*) AS variant_count,
                        COUNT(DISTINCT v.color_id) AS color_count,
                        MIN($priceExpr) AS min_price,
                        MAX($priceExpr) AS max_price,
                        $inheritExpr AS inheriting_count,
                        $overrideExpr AS override_count
                 FROM product_variants v
                 JOIN products p2 ON p2.id = v.product_id
                 WHERE v.deleted_at IS NULL
                 GROUP BY v.product_id
             ) s ON s.product_id = p.id
             WHERE ".($archived?'p.deleted_at IS NOT NULL':'p.deleted_at IS NULL')." AND (? OR p.is_active = 1) AND (? = 0 OR p.id = ?)
             ORDER BY p.id",
            [(int) $includeHidden, $id, $id]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function priceRange(array $product): array
    {
        $base = (float) ($product['base_price'] ?? 0);
        $min = isset($product['min_price']) ? (float) $product['min_price'] : $base;
        $max = isset($product['max_price']) ? (float) $product['max_price'] : $base;
        return ['min' => $min, 'max' => $max, 'is_range' => abs($max - $min) >= 0.005];
    }

    public static function formatPriceRange(array $product, bool $compact = false): string
    {
        $range = self::priceRange($product);
        $fmt = static function (float $amount) use ($compact): string {
            $decimals = $compact && fmod($amount, 1) === 0.0 ? 0 : 2;
            return '₱' . number_format($amount, $decimals);
        };
        return $range['is_range'] ? ($fmt($range['min']) . ' – ' . $fmt($range['max'])) : $fmt($range['min']);
    }

    public static function coverPath(array $product): string
    {
        return $product['custom_cover']
            ? 'controllers/product_cover.php?id=' . (int) $product['id']
            : ($product['original_cover'] ?: self::PLACEHOLDER);
    }

    public function cover(int $id, bool $admin): ?array
    {
        return $this->query(
            'SELECT c.mime, c.content FROM product_covers c JOIN products p ON p.id = c.product_id
             WHERE p.id = ? AND (p.deleted_at IS NULL OR ?) AND (p.is_active = 1 OR ?)',
            [$id, (int) $admin, (int) $admin]
        )->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function inventory(int $productId): array
    {
        return $this->query(
            'SELECT v.id, v.stock_quantity, v.sku, c.name AS color, s.eu_size
             FROM product_variants v JOIN product_colors c ON c.id = v.color_id
             JOIN sizes s ON s.id = v.size_id WHERE v.product_id = ? AND v.deleted_at IS NULL ORDER BY c.id, s.eu_size',
            [$productId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function availablePairs(bool $colorPreviews = false): array
    {
        $priceExpr = $this->hasPriceOverride() ? 'COALESCE(v.price_override, p.base_price)' : 'v.price';
        if ($colorPreviews) {
            return $this->query(
                "SELECT p.slug, p.name, v.id, $priceExpr AS price, s.eu_size, c.name AS color, c.swatch_hex,
                    CASE WHEN cp.color_id IS NOT NULL THEN CONCAT('controllers/color_photo.php?id=', c.id) ELSE i.image_url END AS image,
                    CASE WHEN cp.color_id IS NULL THEN i.sprite_column END AS sprite_column,
                    CASE WHEN cp.color_id IS NULL THEN i.sprite_row END AS sprite_row
                 FROM products p JOIN product_variants v ON v.product_id = p.id
                 JOIN sizes s ON s.id = v.size_id JOIN product_colors c ON c.id = v.color_id
                 LEFT JOIN product_color_photos cp ON cp.color_id=c.id
                 LEFT JOIN product_images i ON i.id = (
                    SELECT photo.id FROM product_images photo
                    WHERE photo.product_id = p.id AND photo.color_id = c.id AND photo.photography_available = 1
                    ORDER BY (photo.view_key = 'side') DESC, photo.sort_order, photo.id LIMIT 1
                 )
                 WHERE v.stock_quantity > 0 AND v.deleted_at IS NULL AND p.deleted_at IS NULL AND p.is_active = 1
                 ORDER BY p.name, c.name, s.eu_size"
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        return $this->query(
            "SELECT p.slug, p.name, v.id, $priceExpr AS price, s.eu_size, c.name AS color,
                CASE WHEN cp.color_id IS NOT NULL THEN CONCAT('controllers/color_photo.php?id=', c.id)
                    WHEN pc.product_id IS NOT NULL THEN CONCAT('controllers/product_cover.php?id=', p.id)
                    ELSE (SELECT i.image_url FROM product_images i WHERE i.product_id = p.id
                        AND i.photography_available = 1 AND i.view_key = 'side'
                        ORDER BY (i.color_id = c.id) DESC, i.sort_order, i.id LIMIT 1) END AS image
             FROM products p JOIN product_variants v ON v.product_id = p.id
             JOIN sizes s ON s.id = v.size_id JOIN product_colors c ON c.id = v.color_id
             LEFT JOIN product_covers pc ON pc.product_id = p.id
             LEFT JOIN product_color_photos cp ON cp.color_id=c.id
             WHERE v.stock_quantity > 0 AND v.deleted_at IS NULL AND p.deleted_at IS NULL AND p.is_active = 1
             ORDER BY p.name, c.name, s.eu_size"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activeCartVariants(): array
    {
        $priceExpr = $this->hasPriceOverride() ? 'COALESCE(v.price_override, p.base_price)' : 'v.price';
        $rows = $this->query(
            "SELECT v.id, $priceExpr AS price, v.stock_quantity AS stock, p.name, p.slug, c.name AS color, s.eu_size AS size
             FROM product_variants v
             JOIN products p ON p.id = v.product_id
             JOIN product_colors c ON c.id = v.color_id
             JOIN sizes s ON s.id = v.size_id
             WHERE v.deleted_at IS NULL AND p.deleted_at IS NULL AND p.is_active = 1"
        )->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['id']] = [
                'price' => (float) $row['price'],
                'stock' => (int) $row['stock'],
                'name' => $row['name'],
                'color' => $row['color'],
                'size' => (int) $row['size'],
                'slug' => $row['slug'],
            ];
        }
        return $map;
    }

    public function storefrontData(?array $catalogProducts = null): array
    {
        $catalogProducts ??= $this->products();
        $categoryMap = $this->categoryMap();
        $products = [];
        foreach ($catalogProducts as $product) {
            $range = self::priceRange($product);
            $products[(int) $product['id']] = [
                'id' => (int) $product['id'], 'slug' => $product['slug'],
                'name' => $product['name'], 'category' => $product['category'],
                'categorySlug' => $categoryMap[$product['category']] ?? self::categorySlug($product['category']),
                'badge' => ($product['badge'] ?? '') !== '' ? (string) $product['badge'] : null,
                'price' => (float) $product['base_price'],
                'minPrice' => $range['min'],
                'maxPrice' => $range['max'],
                'description' => $product['description'],
                'cover' => app_url(self::coverPath($product)), 'customCover' => (bool) $product['custom_cover'],
                'colors' => [], 'variants' => [], 'images' => [],
            ];
        }
        $sizes = array_map(static fn (array $row) => [
            'id' => (int) $row['id'], 'eu' => (int) $row['eu_size'], 'footCm' => (float) $row['sample_foot_cm'] > 0 ? $row['sample_foot_cm'] : '—',
        ], $this->query('SELECT * FROM sizes ORDER BY eu_size')->fetchAll(PDO::FETCH_ASSOC));

        foreach ($this->query('SELECT c.* FROM product_colors c JOIN products p ON p.id = c.product_id WHERE p.deleted_at IS NULL AND p.is_active = 1 AND EXISTS(SELECT 1 FROM product_variants v WHERE v.color_id=c.id AND v.deleted_at IS NULL) ORDER BY c.id') as $color) {
            $id = (int) $color['product_id'];
            if (!isset($products[$id])) continue;
            $products[$id]['colors'][] = ['id' => (int) $color['id'], 'productId' => $id, 'name' => $color['name'], 'swatch' => $color['swatch_hex']];
        }
        $priceExpr = $this->hasPriceOverride() ? 'COALESCE(v.price_override, p.base_price)' : 'v.price';
        foreach ($this->query("SELECT v.*, $priceExpr AS effective_price FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.deleted_at IS NULL AND p.is_active = 1 AND v.deleted_at IS NULL ORDER BY v.id") as $variant) {
            $id = (int) $variant['product_id'];
            if (!isset($products[$id])) continue;
            $products[$id]['variants'][] = [
                'id' => (int) $variant['id'], 'productId' => $id, 'colorId' => (int) $variant['color_id'],
                'sizeId' => (int) $variant['size_id'], 'sku' => $variant['sku'],
                'price' => (float) $variant['effective_price'], 'stock' => (int) $variant['stock_quantity'],
            ];
        }
        foreach ($this->query('SELECT i.* FROM product_images i JOIN products p ON p.id = i.product_id WHERE p.deleted_at IS NULL AND p.is_active = 1 ORDER BY i.sort_order, i.id') as $image) {
            $id = (int) $image['product_id'];
            if (!isset($products[$id])) continue;
            $products[$id]['images'][] = [
                'id' => (int) $image['id'], 'productId' => $id, 'colorId' => (int) $image['color_id'],
                'src' => app_url($image['image_url']), 'label' => $image['label'], 'view' => $image['view_key'],
                'available' => (bool) $image['photography_available'], 'sample' => (bool) $image['is_sample'],
                'spriteColumn' => $image['sprite_column'] === null ? null : (int) $image['sprite_column'],
                'spriteRow' => $image['sprite_row'] === null ? null : (int) $image['sprite_row'],
            ];
        }

        foreach ($this->query('SELECT cp.color_id, c.product_id FROM product_color_photos cp JOIN product_colors c ON c.id=cp.color_id') as $photo) {
            $id = (int) $photo['product_id']; $colorId = (int) $photo['color_id'];
            if (!isset($products[$id])) continue;
            array_unshift($products[$id]['images'], ['id' => -1000000 - $colorId, 'productId' => $id, 'colorId' => $colorId, 'src' => app_url('controllers/color_photo.php?id=' . $colorId), 'label' => 'Color photo', 'view' => 'side', 'available' => true, 'sample' => false, 'spriteColumn' => null, 'spriteRow' => null]);
        }
        return ['products' => array_values($products), 'sizes' => $sizes];
    }

    public function referenceCounts(int $productId, ?int $colorId = null, ?int $variantId = null): array
    {
        $counts = ['open_orders' => 0, 'reservations' => 0, 'historical_orders' => 0];
        if (!$this->hasTable('ready_pair_orders')) {
            return $counts;
        }
        $where = 'v.product_id = ?';
        $params = [$productId];
        if ($colorId !== null) { $where .= ' AND v.color_id = ?'; $params[] = $colorId; }
        if ($variantId !== null) { $where .= ' AND v.id = ?'; $params[] = $variantId; }

        $readyHistorical = (int) $this->query(
            "SELECT COUNT(DISTINCT o.id)
             FROM ready_pair_orders o
             LEFT JOIN ready_pair_order_items i ON i.order_id = o.id
             JOIN product_variants v ON (v.id = o.variant_id OR v.id = i.variant_id)
             WHERE $where",
            $params
        )->fetchColumn();

        $hasWork = $this->hasTable('admin_order_work');
        $readyOpen = (int) $this->query(
            "SELECT COUNT(DISTINCT o.id)
             FROM ready_pair_orders o
             LEFT JOIN ready_pair_order_items i ON i.order_id = o.id
             JOIN product_variants v ON (v.id = o.variant_id OR v.id = i.variant_id)
             " . ($hasWork ? "LEFT JOIN admin_order_work w ON w.order_kind = 'ready' AND w.order_id = o.id" : '') . "
             WHERE $where AND o.status <> 'cancelled'" . ($hasWork ? " AND COALESCE(w.fulfillment, 'unconfirmed') NOT IN ('completed', 'cancelled')" : ''),
            $params
        )->fetchColumn();

        $reqHistorical = 0;
        $reqOpen = 0;
        if ($this->hasTable('custom_design_requests')) {
            $reqHistorical = (int) $this->query(
                "SELECT COUNT(DISTINCT r.id) FROM custom_design_requests r JOIN product_variants v ON v.id = r.variant_id WHERE $where",
                $params
            )->fetchColumn();
            $reqOpen = (int) $this->query(
                "SELECT COUNT(DISTINCT r.id) FROM custom_design_requests r JOIN product_variants v ON v.id = r.variant_id WHERE $where AND r.status NOT IN ('completed', 'cancelled', 'rejected')",
                $params
            )->fetchColumn();
        }

        $reservations = 0;
        if ($hasWork) {
            $readyReserved = (int) $this->query(
                "SELECT COUNT(DISTINCT w.order_id)
                 FROM admin_order_work w
                 JOIN ready_pair_orders o ON o.id = w.order_id
                 LEFT JOIN ready_pair_order_items i ON i.order_id = o.id
                 JOIN product_variants v ON (v.id = o.variant_id OR v.id = i.variant_id)
                 WHERE w.order_kind = 'ready' AND w.stock_state = 'reserved' AND $where",
                $params
            )->fetchColumn();
            $reqReserved = $this->hasTable('custom_design_requests') ? (int) $this->query(
                "SELECT COUNT(DISTINCT w.order_id)
                 FROM admin_order_work w
                 JOIN custom_design_requests r ON r.id = w.order_id
                 JOIN product_variants v ON v.id = r.variant_id
                 WHERE w.order_kind = 'request' AND w.stock_state = 'reserved' AND $where",
                $params
            )->fetchColumn() : 0;
            $reservations = $readyReserved + $reqReserved;
        }

        return [
            'open_orders' => $readyOpen + $reqOpen,
            'reservations' => $reservations,
            'historical_orders' => $readyHistorical + $reqHistorical,
        ];
    }

    private function reserveIds(string $entity, int $quantity = 1): int
    {
        $id = (int) $this->query('SELECT next_id FROM catalog_sequences WHERE entity = ? FOR UPDATE', [$entity])->fetchColumn();
        $this->query('UPDATE catalog_sequences SET next_id = next_id + ? WHERE entity = ?', [$quantity, $entity]);
        return $id;
    }

    public function save(int $id, array $input, ?array $file, ?int $actor = null): int
    {
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) {
            if (!$actor) throw new DomainException('An authorized inventory administrator is required.');
            $ops->require($actor, 'inventory');
        }
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        $category = is_string($input['category'] ?? null) ? trim($input['category']) : '';
        $badge = is_string($input['badge'] ?? null) ? trim($input['badge']) : '';
        $price = is_string($input['price'] ?? null) ? trim($input['price']) : '';
        $active = (int) (($input['is_active'] ?? '') === '1');
        $color = is_string($input['color_name'] ?? null) ? trim($input['color_name']) : '';
        $swatch = $input['color_swatch'] ?? '';
        $stock = $input['stock'] ?? [];
        $originalStock = $input['original_stock'] ?? [];
        $removeCover = ($input['remove_cover'] ?? '') === '1';

        $allowedCategories = $this->categoryMap();
        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($description) > 3000
            || !isset($allowedCategories[$category]) || mb_strlen($badge) > 20) {
            throw new DomainException('Check the product name, category, description, and badge.');
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
            throw new DomainException('Enter a valid price with up to two decimal places.');
        }
        if ($color !== '' && (mb_strlen($color) > 80
            || !is_string($swatch) || !preg_match('/^#[a-f0-9]{6}$/iD', $swatch))) {
            throw new DomainException('Enter a color name and choose a valid swatch.');
        }
        if (!is_array($stock) || !is_array($originalStock)) {
            throw new DomainException('Check the stock quantities.');
        }
        $cover = $this->readCoverUpload($file);
        $ownTransaction = !$this->db->inTransaction();
        if ($ownTransaction) $this->db->beginTransaction();

        try {
            $hasVersion = $this->hasProductVersion();
            $hasOverride = $this->hasPriceOverride();
            $formattedPrice = number_format((float) $price, 2, '.', '');
            if($active && AdminOperations::money($formattedPrice)<1)throw new DomainException('Set a selling price before publishing.');
            if ($id === 0) {
                if($actor&&!AdminAccess::allowed($this->db,$actor)&&((float)$price!==0.0||$active))throw new DomainException('Staff creates an unpriced draft. Admin sets the price and publishes it.');
                $id = $this->reserveIds('product');
                $slug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'), 0, 115);
                $slug = ($slug ?: 'pair') . '-' . $id;
                $this->query(
                    'INSERT INTO products (id, slug, name, category, description, base_price, badge, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$id, $slug, $name, $category, $description, $formattedPrice, $badge ?: null, $active]
                );
            } else {
                $selectCols = $hasVersion ? 'base_price, is_active, version' : 'base_price, is_active';
                $original = $this->query("SELECT $selectCols FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE", [$id])->fetch(PDO::FETCH_ASSOC);
                if (!$original) throw new DomainException('Product not found.');
                if($active){
                    $invalid=$hasOverride?'v.price_override IS NOT NULL AND v.price_override<=0':'v.price<=0';
                    if($this->query("SELECT 1 FROM product_variants v WHERE v.product_id=? AND v.deleted_at IS NULL AND ($invalid) LIMIT 1",[$id])->fetchColumn())throw new DomainException('Set a positive selling price for every variant before publishing.');
                }

                if($actor&&!AdminAccess::allowed($this->db,$actor)){
                    if($formattedPrice!==number_format((float)$original['base_price'],2,'.',''))throw new DomainException('Only Admin can change product prices.');
                    if($active!==(int)$original['is_active'])throw new DomainException('Only Admin can publish or unpublish products.');
                }
                if ($hasVersion && array_key_exists('product_version', $input) && (string) $input['product_version'] !== '' && (string) $original['version'] !== (string) $input['product_version']) {
                    throw new DomainException('This product changed while you were editing. Reload before saving.');
                }
                if ($hasVersion) {
                    $this->query(
                        'UPDATE products SET name = ?, category = ?, description = ?, base_price = ?, badge = ?, is_active = ?, version = version + 1 WHERE id = ?',
                        [$name, $category, $description, $formattedPrice, $badge ?: null, $active, $id]
                    );
                } else {
                    $this->query(
                        'UPDATE products SET name = ?, category = ?, description = ?, base_price = ?, badge = ?, is_active = ? WHERE id = ?',
                        [$name, $category, $description, $formattedPrice, $badge ?: null, $active, $id]
                    );
                }
                // Inheriting variants follow the default product price; explicit overrides stay unchanged.
                if ($hasOverride) {
                    $this->query(
                        'UPDATE product_variants SET price = ? WHERE product_id = ? AND price_override IS NULL AND deleted_at IS NULL',
                        [$formattedPrice, $id]
                    );
                }
            }

            if ($stock) throw new DomainException('Use Inventory for stock in and stock out.');
            if ($color !== '') {
                if ($this->query('SELECT 1 FROM product_colors WHERE product_id = ? AND name = ?', [$id, $color])->fetchColumn()) {
                    throw new DomainException('This product already has a color with that name.');
                }
                $colorId = $this->reserveIds('color');
                $this->query('INSERT INTO product_colors (id, product_id, name, swatch_hex) VALUES (?, ?, ?, ?)',
                    [$colorId, $id, $color, strtolower($swatch)]);
                $sizes = $this->query('SELECT id, eu_size FROM sizes ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
                if (!$sizes) throw new DomainException('Add sizes to the catalog before creating color options.');
                $variantId = $this->reserveIds('variant', count($sizes));
                foreach ($sizes as $size) {
                    if ($hasOverride) {
                        $this->query('INSERT INTO product_variants (id, product_id, color_id, size_id, sku, price, price_override) VALUES (?, ?, ?, ?, ?, ?, NULL)',
                            [$variantId++, $id, $colorId, $size['id'], 'VELTRA-' . $id . '-' . $colorId . '-' . $size['eu_size'], $formattedPrice]);
                    } else {
                        $this->query('INSERT INTO product_variants (id, product_id, color_id, size_id, sku, price) VALUES (?, ?, ?, ?, ?, ?)',
                            [$variantId++, $id, $colorId, $size['id'], 'VELTRA-' . $id . '-' . $colorId . '-' . $size['eu_size'], $formattedPrice]);
                    }
                }
            }
            if ($cover) {
                $this->query('REPLACE INTO product_covers (product_id, mime, content) VALUES (?, ?, ?)', [$id, $cover['mime'], $cover['content']]);
            } elseif ($removeCover && $id > 0) {
                $this->query('DELETE FROM product_covers WHERE product_id = ?', [$id]);
            }
            if ($ops) $ops->audit($actor, 'product', $id, 'Product saved', null, ['name' => $name, 'category' => $category, 'price' => $formattedPrice, 'published' => $active, 'cover_removed' => $removeCover && !$cover]);
            if ($ownTransaction) $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($ownTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function delete(int $id, int $actor): array
    {
        $requests = new CustomDesignRequests($this->db);
        if (!CatalogAccess::allowed($this->db,$actor)) throw new DomainException('Admin or Staff catalog access required.');
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) $ops->require($actor, 'inventory');
        if ($id < 1) throw new DomainException('Choose a product to delete.');
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $product = $this->query('SELECT id, name, is_active, deleted_at FROM products WHERE id=? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$product) throw new DomainException('Product not found.');
            $refs = $this->referenceCounts($id);
            $alreadyDeleted = $product['deleted_at'] !== null;
            if (!$alreadyDeleted) {
                $this->query('UPDATE products SET is_active=0, deleted_at=CURRENT_TIMESTAMP WHERE id=?', [$id]);
                if ($ops) $ops->audit($actor, 'product', $id, 'Product archived', $product, ['is_active' => 0, 'archived' => true, 'open_orders' => $refs['open_orders'], 'reservations' => $refs['reservations']]);
            }
            if ($ownsTransaction) $this->db->commit();
            return $refs + ['already_deleted' => $alreadyDeleted, 'name' => $product['name']];
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function restore(int $id,int $actor,array $input): void
    {
        if(!AdminAccess::allowed($this->db,$actor))throw new DomainException('Only Admin can restore products.');
        $this->db->beginTransaction();
        try{
            $p=$this->query('SELECT * FROM products WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if(!$p||!$p['deleted_at'])throw new DomainException('Choose an archived product.');
            if((string)$p['version']!==($input['product_version']??''))throw new DomainException('This product changed. Reload before restoring.');
            $this->query('UPDATE products SET deleted_at=NULL,is_active=0,version=version+1 WHERE id=?',[$id]);
            (new AdminOperations($this->db))->audit($actor,'product',$id,'Product restored as draft',['archived_at'=>$p['deleted_at']],['published'=>false]);
            $this->db->commit();
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    private function readCoverUpload(?array $file): ?array
    {
        if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024 || !is_string($path) || !is_uploaded_file($path)) {
            throw new DomainException('Upload a cover photo of 2 MB or less.');
        }
        $image = @getimagesize($path);
        if (!$image || !in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
            || $image[0] > 6000 || $image[1] > 6000) {
            throw new DomainException('Use a JPG, PNG, or WebP cover photo up to 6000 × 6000 pixels.');
        }
        $content = file_get_contents($path);
        if ($content === false) throw new DomainException('The cover photo could not be read.');
        return ['mime' => $image['mime'], 'content' => $content];
    }
}
