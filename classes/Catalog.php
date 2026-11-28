<?php

final class Catalog
{
    public const CATEGORIES = ['Low Top' => 'low-top', 'High Top' => 'high-top', 'Slip On' => 'slip-on'];
    public const PLACEHOLDER = 'images/products/placeholder.svg';

    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function products(bool $includeHidden = false, int $id = 0): array
    {
        return $this->query(
            'SELECT p.*, COALESCE(s.total, 0) AS total_stock, COALESCE(s.maximum, 0) AS max_stock,
                EXISTS(SELECT 1 FROM product_covers pc WHERE pc.product_id = p.id) AS custom_cover,
                (SELECT i.image_url FROM product_images i WHERE i.product_id = p.id
                 AND i.photography_available = 1 AND i.sprite_column IS NULL
                 ORDER BY i.sort_order, i.id LIMIT 1) AS original_cover
             FROM products p LEFT JOIN (
                 SELECT product_id, SUM(stock_quantity) AS total, MAX(stock_quantity) AS maximum
                 FROM product_variants WHERE deleted_at IS NULL GROUP BY product_id
             ) s ON s.product_id = p.id
             WHERE p.deleted_at IS NULL AND (? OR p.is_active = 1) AND (? = 0 OR p.id = ?)
             ORDER BY p.id',
            [(int) $includeHidden, $id, $id]
        )->fetchAll(PDO::FETCH_ASSOC);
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
             WHERE p.id = ? AND (p.is_active = 1 OR ?)',
            [$id, (int) $admin]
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
        if ($colorPreviews) {
            return $this->query(
                "SELECT p.slug, p.name, v.id, v.price, s.eu_size, c.name AS color, c.swatch_hex,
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
                 WHERE v.stock_quantity > 0 AND v.deleted_at IS NULL AND p.is_active = 1
                 ORDER BY p.name, c.name, s.eu_size"
            )->fetchAll(PDO::FETCH_ASSOC);
        }
        return $this->query(
            "SELECT p.slug, p.name, v.id, v.price, s.eu_size, c.name AS color,
                CASE WHEN cp.color_id IS NOT NULL THEN CONCAT('controllers/color_photo.php?id=', c.id)
                    WHEN pc.product_id IS NOT NULL THEN CONCAT('controllers/product_cover.php?id=', p.id)
                    ELSE (SELECT i.image_url FROM product_images i WHERE i.product_id = p.id
                        AND i.photography_available = 1 AND i.view_key = 'side'
                        ORDER BY (i.color_id = c.id) DESC, i.sort_order, i.id LIMIT 1) END AS image
             FROM products p JOIN product_variants v ON v.product_id = p.id
             JOIN sizes s ON s.id = v.size_id JOIN product_colors c ON c.id = v.color_id
             LEFT JOIN product_covers pc ON pc.product_id = p.id
             LEFT JOIN product_color_photos cp ON cp.color_id=c.id
             WHERE v.stock_quantity > 0 AND v.deleted_at IS NULL AND p.is_active = 1
             ORDER BY p.name, c.name, s.eu_size"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function storefrontData(?array $catalogProducts = null): array
    {
        $catalogProducts ??= $this->products();
        $products = [];
        foreach ($catalogProducts as $product) {
            $products[(int) $product['id']] = [
                'id' => (int) $product['id'], 'slug' => $product['slug'],
                'name' => $product['name'], 'category' => $product['category'],
                'price' => (float) $product['base_price'], 'description' => $product['description'],
                'cover' => app_url(self::coverPath($product)), 'customCover' => (bool) $product['custom_cover'],
                'colors' => [], 'variants' => [], 'images' => [],
            ];
        }
        $sizes = array_map(static fn (array $row) => [
            'id' => (int) $row['id'], 'eu' => (int) $row['eu_size'], 'footCm' => $row['sample_foot_cm'],
        ], $this->query('SELECT * FROM sizes ORDER BY eu_size')->fetchAll(PDO::FETCH_ASSOC));

        foreach ($this->query('SELECT c.* FROM product_colors c JOIN products p ON p.id = c.product_id WHERE p.is_active = 1 AND EXISTS(SELECT 1 FROM product_variants v WHERE v.color_id=c.id AND v.deleted_at IS NULL) ORDER BY c.id') as $color) {
            $id = (int) $color['product_id'];
            if (!isset($products[$id])) continue;
            $products[$id]['colors'][] = ['id' => (int) $color['id'], 'productId' => $id, 'name' => $color['name'], 'swatch' => $color['swatch_hex']];
        }
        foreach ($this->query('SELECT v.* FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.is_active = 1 AND v.deleted_at IS NULL ORDER BY v.id') as $variant) {
            $id = (int) $variant['product_id'];
            if (!isset($products[$id])) continue;
            $products[$id]['variants'][] = [
                'id' => (int) $variant['id'], 'productId' => $id, 'colorId' => (int) $variant['color_id'],
                'sizeId' => (int) $variant['size_id'], 'sku' => $variant['sku'],
                'price' => (float) $variant['price'], 'stock' => (int) $variant['stock_quantity'],
            ];
        }
        foreach ($this->query('SELECT i.* FROM product_images i JOIN products p ON p.id = i.product_id WHERE p.is_active = 1 ORDER BY i.sort_order, i.id') as $image) {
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

        foreach ($this->query('SELECT cp.color_id,c.product_id FROM product_color_photos cp JOIN product_colors c ON c.id=cp.color_id') as $photo) {
            $id = (int)$photo['product_id']; $colorId = (int)$photo['color_id'];
            if (!isset($products[$id])) continue;
            array_unshift($products[$id]['images'], ['id'=>-1000000-$colorId,'productId'=>$id,'colorId'=>$colorId,'src'=>app_url('controllers/color_photo.php?id='.$colorId),'label'=>'Color photo','view'=>'side','available'=>true,'sample'=>false,'spriteColumn'=>null,'spriteRow'=>null]);
        }
        return ['products' => array_values($products), 'sizes' => $sizes];
    }

    private function reserveIds(string $entity, int $quantity = 1): int
    {
        $id = (int) $this->query('SELECT next_id FROM catalog_sequences WHERE entity = ? FOR UPDATE', [$entity])->fetchColumn();
        $this->query('UPDATE catalog_sequences SET next_id = next_id + ? WHERE entity = ?', [$quantity, $entity]);
        return $id;
    }

    public function save(int $id, array $input, ?array $file, ?int $actor = null): int
    {
        $ops=AdminOperations::enabled($this->db)?new AdminOperations($this->db):null;
        if($ops){if(!$actor)throw new DomainException('An authorized inventory administrator is required.');$ops->require($actor,'inventory');}
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        $category = $input['category'] ?? '';
        $badge = is_string($input['badge'] ?? null) ? trim($input['badge']) : '';
        $price = $input['price'] ?? '';
        $active = (int) (($input['is_active'] ?? '') === '1');
        $color = is_string($input['color_name'] ?? null) ? trim($input['color_name']) : '';
        $swatch = $input['color_swatch'] ?? '';
        $stock = $input['stock'] ?? [];
        $originalStock = $input['original_stock'] ?? [];

        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($description) > 3000
            || !is_string($category) || !isset(self::CATEGORIES[$category]) || mb_strlen($badge) > 20) {
            throw new DomainException('Check the product name, category, description, and badge.');
        }
        if (!is_string($price) || !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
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
        $this->db->beginTransaction();

        try {
            if ($id === 0) {
                $id = $this->reserveIds('product');
                $slug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'), 0, 115);
                $slug = ($slug ?: 'pair') . '-' . $id;
                $this->query('INSERT INTO products (id, slug, name, category, description, base_price, badge, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$id, $slug, $name, $category, $description, $price, $badge ?: null, $active]);
            } else {
                $original = $this->query('SELECT base_price FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
                if (!$original) throw new DomainException('Product not found.');
                $this->query('UPDATE products SET name = ?, category = ?, description = ?, base_price = ?, badge = ?, is_active = ? WHERE id = ?',
                    [$name, $category, $description, $price, $badge ?: null, $active, $id]);
                // Variant prices are managed independently in the variant editor.
            }

            foreach ($stock as $variant => $quantity) {
                $initial = $originalStock[$variant] ?? null;
                $rule = ['options' => ['min_range' => 0, 'max_range' => 99999]];
                if (!is_int($variant) || filter_var($quantity, FILTER_VALIDATE_INT, $rule) === false
                    || filter_var($initial, FILTER_VALIDATE_INT, $rule) === false) {
                    throw new DomainException('Enter a whole stock quantity from 0 to 99,999.');
                }
                if ((int) $quantity === (int) $initial) continue;
                $reason=$ops?AdminOperations::text($input,'stock_reason',1500,true):'';
                $updated = $this->query('UPDATE product_variants SET stock_quantity = ? WHERE product_id = ? AND id = ? AND stock_quantity = ?',
                    [$quantity, $id, $variant, $initial]);
                if ($updated->rowCount() !== 1) {
                    throw new DomainException('Stock changed while you were editing. Reload the product and try again.');
                }
                if($ops)$ops->audit($actor,'inventory',$variant,'Stock adjusted',['quantity'=>(int)$initial],['quantity'=>(int)$quantity,'reason'=>$reason,'product'=>$id]);
            }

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
                    $this->query('INSERT INTO product_variants (id, product_id, color_id, size_id, sku, price) VALUES (?, ?, ?, ?, ?, ?)',
                        [$variantId++, $id, $colorId, $size['id'], 'VELTRA-' . $id . '-' . $colorId . '-' . $size['eu_size'], $price]);
                }
            }
            if ($cover) {
                $this->query('REPLACE INTO product_covers (product_id, mime, content) VALUES (?, ?, ?)', [$id, $cover['mime'], $cover['content']]);
            }
            if($ops)$ops->audit($actor,'product',$id,'Product saved',null,['name'=>$name,'price'=>$price,'published'=>$active]);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function delete(int $id, int $actor): void
    {
        $requests = new CustomDesignRequests($this->db);
        if (!$requests->isAdmin($actor)) throw new DomainException('Administrator access required.');
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) $ops->require($actor, 'inventory');
        if ($id < 1) throw new DomainException('Choose a product to delete.');
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $product = $this->query('SELECT id, name, is_active, deleted_at FROM products WHERE id=? FOR UPDATE', [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$product) throw new DomainException('Product not found.');
            if ($product['deleted_at'] === null) {
                $this->query('UPDATE products SET is_active=0, deleted_at=CURRENT_TIMESTAMP WHERE id=?', [$id]);
                if ($ops) $ops->audit($actor, 'product', $id, 'Product deleted from catalog', $product, ['is_active'=>0, 'deleted'=>true]);
            }
            if ($ownsTransaction) $this->db->commit();
        } catch (Throwable $error) {
            if ($ownsTransaction) $this->db->rollBack();
            throw $error;
        }
    }

    private function readCoverUpload(?array $file): ?array
    {
        if (!$file || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024 || !is_string($path)) {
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

