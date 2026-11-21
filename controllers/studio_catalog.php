<?php
require_once __DIR__.'/../autoload.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(StudioCatalog::catalog(),JSON_THROW_ON_ERROR|JSON_HEX_TAG);
