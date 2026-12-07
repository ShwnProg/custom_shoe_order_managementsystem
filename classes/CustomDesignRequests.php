<?php

final class CustomDesignRequests
{
    public const MAX_REFERENCE_IMAGES = 5;
    public const REFERENCE_KINDS = ['reference', 'reference_2', 'reference_3', 'reference_4', 'reference_5'];
    public const IMAGES = ['reference' => 'Design reference', 'side' => 'Side photo', 'top' => 'Top photo'];

    public static function allowedImageKinds(): array
    {
        return [...self::REFERENCE_KINDS, 'side', 'top'];
    }

    public static function isReferenceKind(string $kind): bool
    {
        return in_array($kind, self::REFERENCE_KINDS, true);
    }

    public static function referenceCount(array $kinds): int
    {
        $count = 0;
        foreach ($kinds as $kind) {
            if (self::isReferenceKind((string) $kind)) {
                $count++;
            }
        }
        return $count;
    }

    public static function imageLabel(string $kind, int $referenceTotal = 1): string
    {
        if ($kind === 'reference') {
            return $referenceTotal > 1 ? 'Design reference 1' : 'Design reference';
        }
        if (str_starts_with($kind, 'reference_')) {
            return 'Design reference ' . substr($kind, 10);
        }
        return self::IMAGES[$kind] ?? ucfirst(str_replace('_', ' ', $kind));
    }
    public const STATUSES = [
        'cancelled' => 'Cancelled',
        'rejected' => 'Rejected',
        'under_review' => 'Under Review', 'changes_requested' => 'Changes Requested',
        'quoted' => 'Quote Ready', 'declined' => 'Quote Declined', 'accepted' => 'Quote Accepted',
        'in_production' => 'In Production', 'quality_check' => 'Quality Check',
        'shipped' => 'Shipped', 'ready_for_pickup' => 'Ready for Pickup', 'completed' => 'Completed',
    ];
    public const ADMIN_FILTERS = [
        'requests' => [
            '' => ['All requests', '1 = 1'],
            'review' => ['Needs review', "r.status = 'under_review'"],
            'revision' => ['Changes requested', "r.status = 'changes_requested'"],
            'quoted' => ['Quote sent', "r.status = 'quoted'"],
            'declined' => ['Quote declined', "r.status = 'declined'"],
        ],
        'payments' => [
            '' => ['Awaiting verification', "r.status = 'accepted' AND r.payment_verified = 0"],
            'verified' => ['Verified payments', 'r.payment_verified = 1'],
        ],
        'production' => [
            '' => ['All production orders', "r.status IN ('accepted', 'in_production', 'quality_check')"],
            'receipt' => ['Awaiting shoes', "r.status = 'accepted' AND r.shoe_source = 'own' AND r.shoes_received = 0"],
            'inspection' => ['Awaiting inspection', "r.status = 'accepted' AND r.shoe_source = 'own' AND r.shoes_received = 1 AND r.shoes_inspected = 0"],
            'ready' => ['Ready to start', "r.status = 'accepted' AND r.payment_verified = 1 AND (r.shoe_source IN ('catalog', 'studio') OR (r.shoes_received = 1 AND r.shoes_inspected = 1))"],
            'working' => ['In production', "r.status = 'in_production'"],
            'quality' => ['Quality check', "r.status = 'quality_check'"],
        ],
        'fulfillment' => [
            '' => ['All fulfillment orders', "r.status IN ('quality_check', 'shipped', 'ready_for_pickup', 'completed')"],
            'quality' => ['Quality check', "r.status = 'quality_check'"],
            'shipped' => ['Shipped', "r.status = 'shipped'"],
            'pickup' => ['Ready for pickup', "r.status = 'ready_for_pickup'"],
            'completed' => ['Completed', "r.status = 'completed'"],
        ],
    ];

    public function __construct(private PDO $db) {}

