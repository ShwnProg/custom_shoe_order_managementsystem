<?php
require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../config/admin_requests.php';
$user = authenticated_user($conn);
if (!$user || !AdminOperations::enabled($conn)) {
    http_response_code(403);
    exit;
}
$ops = new AdminOperations($conn);
try {
    $ops->require((int)$user['user_id'], 'payments');
    [$from, $to] = AdminReports::dates($_GET);
    $type = $_GET['type'] ?? 'orders';
    $rows = (new AdminReports($ops))->rows((string)$type, $from, $to, 10001);
    if (count($rows) > 10000) throw new DomainException('Narrow the date range to export no more than 10,000 records.');
    header('Content-Type: text/csv; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('Content-Disposition: attachment; filename="veltra-' . $type . '-' . $from . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    if ($rows) fputcsv($out, array_keys($rows[0]), ',', '"', '');
    foreach ($rows as $row) {
        $safe = array_map(static fn($v) => is_string($v) && preg_match('/^[\s]*[=+@\-\t\r]/u', $v) ? "'" . $v : $v, $row);
        fputcsv($out, $safe, ',', '"', '');
    }
    fclose($out);
} catch (DomainException $e) {
    http_response_code(422);
    echo request_escape($e->getMessage());
}
