<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/admin_requests.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
$user = authenticated_user($conn);
if (!$user) {
    http_response_code(401);
    exit;
}
try {
    $ops = new AdminOperations($conn);
    $image = $ops->query('SELECT * FROM refund_request_images WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch(PDO::FETCH_ASSOC);
    if (!$image) throw new DomainException('Not found.');
    (new RefundRequests($conn))->access((int)$image['request_id'], (int)$user['user_id']);
    if ($image['phase'] === 'inspection' && $user['role'] === 'customer') throw new DomainException('Not found.');
    header('Content-Type: ' . $image['mime']);
    header('Content-Disposition: inline');
    echo $image['content'];
} catch (Throwable) {
    http_response_code(404);
}
