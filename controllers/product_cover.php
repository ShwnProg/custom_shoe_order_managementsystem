<?php

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/auth_guard.php';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id || !$conn instanceof PDO) {
    http_response_code(404);
    exit;
}

$catalog = new Catalog($conn);
$image = $catalog->cover($id, false);
if (!$image && ($user = authenticated_user($conn)) && (new CustomDesignRequests($conn))->isAdmin((int) $user['user_id'])) {
    $image = $catalog->cover($id, true);
}
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (!$image) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . strlen($image['content']));
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') echo $image['content'];

