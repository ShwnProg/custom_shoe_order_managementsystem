<?php
require_once __DIR__ . "/config/paths.php";
require_once __DIR__ . "/config/db.php";
spl_autoload_register(function ($class) {
    $file = __DIR__ . "/classes/" . $class . ".php";

    if (file_exists($file)) {
        require_once $file;
    }
});

$db = new Db();
$conn = $db->conn;
?>
