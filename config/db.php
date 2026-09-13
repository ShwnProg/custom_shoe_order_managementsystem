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
            $this->conn = $pdo = new PDO("mysql:host=$this->host;
                                            dbname=$this->database",
                                            $this->username,
                                            $this->password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch (PDOException $e) {
            echo "Connection failed: " . $e->getMessage();
        }
    }
}

// $db = new Db(); 
?>