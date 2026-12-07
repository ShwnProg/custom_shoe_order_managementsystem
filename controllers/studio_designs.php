<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/auth_guard.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$respond = static function (int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
};
if (!$conn) $respond(503, ['error' => 'Saved designs are temporarily unavailable. Your working draft is kept.']);
$user = authenticated_user($conn);
enforce_customer_role($user, true);
if (!$user) $respond(401, ['error' => 'Sign in again before saving this design. Your working draft is kept.']);
$owner = (int) $user['user_id'];
$record = static function (array $row) use ($owner): array {
    return [
        'id' => $row['id'],
        'customerId' => 'customer-' . $owner,
        'config' => json_decode($row['configuration'], true),
        'pricingSnapshot' => json_decode($row['pricing_snapshot'], true),
        'preview' => $row['preview'],
        'previewPresentationVersion' => $row['presentation_version'],
        'createdAt' => gmdate('c', strtotime($row['created_at'])),
        'updatedAt' => gmdate('c', strtotime($row['updated_at'])),
    ];
};
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = $_GET['id'] ?? null;
        if ($id !== null && (!is_string($id) || !preg_match('/^[a-zA-Z0-9-]{1,36}$/D', $id))) $respond(404, ['error' => 'This saved design is unavailable.']);
        $query = $conn->prepare('SELECT * FROM studio_saved_designs WHERE user_id = ?' . ($id ? ' AND id = ?' : '') . ' ORDER BY updated_at DESC');
        $query->execute($id ? [$owner, $id] : [$owner]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        if ($id) $respond($rows ? 200 : 404, $rows ? ['design' => $record($rows[0])] : ['error' => 'This saved design is unavailable.']);
        $respond(200, ['designs' => array_map($record, $rows)]);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        $respond(405, ['error' => 'This action is unavailable.']);
    }
    if (!csrf_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) $respond(403, ['error' => 'This session expired. Refresh before saving; your working draft is kept.']);
    $raw = file_get_contents('php://input', false, null, 0, 2_000_001);
    if (strlen($raw) > 2_000_000) throw new DomainException('This design preview is too large. Try saving it again.');
    $input = json_decode($raw, true);
    if (($input['action'] ?? '') === 'delete') {
        $deleteId = $input['id'] ?? null;
        if (!is_string($deleteId) || !preg_match('/^[a-f0-9-]{36}$/D', $deleteId)) throw new DomainException('Choose a saved design.');
        $delete = $conn->prepare('DELETE FROM studio_saved_designs WHERE id=? AND user_id=?');
        $delete->execute([$deleteId, $owner]);
        $respond(200, ['deleted' => true]);
    }
    $id = $input['id'] ?? null;
    $config = $input['config'] ?? null;
    $preview = $input['preview'] ?? null;
    if (!is_string($id) || !preg_match('/^[a-f0-9-]{36}$/D', $id) || !is_array($config)) throw new DomainException('This design could not be saved. Reopen your working draft.');
    if (!is_int($config['quantity'] ?? null)) throw new DomainException('Choose an available quantity.');
    $snapshot = StudioCatalog::snapshot($config, $config['quantity'], false);
    if (!is_string($preview) || strlen($preview) > 1_350_000 || !preg_match('~^data:image/(jpeg|png|webp);base64,~', $preview, $mime)) throw new DomainException('Capture a new preview before saving.');
    $binary = base64_decode(substr($preview, strlen($mime[0])), true);
    $image = $binary ? @getimagesizefromstring($binary) : false;
    if (!$image || $image['mime'] !== 'image/' . $mime[1] || $image[0] > 2000 || $image[1] > 2000) throw new DomainException('Capture a new preview before saving.');
    $existing = $conn->prepare('SELECT user_id, template_id, configuration FROM studio_saved_designs WHERE id = ?');
    $existing->execute([$id]);
    $existing = $existing->fetch(PDO::FETCH_ASSOC);
    if ($existing && (int) $existing['user_id'] !== $owner) $respond(404, ['error' => 'This saved design is unavailable.']);
    if ($existing && (int) $existing['template_id'] !== $snapshot['template_id']) throw new DomainException('Use Save as New for a different shoe template.');
    if (($input['action'] ?? '') === 'refresh_preview') {
        if (!$existing) $respond(404, ['error' => 'This saved design is unavailable.']);
        $conn->beginTransaction();
        $locked = $conn->prepare('SELECT configuration FROM studio_saved_designs WHERE id = ? AND user_id = ? FOR UPDATE');
        $locked->execute([$id, $owner]);
        $current = $locked->fetchColumn();
        if (!$current || json_decode($current, true) != $snapshot['configuration']) {
            $conn->rollBack();
            $respond(409, ['error' => 'This design changed. Reopen its current saved copy.']);
        }
        $conn->prepare('UPDATE studio_saved_designs SET preview = ?, presentation_version = ?, updated_at = updated_at WHERE id = ? AND user_id = ?')
            ->execute([$preview, $snapshot['presentation_version'], $id, $owner]);
        $conn->commit();
        $respond(200, ['refreshed' => true]);
    }
    if ($existing) {
        $conn->prepare('UPDATE studio_saved_designs SET configuration = ?, pricing_snapshot = ?, preview = ?, presentation_version = ? WHERE id = ? AND user_id = ? AND template_id = ?')
            ->execute([json_encode($snapshot['configuration']), json_encode($snapshot['pricing']), $preview, $snapshot['presentation_version'], $id, $owner, $snapshot['template_id']]);
    } else {
        $conn->prepare('INSERT INTO studio_saved_designs (id, user_id, template_id, configuration, pricing_snapshot, preview, presentation_version) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id, $owner, $snapshot['template_id'], json_encode($snapshot['configuration']), json_encode($snapshot['pricing']), $preview, $snapshot['presentation_version']]);
    }
    $query = $conn->prepare('SELECT * FROM studio_saved_designs WHERE user_id = ? AND id = ?');
    $query->execute([$owner, $id]);
    $respond(200, ['design' => $record($query->fetch(PDO::FETCH_ASSOC))]);
} catch (DomainException $failure) {
    $respond(422, ['error' => $failure->getMessage()]);
} catch (Throwable $failure) {
    error_log('Studio saved designs: ' . $failure->getMessage());
    $respond(503, ['error' => 'Saved designs are temporarily unavailable. Your working draft is kept.']);
}
