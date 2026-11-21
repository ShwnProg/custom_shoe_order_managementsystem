<?php
class Db
{
    private $host = "localhost";
    private $username = "root";
    private $password = "shawnmarlogaldo@1122";
    private $database = "soleformdb";
    public $conn = null;
    public function __construct()
    {
        try {
            $host = getenv("DB_HOST") ?: $this->host;
            $database = getenv("DB_NAME") ?: $this->database;
            $username = getenv("DB_USER") ?: $this->username;
            $password = getenv("DB_PASSWORD");
            $port = (int) (getenv("DB_PORT") ?: 3306);
            $this->conn = $pdo = new PDO("mysql:host=$host;port=$port;
                                            dbname=$database;charset=utf8mb4",
                                            $username,
                                            $password === false ? $this->password : $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
        }
    }
}

// $db = new Db(); 
?>