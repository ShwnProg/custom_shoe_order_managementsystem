<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/auth_guard.php';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (!$id || !$conn instanceof PDO) { http_response_code(404); exit; }
$user = authenticated_user($conn);
$admin = $user && (new CustomDesignRequests($conn))->isAdmin((int)$user['user_id']);
$q = $conn->prepare('SELECT cp.mime,cp.content FROM product_color_photos cp JOIN product_colors c ON c.id=cp.color_id JOIN products p ON p.id=c.product_id WHERE cp.color_id=? AND p.deleted_at IS NULL AND (p.is_active=1 OR ?)');
$q->execute([$id,(int)$admin]); $photo=$q->fetch(PDO::FETCH_ASSOC);
if (!$photo) { http_response_code(404); exit; }
header('Content-Type: '.$photo['mime']); header('Content-Length: '.strlen($photo['content']));
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') echo $photo['content'];
