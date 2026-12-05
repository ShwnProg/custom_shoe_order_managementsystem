<?php

final class ProductVariants
{
    private static array $overrideCache = [];

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function hasPriceOverride(): bool
    {
        $key = spl_object_id($this->db);
        if (!array_key_exists($key, self::$overrideCache)) {
            self::$overrideCache[$key] = (bool) $this->query(
                "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'product_variants' AND column_name = 'price_override'"
            )->fetchColumn();
        }
        return self::$overrideCache[$key];
    }

    public function listing(int $product, bool $archived = false): array
    {
        $hasOverride = $this->hasPriceOverride();
        $priceSelect = $hasOverride
            ? 'COALESCE(v.price_override, p.base_price) AS price, v.price_override, p.base_price, (v.price_override IS NULL) AS inherits_default'
            : 'v.price, NULL AS price_override, p.base_price, 0 AS inherits_default';
        return $this->query(
            "SELECT v.id, v.product_id, v.color_id, v.size_id, v.sku, v.stock_quantity, v.deleted_at, v.version,
                    $priceSelect,
                    c.name AS color, c.swatch_hex, s.eu_size,
                    EXISTS(SELECT 1 FROM product_color_photos cp WHERE cp.color_id = c.id) AS has_photo
             FROM product_variants v
             JOIN products p ON p.id = v.product_id
             JOIN product_colors c ON c.id = v.color_id
             JOIN sizes s ON s.id = v.size_id
             WHERE v.product_id = ? AND ".($archived?'v.deleted_at IS NOT NULL':'v.deleted_at IS NULL')."
             ORDER BY c.name, s.eu_size",
            [$product]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function colors(int $product): array
    {
        return $this->query(
            "SELECT c.*,
                    EXISTS(SELECT 1 FROM product_color_photos cp WHERE cp.color_id = c.id) AS has_photo,
                    i.image_url AS original_image, i.sprite_column, i.sprite_row,
                    (SELECT SHA2(content, 256) FROM product_color_photos WHERE color_id = c.id) AS photo_hash
             FROM product_colors c
             LEFT JOIN product_images i ON i.id = (
                 SELECT photo.id FROM product_images photo
                 WHERE photo.color_id = c.id AND photo.photography_available = 1
                 ORDER BY (photo.view_key = 'side') DESC, photo.sort_order, photo.id LIMIT 1
             )
             WHERE c.product_id = ?
             ORDER BY c.name",
            [$product]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sizes(): array
    {
        return $this->query('SELECT * FROM sizes ORDER BY eu_size')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function colorVersion(array $color): string
    {
        return hash('sha256', json_encode([$color['name'], $color['swatch_hex'], $color['photo_hash'] ?? null]));
    }

    public function saveColor(int $product, int $color, int $actor, array $input, ?array $file): void
    {
        $ops = $this->authorize($actor);
        $name = AdminOperations::text($input, 'color_name', 80, true);
        $rawSwatch = is_string($input['color_swatch'] ?? null) ? trim($input['color_swatch']) : '';
        if ($rawSwatch !== '' && !preg_match('/^#[a-f0-9]{6}$/iD', $rawSwatch)) {
            throw new DomainException('Choose a valid color swatch.');
        }
        $removePhoto = ($input['remove_color_photo'] ?? '') === '1';
        $photo = self::readPhoto($file);

        $this->db->beginTransaction();
        try {
            if (!$this->query('SELECT id FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$product])->fetchColumn()) {
                throw new DomainException('Product not found.');
            }
            $old = $this->query(
                'SELECT c.*, (SELECT SHA2(content, 256) FROM product_color_photos WHERE color_id = c.id) AS photo_hash
                 FROM product_colors c WHERE c.id = ? AND c.product_id = ? FOR UPDATE',
                [$color, $product]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                throw new DomainException('Color not found for this product.');
            }
            if (!hash_equals(self::colorVersion($old), (string) ($input['color_version'] ?? ''))) {
                throw new DomainException('This color changed while you were editing. Reload before saving.');
            }
            if ($this->query('SELECT id FROM product_colors WHERE product_id = ? AND name = ? AND id <> ?', [$product, $name, $color])->fetchColumn()) {
                throw new DomainException('This product already has that color name.');
            }
            $swatch = $rawSwatch !== '' ? strtolower($rawSwatch) : ($old['swatch_hex'] ?: '#8c6c51');
            $this->query('UPDATE product_colors SET name = ?, swatch_hex = ? WHERE id = ?', [$name, $swatch, $color]);
            if ($photo) {
                $this->query('REPLACE INTO product_color_photos(color_id, mime, content) VALUES (?, ?, ?)', [$color, $photo['mime'], $photo['content']]);
            } elseif ($removePhoto) {
                $this->query('DELETE FROM product_color_photos WHERE color_id = ?', [$color]);
            }
            if ($ops) {
                $ops->audit(
                    $actor,
                    'inventory',
                    $color,
                    'Product color updated',
                    ['product' => $product, 'name' => $old['name'], 'swatch' => $old['swatch_hex']],
                    ['product' => $product, 'name' => $name, 'swatch' => $swatch, 'photo_updated' => (bool) $photo, 'photo_removed' => $removePhoto && !$photo]
                );
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Resolve a typed catalog size without creating a variant for other products. */
    private function resolveSize(array $input): int
    {
        if (!array_key_exists('size_value', $input)) {
            $id = filter_var($input['size_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id || !$this->query('SELECT 1 FROM sizes WHERE id = ?', [$id])->fetchColumn()) {
                throw new DomainException('Enter a valid shoe size.');
            }
            return $id;
        }
        $value = $input['size_value'];
        if (!is_scalar($value) || !preg_match('/^[1-9][0-9]?$/D', trim((string) $value))) {
            throw new DomainException('Enter a whole shoe size from 1 to 99.');
        }
        $value = (int) $value;
        // Serialize new size IDs; keep the size catalog and variant in the same transaction.
        $last = (int) $this->query('SELECT id FROM sizes ORDER BY id DESC LIMIT 1 FOR UPDATE')->fetchColumn();
        $found = $this->query('SELECT id FROM sizes WHERE eu_size = ? FOR UPDATE', [$value])->fetchColumn();
        if ($found) return (int) $found;
        // Zero means no supplier measurement was supplied, never a fabricated conversion.
        $this->query('INSERT INTO sizes(id, eu_size, sample_foot_cm) VALUES (?, ?, 0)', [$last + 1, $value]);
        return $last + 1;
    }

    private function reserve(string $entity): int
    {
        $id = (int) $this->query('SELECT next_id FROM catalog_sequences WHERE entity = ? FOR UPDATE', [$entity])->fetchColumn();
        if (!$id) throw new DomainException('Catalog numbering is unavailable.');
        $this->query('UPDATE catalog_sequences SET next_id = next_id + 1 WHERE entity = ?', [$entity]);
        return $id;
    }

    private function authorize(int $actor): ?AdminOperations
    {
        if (!CatalogAccess::allowed($this->db,$actor)) {
            throw new DomainException('Admin or Staff catalog access required.');
        }
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) $ops->require($actor, 'inventory');
        return $ops;
    }

    public function save(int $product, int $id, int $actor, array $input, ?array $file): int
    {
        $ops = $this->authorize($actor);
        $hasOverride = $this->hasPriceOverride();
        $priceMode = is_string($input['price_mode'] ?? null) ? $input['price_mode'] : '';
        $hasExplicitOverrideField = array_key_exists('price_override', $input);
        $rawOverride = $hasExplicitOverrideField ? trim((string) ($input['price_override'] ?? '')) : null;
        $rawVariantPrice = is_scalar($input['variant_price'] ?? null) ? trim((string) $input['variant_price']) : '';
        $wantsDefault = $priceMode === 'default'
            || ($hasExplicitOverrideField && $rawOverride === '')
            || (!$hasExplicitOverrideField && !empty($input['inherit_default']))
            || ($id > 0 && !$hasExplicitOverrideField && $rawVariantPrice === '');

        $overrideCentavos = null;
        if (!$wantsDefault) {
            $overrideCentavos = AdminOperations::money($hasExplicitOverrideField ? $rawOverride : ($input['variant_price'] ?? null));
        }

        $stock = filter_var($input['variant_stock'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99999]]);
        if ($id === 0 && $stock === false) {
            throw new DomainException('Enter a valid stock quantity.');
        }
        if ($id && $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            throw new DomainException('Use Edit color to change the shared color photo.');
        }
        $photo = self::readPhoto($file);
        if ($photo && ($input['color_id'] ?? '') !== 'new') {
            throw new DomainException('Use Edit color to change the shared color photo.');
        }

        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $productRow = $this->query('SELECT id, base_price, is_active FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$product])->fetch(PDO::FETCH_ASSOC);
            if (!$productRow) throw new DomainException('Product not found.');

            $basePriceFormatted = number_format((float) $productRow['base_price'], 2, '.', '');
            $overrideFormatted = $wantsDefault ? null : number_format($overrideCentavos / 100, 2, '.', '');
            $effectivePriceFormatted = $overrideFormatted ?? $basePriceFormatted;
            $priceCentavos = (int) round((float) $effectivePriceFormatted * 100);

            $old = $id ? $this->query('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND deleted_at IS NULL FOR UPDATE', [$id, $product])->fetch(PDO::FETCH_ASSOC) : null;
            if ($id && !$old) throw new DomainException('This variant is no longer available.');
            if(!AdminAccess::allowed($this->db,$actor)){
                if($old){
                    $savedOverride=$hasOverride?$old['price_override']:$old['price'];
                    $savedOverride=$savedOverride===null?null:number_format((float)$savedOverride,2,'.','');
                    $requestedOverride=$hasOverride?$overrideFormatted:$effectivePriceFormatted;
                    $hasPriceInput=$hasExplicitOverrideField||$rawVariantPrice!==''||$priceMode!==''||array_key_exists('inherit_default',$input);
                    if($hasPriceInput&&$requestedOverride!==$savedOverride)throw new DomainException('Only Admin can change variant prices.');
                    $wantsDefault=$hasOverride&&$savedOverride===null;
                    $overrideFormatted=$savedOverride;
                    $effectivePriceFormatted=$savedOverride??$basePriceFormatted;
                    $priceCentavos=(int)round((float)$effectivePriceFormatted*100);
                }elseif(!$wantsDefault)throw new DomainException('New Staff-created sizes must use the product default price. Only Admin can set overrides.');
            }
            if(!empty($productRow['is_active'])&&$priceCentavos<1)throw new DomainException('Published variants need a positive selling price.');
            if ($old && ((string) $old['version'] !== (string) ($input['variant_version'] ?? ''))) {
                throw new DomainException('This variant changed while you were editing. Reload before saving.');
            }
            if ($old && (string) $old['color_id'] !== (string) ($input['color_id'] ?? '')) {
                throw new DomainException('A size stays with its color. Use Add color / size to create another option.');
            }
            $size = $this->resolveSize($input);
            $color = filter_var($input['color_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$color) {
                if (($input['color_id'] ?? '') !== 'new') throw new DomainException('Choose a color.');
                $name = AdminOperations::text($input, 'new_color_name', 80, true);
                $swatch = is_string($input['new_color_swatch'] ?? null) ? trim($input['new_color_swatch']) : '';
                if ($swatch === '') $swatch = '#8c6c51';
                if (!preg_match('/^#[a-f0-9]{6}$/iD', $swatch)) throw new DomainException('Choose a valid color swatch.');
                if ($this->query('SELECT id FROM product_colors WHERE product_id = ? AND name = ?', [$product, $name])->fetchColumn()) {
                    throw new DomainException('That color already exists. Select it from the color list.');
                }
                $color = $this->reserve('color');
                $this->query('INSERT INTO product_colors(id, product_id, name, swatch_hex) VALUES (?, ?, ?, ?)', [$color, $product, $name, strtolower($swatch)]);
            } elseif (!$this->query('SELECT id FROM product_colors WHERE id = ? AND product_id = ?', [$color, $product])->fetchColumn()) {
                throw new DomainException('Choose a color belonging to this product.');
            }
            if ($old && ((int) $old['color_id'] !== (int) $color || (int) $old['size_id'] !== (int) $size)) {
                $used = $this->query(
                    'SELECT (EXISTS(SELECT 1 FROM ready_pair_orders WHERE variant_id = ?)
                         OR EXISTS(SELECT 1 FROM ready_pair_order_items WHERE variant_id = ?)
                         OR EXISTS(SELECT 1 FROM custom_design_requests WHERE variant_id = ?))',
                    [$id, $id, $id]
                )->fetchColumn();
                if ($used) {
                    throw new DomainException('This variant belongs to existing orders. Add a new variant for a different color or size; use Edit size for its price, Edit color for its shared photo, and Inventory for stock.');
                }
            }
            $duplicate = $this->query('SELECT * FROM product_variants WHERE product_id = ? AND color_id = ? AND size_id = ? FOR UPDATE', [$product, $color, $size])->fetch(PDO::FETCH_ASSOC);
            if($duplicate&&$duplicate['deleted_at']!==null&&!AdminAccess::allowed($this->db,$actor))throw new DomainException('This size is archived. Ask Admin to restore it.');
            if ($duplicate && (int) $duplicate['id'] !== $id && ($id || $duplicate['deleted_at'] === null)) {
                throw new DomainException('This color and size already exists. Use Inventory to add stock, or choose a new size.');
            }
            if ($old) {
                if (array_key_exists('variant_stock', $input) && ($stock === false || (int) $stock !== (int) $old['stock_quantity'])) {
                    throw new DomainException('Use Inventory to add or remove stock.');
                }
                $stock = (int) $old['stock_quantity'];
            }
            $reason = AdminOperations::text($input, 'stock_reason', 1500, false);
            // Reuse removed combinations so historical inventory references remain valid.
            if (!$id && $duplicate) {
                if ($stock !== (int) $duplicate['stock_quantity']) {
                    throw new DomainException('This removed size retains ' . (int) $duplicate['stock_quantity'] . ' pairs. Restore it with that quantity, then use Inventory for adjustments.');
                }
                $id = (int) $duplicate['id'];
            }
            if ($id) {
                if ($hasOverride) {
                    $this->query(
                        'UPDATE product_variants SET color_id = ?, size_id = ?, price = ?, price_override = ?, stock_quantity = ?, deleted_at = NULL, version = version + 1 WHERE id = ? AND product_id = ?',
                        [$color, $size, $effectivePriceFormatted, $overrideFormatted, $stock, $id, $product]
                    );
                } else {
                    $this->query(
                        'UPDATE product_variants SET color_id = ?, size_id = ?, price = ?, stock_quantity = ?, deleted_at = NULL, version = version + 1 WHERE id = ? AND product_id = ?',
                        [$color, $size, $effectivePriceFormatted, $stock, $id, $product]
                    );
                }
            } else {
                $id = $this->reserve('variant');
                if ($hasOverride) {
                    $this->query(
                        'INSERT INTO product_variants(id, product_id, color_id, size_id, sku, price, price_override, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                        [$id, $product, $color, $size, 'VELTRA-' . $product . '-V' . $id, $effectivePriceFormatted, $overrideFormatted, $stock]
                    );
                } else {
                    $this->query(
                        'INSERT INTO product_variants(id, product_id, color_id, size_id, sku, price, stock_quantity) VALUES (?, ?, ?, ?, ?, ?, ?)',
                        [$id, $product, $color, $size, 'VELTRA-' . $product . '-V' . $id, $effectivePriceFormatted, $stock]
                    );
                }
            }
            if (!$old) {
                Inventory::record($this->db, $id, (int) ($duplicate['stock_quantity'] ?? 0), $stock, $actor, 'initial', 'Initial variant stock');
            }
            if ($photo) {
                $this->query('REPLACE INTO product_color_photos(color_id, mime, content) VALUES (?, ?, ?)', [$color, $photo['mime'], $photo['content']]);
            }
            if ($ops) {
                $ops->audit(
                    $actor,
                    'inventory',
                    $id,
                    $old ? 'Variant updated' : 'Variant added',
                    $old,
                    ['product' => $product, 'color' => $color, 'size' => $size, 'price_centavos' => $priceCentavos, 'inherits_default' => $wantsDefault, 'stock' => $stock, 'reason' => $reason, 'photo_updated' => (bool) $photo]
                );
            }
            if ($own) $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function saveGroup(int $product, int $actor, array $in, ?array $photo, bool $allowPriceOverride = true): void
    {
        $this->authorize($actor);
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $this->saveGroupRows($product, $actor, $in, $photo, $allowPriceOverride);
            if ($own) $this->db->commit();
        } catch (Throwable $error) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function saveGroupRows(int $product, int $actor, array $in, ?array $photo, bool $allowPriceOverride): void
    {
        $this->authorize($actor);
        if(!AdminAccess::allowed($this->db,$actor)&&trim((string)($in['price']??''))!=='')throw new DomainException('Only Admin can set a color price override.');
        $productRow = $this->query('SELECT id, base_price FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$product])->fetch(PDO::FETCH_ASSOC);
        if (!$productRow) throw new DomainException('Product not found.');
        $sizes = $in['sizes'] ?? [];
        if (array_key_exists('rows', $in)) {
            if (!is_array($in['rows']) || !$in['rows'] || count($in['rows']) > 50) {
                throw new DomainException('Add at least one size and its starting quantity.');
            }
            $sizes = [];
            foreach ($in['rows'] as $row) {
                if (!is_array($row)) throw new DomainException('Check the size and quantity rows.');
                $size = $this->resolveSize($row);
                if (!$size || isset($sizes[$size])) {
                    throw new DomainException('Choose each size once and enter its starting quantity.');
                }
                $quantity = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99999]]);
                if ($quantity === false) {
                    throw new DomainException('Enter a whole starting quantity from 0 to 99,999 pairs.');
                }
                $sizes[$size] = $quantity;
            }
        }
        if (!is_array($sizes) || count($sizes) > 50) {
            throw new DomainException('Choose available sizes and their initial quantities.');
        }
        $sizes = array_filter($sizes, static fn ($v) => $v !== '');
        if (!$sizes) {
            throw new DomainException('Enter an initial quantity for at least one size. Use 0 for a size with no stock.');
        }
        // First color option inherits the product default price; additional colors may set an explicit override.
        $rawGroupPrice = $allowPriceOverride && is_scalar($in['price'] ?? null) ? trim((string) $in['price']) : '';
        $hasExplicitOverride = $allowPriceOverride && $rawGroupPrice !== '';
        $price = $hasExplicitOverride ? $rawGroupPrice : (string) $productRow['base_price'];
        $swatch = is_string($in['swatch'] ?? null) && trim($in['swatch']) !== '' ? trim($in['swatch']) : '#8c6c51';
        $color = $in['color_id'] ?? 'new';

        foreach ($sizes as $size => $quantity) {
            $payload = [
                'size_id' => $size,
                'variant_stock' => $quantity,
                'variant_price' => $price,
                'inherit_default' => !$hasExplicitOverride,
                'color_id' => $color,
                'new_color_name' => $in['name'] ?? '',
                'new_color_swatch' => $swatch,
            ];
            $id = $this->save($product, 0, $actor, $payload, $photo);
            $color = $this->query('SELECT color_id FROM product_variants WHERE id = ?', [$id])->fetchColumn();
            $photo = null;
        }
    }

    public function restore(int $product,int $id,int $actor,array $input): void
    {
        if(!AdminAccess::allowed($this->db,$actor))throw new DomainException('Only Admin can restore variants.');
        $this->db->beginTransaction();
        try{
            $p=$this->query('SELECT id,is_active,base_price,deleted_at FROM products WHERE id=? FOR UPDATE',[$product])->fetch(PDO::FETCH_ASSOC);
            if(!$p||$p['deleted_at'])throw new DomainException('Restore the product as a draft before restoring sizes.');
            $v=$this->query('SELECT * FROM product_variants WHERE id=? AND product_id=? FOR UPDATE',[$id,$product])->fetch(PDO::FETCH_ASSOC);
            if(!$v||!$v['deleted_at'])throw new DomainException('Choose an archived size.');
            if((string)$v['version']!==($input['variant_version']??''))throw new DomainException('This variant changed. Reload before restoring.');
            if($this->query('SELECT 1 FROM product_variants WHERE product_id=? AND color_id=? AND size_id=? AND id<>? AND deleted_at IS NULL',[$product,$v['color_id'],$v['size_id'],$id])->fetchColumn())throw new DomainException('This color and size already exists.');
            $price=$this->hasPriceOverride()?($v['price_override']??$p['base_price']):$v['price'];
            if($p['is_active']&&(float)$price<=0)throw new DomainException('Unpublish this product and set a positive variant price before restoring.');
            $this->query('UPDATE product_variants SET deleted_at=NULL,version=version+1 WHERE id=?',[$id]);
            (new AdminOperations($this->db))->audit($actor,'inventory',$id,'Variant restored',['archived_at'=>$v['deleted_at']],['product'=>$product,'quantity'=>$v['stock_quantity']]);
            $this->db->commit();
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function delete(int $product, int $id, int $actor, array $input): array
    {
        $ops = $this->authorize($actor);
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            $old = $this->query('SELECT * FROM product_variants WHERE id = ? AND product_id = ? FOR UPDATE', [$id, $product])->fetch(PDO::FETCH_ASSOC);
            if (!$old) throw new DomainException('Variant not found.');
            $refs = (new Catalog($this->db))->referenceCounts($product, null, $id);
            if ($old['deleted_at'] === null) {
                if ((string) $old['version'] !== (string) ($input['variant_version'] ?? '') || (string) $old['stock_quantity'] !== (string) ($input['original_stock'] ?? '')) {
                    throw new DomainException('Stock or variant details changed. Reload before deleting.');
                }
                $this->query('UPDATE product_variants SET deleted_at = NOW(), version = version + 1 WHERE id = ?', [$id]);
                if ($ops) $ops->audit($actor, 'inventory', $id, 'Variant archived', $old, ['product' => $product] + $refs);
            }
            if ($own) $this->db->commit();
            return $refs;
        } catch (Throwable $error) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function deleteColor(int $product, int $colorId, int $actor, array $input): array
    {
        $ops = $this->authorize($actor);
        $own = !$this->db->inTransaction();
        if ($own) $this->db->beginTransaction();
        try {
            if (!$this->query('SELECT id FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$product])->fetchColumn()) {
                throw new DomainException('Product not found.');
            }
            $color = $this->query(
                'SELECT c.*, (SELECT SHA2(content, 256) FROM product_color_photos WHERE color_id = c.id) AS photo_hash
                 FROM product_colors c WHERE c.id = ? AND c.product_id = ? FOR UPDATE',
                [$colorId, $product]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$color) throw new DomainException('Color not found for this product.');
            if (!hash_equals(self::colorVersion($color), (string) ($input['color_version'] ?? ''))) {
                throw new DomainException('This color changed while you were editing. Reload before deleting.');
            }
            $activeVariants = $this->query(
                'SELECT id, stock_quantity FROM product_variants WHERE product_id = ? AND color_id = ? AND deleted_at IS NULL FOR UPDATE',
                [$product, $colorId]
            )->fetchAll(PDO::FETCH_ASSOC);
            $expectedCount = (string) ($input['expected_variants'] ?? '');
            if ($expectedCount !== '' && (string) count($activeVariants) !== $expectedCount) {
                throw new DomainException('Sizes in this color changed. Reload before deleting.');
            }
            $refs = (new Catalog($this->db))->referenceCounts($product, $colorId);
            if ($activeVariants) {
                $this->query(
                    'UPDATE product_variants SET deleted_at = NOW(), version = version + 1 WHERE product_id = ? AND color_id = ? AND deleted_at IS NULL',
                    [$product, $colorId]
                );
                if ($ops) {
                    $ops->audit(
                        $actor,
                        'inventory',
                        $colorId,
                        'Color group deleted',
                        ['product' => $product, 'name' => $color['name'], 'variants' => count($activeVariants)],
                        ['deleted' => true] + $refs
                    );
                }
            }
            if ($own) $this->db->commit();
            return $refs + ['name' => $color['name'], 'removed_variants' => count($activeVariants)];
        } catch (Throwable $error) {
            if ($own && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public static function readPhoto(?array $file): ?array
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new DomainException('Choose a JPG, PNG or WebP photo up to 2 MB.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true) || $info[0] > 6000 || $info[1] > 6000) {
            throw new DomainException('Use a JPG, PNG or WebP image up to 6000 × 6000 pixels.');
        }
        return ['mime' => $info['mime'], 'content' => file_get_contents($file['tmp_name'])];
    }
}
