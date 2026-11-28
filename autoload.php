<?php
require_once __DIR__ . "/config/env.php";
load_local_env(__DIR__ . "/.env");
require_once __DIR__.'/config/runtime.php';
require_once __DIR__ . "/config/paths.php";
require_once __DIR__ . "/config/db.php";
$composerAutoloader = __DIR__ . "/vendor/autoload.php";
if (is_file($composerAutoloader)) {
    require_once $composerAutoloader;
}
spl_autoload_register(function ($class) {
    $file = __DIR__ . "/classes/" . $class . ".php";

    if (file_exists($file)) {
        require_once $file;
    }
});

$db = new Db();
$conn = $db->conn;
?>
