<?php

final class ProductVariants
{
    public function __construct(private PDO $db) {}
    private function query(string $sql, array $params = []): PDOStatement {
        $statement = $this->db->prepare($sql); $statement->execute($params); return $statement;
    }
    public function listing(int $product): array {
        return $this->query('SELECT v.*, c.name AS color, c.swatch_hex, s.eu_size, EXISTS(SELECT 1 FROM product_color_photos cp WHERE cp.color_id=c.id) AS has_photo FROM product_variants v JOIN product_colors c ON c.id=v.color_id JOIN sizes s ON s.id=v.size_id WHERE v.product_id=? AND v.deleted_at IS NULL ORDER BY c.name,s.eu_size', [$product])->fetchAll(PDO::FETCH_ASSOC);
    }
    public function colors(int $product): array {
        return $this->query("SELECT c.*, EXISTS(SELECT 1 FROM product_color_photos cp WHERE cp.color_id=c.id) AS has_photo,
            i.image_url AS original_image, i.sprite_column, i.sprite_row
            FROM product_colors c LEFT JOIN product_images i ON i.id=(SELECT photo.id FROM product_images photo WHERE photo.color_id=c.id AND photo.photography_available=1 ORDER BY (photo.view_key='side') DESC,photo.sort_order,photo.id LIMIT 1)
            WHERE c.product_id=? ORDER BY c.name", [$product])->fetchAll(PDO::FETCH_ASSOC);
    }
    public function sizes(): array { return $this->query('SELECT * FROM sizes ORDER BY eu_size')->fetchAll(PDO::FETCH_ASSOC); }
    private function reserve(string $entity): int {
        $id = (int)$this->query('SELECT next_id FROM catalog_sequences WHERE entity=? FOR UPDATE', [$entity])->fetchColumn();
        if (!$id) throw new DomainException('Catalog numbering is unavailable.');
        $this->query('UPDATE catalog_sequences SET next_id=next_id+1 WHERE entity=?', [$entity]); return $id;
    }
    private function authorize(int $actor): ?AdminOperations {
        if (!(new CustomDesignRequests($this->db))->isAdmin($actor)) throw new DomainException('Administrator access required.');
        $ops = AdminOperations::enabled($this->db) ? new AdminOperations($this->db) : null;
        if ($ops) $ops->require($actor, 'inventory'); return $ops;
    }
    public function save(int $product, int $id, int $actor, array $input, ?array $file): int {
        $ops = $this->authorize($actor);
        $price = AdminOperations::money($input['variant_price'] ?? null);
        $stock = filter_var($input['variant_stock'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>99999]]);
        $size = filter_var($input['size_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($stock === false || !$size || !$this->query('SELECT 1 FROM sizes WHERE id=?', [$size])->fetchColumn()) throw new DomainException('Choose a valid size and stock quantity.');
        $photo = self::readPhoto($file);
        $own = !$this->db->inTransaction(); if ($own) $this->db->beginTransaction();
        try {
            if (!$this->query('SELECT id FROM products WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$product])->fetchColumn()) throw new DomainException('Product not found.');
            $old = $id ? $this->query('SELECT * FROM product_variants WHERE id=? AND product_id=? AND deleted_at IS NULL FOR UPDATE', [$id,$product])->fetch(PDO::FETCH_ASSOC) : null;
            if ($id && !$old) throw new DomainException('This variant is no longer available.');
            if ($old && ((string)$old['version'] !== (string)($input['variant_version'] ?? '') || (string)$old['stock_quantity'] !== (string)($input['original_stock'] ?? ''))) throw new DomainException('This variant changed while you were editing. Reload before saving.');
            $color = filter_var($input['color_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
            if (!$color) {
                if (($input['color_id'] ?? '') !== 'new') throw new DomainException('Choose a color.');
                $name = AdminOperations::text($input, 'new_color_name', 80, true);
                $swatch = $input['new_color_swatch'] ?? '';
                if (!is_string($swatch) || !preg_match('/^#[a-f0-9]{6}$/iD', $swatch)) throw new DomainException('Choose a valid color swatch.');
                if ($this->query('SELECT id FROM product_colors WHERE product_id=? AND name=?', [$product,$name])->fetchColumn()) throw new DomainException('That color already exists. Select it from the color list.');
                $color = $this->reserve('color');
                $this->query('INSERT INTO product_colors(id,product_id,name,swatch_hex) VALUES(?,?,?,?)', [$color,$product,$name,$swatch]);
            } elseif (!$this->query('SELECT id FROM product_colors WHERE id=? AND product_id=?', [$color,$product])->fetchColumn()) throw new DomainException('Choose a color belonging to this product.');
            if ($old && ((int)$old['color_id'] !== (int)$color || (int)$old['size_id'] !== (int)$size)) {
                $used = $this->query('SELECT (EXISTS(SELECT 1 FROM ready_pair_orders WHERE variant_id=?) OR EXISTS(SELECT 1 FROM ready_pair_order_items WHERE variant_id=?) OR EXISTS(SELECT 1 FROM custom_design_requests WHERE variant_id=?))', [$id,$id,$id])->fetchColumn();
                if ($used) throw new DomainException('This variant belongs to existing orders. Add a new variant for a different color or size; its price, stock and photo can still be edited.');
            }
            $duplicate = $this->query('SELECT * FROM product_variants WHERE product_id=? AND color_id=? AND size_id=? FOR UPDATE', [$product,$color,$size])->fetch(PDO::FETCH_ASSOC);
            if ($duplicate && (int)$duplicate['id'] !== $id && ($id || $duplicate['deleted_at'] === null)) throw new DomainException('This color and size already exists. Choose another combination or add it separately if it was removed.');
            $stockChanged = $old && (int)$old['stock_quantity'] !== $stock;
            $reason = AdminOperations::text($input, 'stock_reason', 1500, (bool)$stockChanged);
            // Reuse removed combinations so historical inventory references remain valid.
            if (!$id && $duplicate) $id = (int)$duplicate['id'];
            if ($id) {
                $this->query('UPDATE product_variants SET color_id=?,size_id=?,price=?,stock_quantity=?,deleted_at=NULL,version=version+1 WHERE id=? AND product_id=?', [$color,$size,number_format($price/100,2,'.',''),$stock,$id,$product]);
            } else {
                $id = $this->reserve('variant');
                $this->query('INSERT INTO product_variants(id,product_id,color_id,size_id,sku,price,stock_quantity) VALUES(?,?,?,?,?,?,?)', [$id,$product,$color,$size,'VELTRA-'.$product.'-V'.$id,number_format($price/100,2,'.',''),$stock]);
            }
            if ($photo) $this->query('REPLACE INTO product_color_photos(color_id,mime,content) VALUES(?,?,?)', [$color,$photo['mime'],$photo['content']]);
            if ($ops) $ops->audit($actor,'inventory',$id,$old?'Variant updated':'Variant added',$old,['product'=>$product,'color'=>$color,'size'=>$size,'price_centavos'=>$price,'stock'=>$stock,'reason'=>$reason,'photo_updated'=>(bool)$photo]);
            if ($own) $this->db->commit(); return $id;
        } catch (Throwable $error) { if ($own) $this->db->rollBack(); throw $error; }
    }
    public function delete(int $product, int $id, int $actor, array $input): void {
        $ops = $this->authorize($actor);
        $own = !$this->db->inTransaction(); if ($own) $this->db->beginTransaction();
        try {
            $old = $this->query('SELECT * FROM product_variants WHERE id=? AND product_id=? FOR UPDATE', [$id,$product])->fetch(PDO::FETCH_ASSOC);
            if (!$old) throw new DomainException('Variant not found.');
            if ($old['deleted_at'] === null) {
                if ((string)$old['version'] !== (string)($input['variant_version']??'') || (string)$old['stock_quantity'] !== (string)($input['original_stock']??'')) throw new DomainException('Stock or variant details changed. Reload before deleting.');
                $this->query('UPDATE product_variants SET deleted_at=NOW(),version=version+1 WHERE id=?', [$id]);
                if ($ops) $ops->audit($actor,'inventory',$id,'Variant deleted',$old,['product'=>$product]);
            }
            if ($own) $this->db->commit();
        } catch(Throwable $error) { if($own) $this->db->rollBack(); throw $error; }
    }
    public static function readPhoto(?array $file): ?array {
        if (!$file || ($file['error']??UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($file['error']??null)!==UPLOAD_ERR_OK || ($file['size']??0)>2*1024*1024 || !is_uploaded_file($file['tmp_name']??'')) throw new DomainException('Choose a JPG, PNG or WebP photo up to 2 MB.');
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true) || $info[0]>6000 || $info[1]>6000) throw new DomainException('Use a JPG, PNG or WebP image up to 6000 × 6000 pixels.');
        return ['mime'=>$info['mime'],'content'=>file_get_contents($file['tmp_name'])];
    }
}
