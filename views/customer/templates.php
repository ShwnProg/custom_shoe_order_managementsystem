<?php
require_once __DIR__ . '/../../config/paths.php';

header('Location: ' . app_url('views/customer/collection.php'), true, 302);
exit;