    public static function statusLabel(string $status, string $source=''): string {
        if ($source==='studio') {
            if (in_array($status,['under_review','quoted','declined'],true)) return 'Checkout needed';
            if ($status==='accepted') return 'Order placed';
        }
        return self::STATUSES[$status] ?? $status;
    }

    private function rows(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function write(string $sql, array $params): void
    {
        $this->db->prepare($sql)->execute($params);
    }

    public function isAdmin(int $user): bool
    {
        return AdminAccess::allowed($this->db,$user);
    }

    public function catalog(): array
    {
        return (new Catalog($this->db))->availablePairs(true);
    }

    public function listing(?int $owner): array
    {
        $where = $owner === null ? '' : 'WHERE r.user_id = ?';
        return $this->rows(
            "SELECT r.*, u.firstname, u.lastname, u.email FROM custom_design_requests r
             JOIN users u ON u.user_id = r.user_id $where ORDER BY r.updated_at DESC, r.id DESC",
            $owner === null ? [] : [$owner]
        );
    }

    public function adminQueue(string $section, string $filter, string $search, int $limit, int $offset = 0, string $source = 'all'): array
    {
        if (!in_array($source, ['all', 'studio', 'reference'], true)) throw new InvalidArgumentException('Unsupported order source.');
        $filters = self::ADMIN_FILTERS[$section] ?? [];
        if($section==='fulfillment')$filters['dispatch']=['Ready to dispatch',AdminDashboard::dispatchCondition($this->db)];
        if($section==='production'&&AdminOperations::enabled($this->db))$filters['overdue']=['Overdue jobs',"r.status IN ('accepted','in_production','quality_check') AND EXISTS(SELECT 1 FROM admin_order_work w WHERE w.order_kind='request' AND w.order_id=r.id AND w.due_date<CURRENT_DATE())"];
        if (isset($filters[$filter])) $condition = $filters[$filter][1];
        elseif ($section === 'requests' && isset(self::STATUSES[$filter])) $condition = "r.status = '" . $filter . "'";
        else throw new InvalidArgumentException('Unsupported order status.');
        $condition = '(' . $condition . ')';
        if ($source==='studio' && $filter==='review') $condition="r.status IN ('under_review','quoted','declined')";
        if ($source === 'studio') $condition .= " AND r.shoe_source = 'studio'";
        if ($source === 'reference') $condition .= " AND r.shoe_source IN ('own', 'catalog')";
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $params = [];
        if ($search !== '') {
            $condition .= " AND (LOCATE(?, CONCAT('VR-', LPAD(r.id, GREATEST(5, CHAR_LENGTH(r.id)), '0'))) > 0
                OR LOCATE(?, CONCAT_WS(' ', u.firstname, u.lastname)) > 0)";
            $params = [$search, $search];
        }
        return $this->rows(
            "SELECT r.id, r.status, r.shoe_source, r.shoe_snapshot, r.updated_at, r.payment_verified,
                    u.firstname, u.lastname, u.email,
                    q.customization_centavos + q.shoe_centavos + q.delivery_centavos AS quote_total
             FROM custom_design_requests r
             JOIN users u ON u.user_id = r.user_id
             LEFT JOIN custom_request_quotes q ON q.request_id = r.id
             WHERE $condition ORDER BY r.updated_at DESC, r.id DESC LIMIT $limit OFFSET $offset",
            $params
        );
    }

    public function adminDashboardCounts(): array
    {
        $counts = [
            'review' => "r.status = 'under_review' AND r.shoe_source IN ('own', 'catalog')",
            'studio_review' => "r.status = 'under_review' AND r.shoe_source = 'studio'",
            'payment' => self::ADMIN_FILTERS['payments'][''][1],
            'inspection' => self::ADMIN_FILTERS['production']['inspection'][1],
            'production' => self::ADMIN_FILTERS['production']['working'][1],
        ];
        $fields = [];
        foreach ($counts as $key => $condition) {
            $fields[] = "COUNT(CASE WHEN $condition THEN 1 END) AS `$key`";
        }
        return $this->rows('SELECT ' . implode(', ', $fields) . ' FROM custom_design_requests r')[0];
    }

