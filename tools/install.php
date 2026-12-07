<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../autoload.php';
if(!in_array('--apply',$argv,true))exit("Install into a pre-created EMPTY database: php tools/install.php --apply\n");
if(!$conn instanceof PDO)throw new RuntimeException('Database unavailable.');
if($conn->query('SHOW TABLES')->fetch())throw new RuntimeException('Installation requires an empty database. Use migrations for an existing installation.');
$conn->exec(file_get_contents(__DIR__.'/../database/accounts.sql'));
$conn->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
$freshInstallation = true;
require __DIR__.'/migrate.php';
