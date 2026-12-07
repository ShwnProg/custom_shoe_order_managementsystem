<?php

require_once __DIR__ . '/../classes/PhilippineLocalities.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"Use GET to look up locations."}';
    exit;
}

$city = $_GET['city'] ?? null;
$area = $_GET['area'] ?? null;
try {
    $data = match (true) {
        $city === null && $area === null => PhilippineLocalities::cities(),
        $city === null && is_string($area) && in_array($area, PhilippineLocalities::areas(), true) => PhilippineLocalities::cities($area),
        is_string($city) && preg_match('/^[0-9]{9}$/D', $city) === 1 => PhilippineLocalities::barangays($city),
        default => null,
    };
    if ($data === null) {
        http_response_code(404);
        echo '{"error":"Location not found."}';
        exit;
    }
    header('Cache-Control: public, max-age=3600');
    echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('Philippine locality lookup failed: ' . $error->getMessage());
    http_response_code(503);
    echo '{"error":"Locations are temporarily unavailable."}';
}