    public function find(int $id, ?int $owner): ?array
    {
        $where = $owner === null ? '' : ' AND r.user_id = ?';
        return $this->rows(
            "SELECT r.*, u.firstname, u.lastname, u.email FROM custom_design_requests r
             JOIN users u ON u.user_id = r.user_id WHERE r.id = ?$where",
            $owner === null ? [$id] : [$id, $owner]
        )[0] ?? null;
    }

    public function history(int $id): array
    {
        return $this->rows('SELECT label, message, created_at FROM custom_request_events WHERE request_id = ? ORDER BY id DESC', [$id]);
    }

    public function quote(int $id): ?array
    {
        return $this->rows('SELECT * FROM custom_request_quotes WHERE request_id = ?', [$id])[0] ?? null;
    }

    public function imageKinds(int $id): array
    {
        $kinds = array_column($this->rows('SELECT kind FROM custom_request_images WHERE request_id = ?', [$id]), 'kind');
        $order = array_flip(self::allowedImageKinds());
        usort($kinds, static function (string $a, string $b) use ($order): int {
            return ($order[$a] ?? 999) <=> ($order[$b] ?? 999) ?: strcmp($a, $b);
        });
        return $kinds;
    }

    public function image(int $id, string $kind): ?array
    {
        return $this->rows('SELECT mime, content FROM custom_request_images WHERE request_id = ? AND kind = ?', [$id, $kind])[0] ?? null;
    }

    public function submitted(int $user, string $key): ?int
    {
        $row = $this->rows('SELECT id FROM custom_design_requests WHERE user_id = ? AND submission_key = ?', [$user, $key])[0] ?? null;
        return $row ? (int) $row['id'] : null;
    }

    private function normalizeUploadedFiles(array $entry): array
    {
        if (!isset($entry['error'])) {
            return [];
        }
        $normalized = [];
        if (is_array($entry['error'])) {
            foreach ($entry['error'] as $index => $errorCode) {
                if ((int) $errorCode === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $normalized[] = [
                    'name' => $entry['name'][$index] ?? '',
                    'tmp_name' => $entry['tmp_name'][$index] ?? '',
                    'error' => (int) $errorCode,
                    'size' => (int) ($entry['size'][$index] ?? 0),
                ];
            }
            return $normalized;
        }
        if ((int) $entry['error'] === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        return [[
            'name' => $entry['name'] ?? '',
            'tmp_name' => $entry['tmp_name'] ?? '',
            'error' => (int) $entry['error'],
            'size' => (int) ($entry['size'] ?? 0),
        ]];
    }

    private function validateImageFile(array $file, string $label): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            throw new DomainException($label . ' must be 2 MB or smaller.');
        }
        $path = (string) ($file['tmp_name'] ?? '');
        $image = $path !== '' ? @getimagesize($path) : false;
        $mime = $image ? $image['mime'] : null;
        if ($mime && class_exists(finfo::class) && (new finfo(FILEINFO_MIME_TYPE))->file($path) !== $mime) {
            $mime = null;
        }
        if (!$image || $image['mime'] !== $mime || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $image[0] > 6000 || $image[1] > 6000) {
            throw new DomainException($label . ' must be a JPG, PNG, or WebP image up to 6000 × 6000 pixels.');
        }
        return ['mime' => $mime, 'content' => file_get_contents($path)];
    }

