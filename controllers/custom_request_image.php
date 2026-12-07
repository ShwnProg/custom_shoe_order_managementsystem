<?php

require_once __DIR__ . '/../config/custom_requests.php';

auth_session_start();
$kind = is_string($_GET['kind'] ?? null) ? $_GET['kind'] : '';
$draft = is_string($_GET['draft'] ?? null) ? $_GET['draft'] : '';
$id = filter_var($_GET['request'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$image = null;
if (in_array($kind, ['reference', 'reference_2', 'reference_3', 'reference_4', 'reference_5', 'side', 'top'], true)) {
    if ($draft !== '') {
        $image = request_draft($draft)['design']['images'][$kind] ?? null;
    } elseif ($id > 0 && isset($_SESSION['user_id'])) {
        require_once __DIR__ . '/../autoload.php';
        $user = authenticated_user($conn);
        if ($user) {
            $requests = new CustomDesignRequests($conn);
            $owner = (int) $user['user_id'];
            try {
                if ($requests->find($id, $owner) || ($requests->isAdmin($owner) && $requests->find($id, null)) || (DeliveryWorkflow::staff($conn, $owner) && (new DeliveryWorkflow($conn))->access('request', $id, $owner))) {
                    $image = $requests->image($id, $kind);
                }
            } catch (DomainException) {
                $image = null;
            }
        }
    }
}
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if (!$image) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $image['mime']);
header('Content-Length: ' . strlen($image['content']));
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    echo $image['content'];
}