    public function validateDesign(array $input, array $files, array $existing): array
    {
        $source = $input['shoe_source'] ?? '';
        if (!in_array($source, ['own', 'catalog'], true)) {
            throw new DomainException('Choose where your shoes come from.');
        }
        $variant = null;
        if ($source === 'catalog') {
            foreach ($this->catalog() as $choice) {
                if ((string) $choice['id'] === ($input['variant_id'] ?? null)) {
                    $variant = $choice;
                    break;
                }
            }
            if (!$variant) {
                throw new DomainException('Choose an available VELTRA shoe, color, and size.');
            }
        }
        $images = [];
        $newReferenceFiles = $this->normalizeUploadedFiles($files['reference'] ?? []);
        $orderedReferences = [];
        if (isset($input['reference_order']) && is_array($input['reference_order'])) {
            $usedExisting = [];
            $usedNew = [];
            foreach ($input['reference_order'] as $token) {
                if (!is_string($token)) {
                    continue;
                }
                if (str_starts_with($token, 'existing:')) {
                    $oldKind = substr($token, 9);
                    if (self::isReferenceKind($oldKind) && array_key_exists($oldKind, $existing) && !isset($usedExisting[$oldKind])) {
                        $usedExisting[$oldKind] = true;
                        $orderedReferences[] = $existing[$oldKind] === null ? ['existing_kind' => $oldKind] : $existing[$oldKind];
                    }
                } elseif (str_starts_with($token, 'file:')) {
                    $fileIndex = filter_var(substr($token, 5), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                    if ($fileIndex !== false && isset($newReferenceFiles[$fileIndex]) && !isset($usedNew[$fileIndex])) {
                        $usedNew[$fileIndex] = true;
                        $orderedReferences[] = ['file' => $newReferenceFiles[$fileIndex]];
                    }
                }
            }
            foreach ($newReferenceFiles as $fileIndex => $file) {
                if (!isset($usedNew[$fileIndex])) {
                    $orderedReferences[] = ['file' => $file];
                }
            }
        } else {
            $managed = ($input['reference_managed'] ?? '') === '1' || isset($input['keep_reference_kinds']);
            if ($managed) {
                $seenExisting = [];
                foreach ((array) ($input['keep_reference_kinds'] ?? []) as $oldKind) {
                    if (is_string($oldKind) && self::isReferenceKind($oldKind) && array_key_exists($oldKind, $existing) && !isset($seenExisting[$oldKind])) {
                        $seenExisting[$oldKind] = true;
                        $orderedReferences[] = $existing[$oldKind] === null ? ['existing_kind' => $oldKind] : $existing[$oldKind];
                    }
                }
            } elseif (($input['keep_reference'] ?? '') === '1' && !$newReferenceFiles) {
                foreach (self::REFERENCE_KINDS as $oldKind) {
                    if (array_key_exists($oldKind, $existing)) {
                        $orderedReferences[] = $existing[$oldKind] === null ? ['existing_kind' => $oldKind] : $existing[$oldKind];
                    }
                }
            }
            foreach ($newReferenceFiles as $file) {
                $orderedReferences[] = ['file' => $file];
            }
        }

        if (!$orderedReferences) {
            throw new DomainException('Add your ' . strtolower(self::IMAGES['reference']) . '.');
        }
        if (count($orderedReferences) > self::MAX_REFERENCE_IMAGES) {
            throw new DomainException('Upload up to ' . self::MAX_REFERENCE_IMAGES . ' design reference images.');
        }
        foreach ($orderedReferences as $index => $entry) {
            $targetKind = self::REFERENCE_KINDS[$index];
            $images[$targetKind] = isset($entry['file'])
                ? $this->validateImageFile($entry['file'], self::IMAGES['reference'])
                : $entry;
        }

        if ($source === 'own') {
            foreach (['side', 'top'] as $kind) {
                $uploaded = $this->normalizeUploadedFiles($files[$kind] ?? []);
                if (!$uploaded) {
                    if (($input['keep_' . $kind] ?? '') === '1' && array_key_exists($kind, $existing)) {
                        $images[$kind] = $existing[$kind];
                        continue;
                    }
                    throw new DomainException('Add your ' . strtolower(self::IMAGES[$kind]) . '.');
                }
                $images[$kind] = $this->validateImageFile($uploaded[0], self::IMAGES[$kind]);
            }
        }
        return ['source' => $source, 'shoe' => $variant, 'images' => $images, 'notes' => $this->message($input, 'notes')];
    }

    private function message(array $input, string $field, bool $required = false): string
    {
        $value = trim((string) ($input[$field] ?? ''));
        if (mb_strlen($value) > 1500 || ($required && $value === '')) {
            throw new DomainException('Fill in ' . str_replace('_', ' ', $field) . ' using up to 1,500 characters.');
        }
        return $value;
    }

    private function money(array $input, string $field): int
    {
        $value = trim((string) ($input[$field] ?? ''));
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/D', $value)) {
            throw new DomainException('Enter a valid amount for ' . str_replace('_', ' ', $field) . '.');
        }
        [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($decimal, 2, '0');
    }

    private function event(int $id, int $user, string $label, string $message = ''): void
    {
        $this->write('INSERT INTO custom_request_events (request_id, actor_id, label, message) VALUES (?, ?, ?, ?)', [$id, $user, $label, $message]);
        if(AdminOperations::enabled($this->db))(new AdminOperations($this->db))->audit($user,'request',$id,$label,null,['message'=>$message]);
    }

    private function storeImages(int $id, array $images): void
    {
        $saved = [];
        $needsSaved = false;
        foreach ($images as $kind => $image) {
            if (is_array($image) && isset($image['existing_kind']) && $image['existing_kind'] !== $kind) {
                $needsSaved = true;
                break;
            }
        }
        if ($needsSaved) {
            foreach ($this->rows('SELECT kind, mime, content FROM custom_request_images WHERE request_id = ?', [$id]) as $row) {
                $saved[$row['kind']] = ['mime' => $row['mime'], 'content' => $row['content']];
            }
        }
        foreach ($this->imageKinds($id) as $existingKind) {
            if (!array_key_exists($existingKind, $images)) {
                $this->write('DELETE FROM custom_request_images WHERE request_id = ? AND kind = ?', [$id, $existingKind]);
            }
        }
        foreach ($images as $kind => $image) {
            if ($image === null) {
                continue;
            }
            if (is_array($image) && isset($image['existing_kind'])) {
                $fromKind = $image['existing_kind'];
                if ($fromKind !== $kind && isset($saved[$fromKind])) {
                    $this->write(
                        'REPLACE INTO custom_request_images (request_id, kind, mime, content) VALUES (?, ?, ?, ?)',
                        [$id, $kind, $saved[$fromKind]['mime'], $saved[$fromKind]['content']]
                    );
                }
                continue;
            }
            $this->write(
                'REPLACE INTO custom_request_images (request_id, kind, mime, content) VALUES (?, ?, ?, ?)',
                [$id, $kind, $image['mime'], $image['content']]
            );
        }
    }

    public function submit(int $user, string $key, array $design): int
    {
        CustomerAccess::requireOwner($this->db,$user);
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) $this->db->beginTransaction();
        try {
            $this->write(
                'INSERT INTO custom_design_requests (user_id, submission_key, shoe_source, variant_id, shoe_snapshot, notes) VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)',
                [$user, $key, $design['source'], $design['shoe']['id'] ?? null, json_encode($design['shoe']), $design['notes']]
            );
            $id = (int) $this->db->lastInsertId();
            if (!$this->history($id)) {
                (new DeliveryWorkflow($this->db))->begin('request',$id);
                $this->storeImages($id, $design['images']);
                $this->event($id, $user, 'Design request submitted');
            }
            if ($ownsTransaction) $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($ownsTransaction) $this->db->rollBack();
            throw $error;
        }
    }

    private function archiveReference(array $request, int $actor): void
    {
        if (!AdminOperations::enabled($this->db)) return;
        $images = [];
        foreach ($this->rows('SELECT kind,mime,content FROM custom_request_images WHERE request_id=?', [$request['id']]) as $image) {
            $images[$image['kind']] = ['mime'=>$image['mime'], 'base64'=>base64_encode($image['content'])];
        }
        $last = $this->rows('SELECT MAX(revision) AS last_revision FROM admin_design_revisions WHERE request_id=?', [$request['id']])[0]['last_revision'];
        $revision = $last === null ? 0 : (int)$last + 1;
        $snapshot=['type'=>'reference','source'=>$request['shoe_source'],'shoe'=>json_decode($request['shoe_snapshot']??'null',true),'notes'=>$request['notes'],'images'=>$images];
        $preview=isset($images['reference'])?base64_decode($images['reference']['base64'],true):null;
        $this->write('INSERT INTO admin_design_revisions(request_id,revision,configuration_snapshot,preview_mime,preview,notes,actor_id) VALUES(?,?,?,?,?,?,?)', [$request['id'],$revision,json_encode($snapshot),$images['reference']['mime']??null,$preview,$request['notes'],$actor]);
    }

    public function change(int $id, int $actor, bool $admin, int $version, string $action, array $input, ?array $design = null): void
    {
        $this->db->beginTransaction();
        try {
            $request = $this->rows('SELECT * FROM custom_design_requests WHERE id = ? FOR UPDATE', [$id])[0] ?? null;
            if (!$request || (!$admin && (int) $request['user_id'] !== $actor) || (int) $request['version'] !== $version) {
                throw new DomainException('This request has changed. Reload it and try again.');
            }
            $status = $request['status'];
            if(RefundRequests::blocked($this->db,'request',$id))throw new DomainException('Resolve the active return/refund request before changing this order.');
            if (DeliveryWorkflow::managed($request)) {
                if ($admin && !in_array($action,['quote','request_changes'],true)) throw new DomainException('Use the assigned delivery workflow for this order.');
                if (!$admin && $action==='accept') {
                    $method=$input['payment_method']??'';
                    if(!in_array($method,['card','cod'],true))throw new DomainException('Choose Card or Cash on Delivery.');
                    if($method==='card'&&!StripeCardPayments::available($this->db))throw new DomainException('Card payment is unavailable. Choose COD or retry later.');
                    $this->write('UPDATE custom_design_requests SET payment_method=? WHERE id=?',[$method,$id]);
                }
            }
            if ($request['shoe_source']==='studio' && in_array($action,['quote','accept','decline'],true)) throw new DomainException('3D designs use calculated checkout prices. Continue through checkout instead of sending or accepting a quote.');
            if($admin && AdminOperations::enabled($this->db)){
                $ops=new AdminOperations($this->db);
                $ops->require($actor, in_array($action,['quote','request_changes'],true)?'review':($action==='verify_payment'?'payments':'production'));
                if($action==='verify_payment'){
                    $due=$ops->order('request',$id)['due_centavos'];
                    if(!$due||$ops->totals('request',$id)['received']<(int)$due)throw new DomainException('Record and verify payment entries in the payment section first.');
                }
                if(in_array($action,['shipped','ready_for_pickup'],true)&&$ops->work('request',$request)['qc_state']!=='pass')throw new DomainException('Pass the quality-control checklist before fulfillment.');
                if($action==='inspect'&&trim((string)$ops->work('request',$request)['receipt_notes'])==='')throw new DomainException('Record the received shoe condition and inspection notes first.');
            }
            $own = $request['shoe_source'] === 'own';
            $catalog = $request['shoe_source'] === 'catalog';
            $payment = (bool) $request['payment_verified'];
            $received = (bool) $request['shoes_received'];
            $inspected = (bool) $request['shoes_inspected'];
            $message = '';
            $label = null;

            if ($admin && $status === 'under_review' && $action === 'request_changes') {
                $status = 'changes_requested';
                $message = $this->message($input, 'message', true);
            } elseif (!$admin && $status === 'changes_requested' && $action === 'revise' && $design !== null) {
                if (!empty(json_decode($request['shoe_snapshot']??'null',true)['request_details']) && empty($design['shoe']['request_details'])) {
                    $design['shoe']=($design['shoe']??[])+['request_details'=>json_decode($request['shoe_snapshot'],true)['request_details']];
                }
                if (AdminOperations::enabled($this->db) && !$this->rows('SELECT 1 FROM admin_design_revisions WHERE request_id=? LIMIT 1',[$id])) $this->archiveReference($request,$actor);
                $this->write('UPDATE custom_design_requests SET shoe_source = ?, variant_id = ?, shoe_snapshot = ?, notes = ? WHERE id = ?',
                    [$design['source'], $design['shoe']['id'] ?? null, json_encode($design['shoe']), $design['notes'], $id]);
                $this->storeImages($id, $design['images']);
                $this->archiveReference(['id'=>$id,'shoe_source'=>$design['source'],'shoe_snapshot'=>json_encode($design['shoe']),'notes'=>$design['notes']],$actor);
                $status = 'under_review';
                $label = 'Revised design submitted';
            } elseif (!$admin && $status === 'changes_requested' && $action === 'revise_studio' && $request['shoe_source'] === 'studio') {
                $message = $this->message($input, 'notes', true);
                $this->write('UPDATE custom_design_requests SET notes = ? WHERE id = ?', [$message, $id]);
                $status = 'under_review';
                $label = 'Design update submitted';
            } elseif ($admin && $status === 'under_review' && $action === 'quote') {
                $catalogPrice = $catalog ? ($this->rows('SELECT price FROM product_variants WHERE id = ? AND deleted_at IS NULL AND stock_quantity > 0', [$request['variant_id']])[0]['price'] ?? null) : '0';
                if ($catalogPrice === null) {
                    throw new DomainException('This size is sold out. Request a change to the shoe selection.');
                }
                $message = $this->message($input, 'message');
                $custom = $this->money($input, 'customization_cost');
                $shoe = $this->money(['shoe_price' => $catalogPrice], 'shoe_price');
                $delivery = $this->money($input, 'delivery_cost');
                $snapshot = json_decode($request['shoe_snapshot'] ?? 'null', true);
                if (($snapshot['request_details']['fulfillment'] ?? null) === 'pickup' && $delivery > 0) throw new DomainException('Store pickup must not include a delivery charge.');
                if ($request['shoe_source'] === 'studio' && isset($snapshot['pricing']['lineCentavos']) && $custom !== (int)$snapshot['pricing']['lineCentavos'] && $message === '') throw new DomainException('Explain why the final quote differs from the design estimate.');
                if ($custom + $shoe + $delivery === 0) {
                    throw new DomainException('Enter a quote amount greater than zero.');
                }
                $shippingInstructions = '';
                if ($own) {
                    if (DeliveryWorkflow::managed($request) && (new CustomerAddress($this->db))->installed()) {
                        $shopAddress = AdminSettings::shippingAddress($this->db);
                        if ($shopAddress === '') throw new DomainException('Set the shop shipping address in General Settings before sending this quote.');
                        $notes = AdminOperations::text($input, 'shoe_instructions', 1050);
                        $shippingInstructions = $shopAddress . ($notes !== '' ? "\n\n" . $notes : '');
                    } else {
                        $shippingInstructions = $this->message($input, 'shoe_instructions', true);
                    }
                }
                $this->write('REPLACE INTO custom_request_quotes VALUES (?, ?, ?, ?, ?, ?, ?)', [
                    $id, $custom, $shoe, $delivery, StripeCardPayments::INSTRUCTIONS,
                    $shippingInstructions, $message,
                ]);
                $status = 'quoted';
                $label = 'Quote sent';
            } elseif (!$admin && $status === 'quoted' && $action === 'accept') {
                $addresses = new CustomerAddress($this->db);
                if (DeliveryWorkflow::managed($request) && $addresses->installed()) {
                    $savedAddress = $addresses->saved($actor);
                    if ($savedAddress === '') throw new DomainException(CustomerAddress::REQUIRED);
                    $snapshot = json_decode($request['shoe_snapshot'] ?? 'null', true) ?? [];
                    if (empty($snapshot['request_details']['delivery_address'])) {
                        $details = $snapshot['request_details'] ?? [];
                        $details['fulfillment'] = 'delivery';
                        $details['delivery_address'] = $savedAddress;
                        $snapshot['request_details'] = $details;
                        $this->write('UPDATE custom_design_requests SET shoe_snapshot=? WHERE id=?', [json_encode($snapshot, JSON_THROW_ON_ERROR), $id]);
                    }
                }
                if ($catalog) {
                    $reserve = $this->db->prepare('UPDATE product_variants SET stock_quantity = stock_quantity - 1 WHERE id = ? AND deleted_at IS NULL AND stock_quantity > 0');
                    $reserve->execute([$request['variant_id']]);
                    if ($reserve->rowCount() !== 1) {
                        throw new DomainException('This size has sold out. Ask VELTRA for a different size or decline this quote.');
                    }
                    if(AdminOperations::enabled($this->db)){
                        $quantity=(int)$this->db->query('SELECT stock_quantity FROM product_variants WHERE id='.(int)$request['variant_id'])->fetchColumn();
                        Inventory::record($this->db,(int)$request['variant_id'],$quantity+1,$quantity,$actor,'order','Customization quote accepted',['request_id'=>$id]);
                        $reservationOps=new AdminOperations($this->db);$reservationOps->work('request',$request,true);$reservationOps->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind='request' AND order_id=?",[$id]);(new OrderReservations($this->db))->deadline('request',$id,true);
                        (new AdminOperations($this->db))->audit($actor,'inventory',(int)$request['variant_id'],'Customization quote accepted',['quantity'=>$quantity+1],['quantity'=>$quantity,'request_id'=>$id]);
                    }
                }
                $status = 'accepted';
                if(DeliveryWorkflow::managed($request) && ($input['payment_method']??'')==='cod')(new OrderReservations($this->db))->deadline('request',$id,false);
            } elseif (!$admin && $status === 'quoted' && $action === 'decline') {
                $status = 'declined';
            } elseif ($admin && $status === 'accepted' && $action === 'verify_payment' && !$payment) {
                $payment = true;
                $label = 'Payment verified';
            } elseif ($admin && $status === 'accepted' && $action === 'receive' && $own && !$received) {
                $received = true;
                $label = 'Shoes received';
            } elseif ($admin && $status === 'accepted' && $action === 'inspect' && $own && $received && !$inspected) {
                $inspected = true;
                $label = 'Shoes inspected';
            } elseif ($admin && $status === 'accepted' && $action === 'produce' && $payment && (!$own || ($received && $inspected))) {
                $status = 'in_production';
            } elseif ($admin && $status === 'in_production' && $action === 'quality_check') {
                $status = 'quality_check';
            } elseif ($admin && $status === 'quality_check' && in_array($action, ['shipped', 'ready_for_pickup'], true)) {
                $snapshot = json_decode($request['shoe_snapshot'] ?? 'null', true);
                $fulfillment = $snapshot['request_details']['fulfillment'] ?? null;
                if (($fulfillment === 'pickup' && $action === 'shipped') || ($fulfillment === 'delivery' && $action === 'ready_for_pickup')) throw new DomainException('Use the fulfillment method selected by the customer.');
                $status = $action;
                $message = $this->message($input, 'message');
            } elseif ($admin && in_array($status, ['shipped', 'ready_for_pickup'], true) && $action === 'complete') {
                $status = 'completed';
            } else {
                throw new DomainException('This action is unavailable for the current request.');
            }

            $this->write('UPDATE custom_design_requests SET status = ?, payment_verified = ?, shoes_received = ?, shoes_inspected = ?, version = version + 1 WHERE id = ?',
                [$status, (int) $payment, (int) $received, (int) $inspected, $id]);
            $this->event($id, $actor, $label ?? self::STATUSES[$status], $message);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}

