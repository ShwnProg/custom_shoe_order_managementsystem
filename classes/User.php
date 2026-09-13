<?php

class User
{
    private $table = "users";

    private $id;

    public $firstname;
    public $middlename;
    public $lastname;
    public $username;
    public $birthdate;
    public $email;
    public $password;
    private $conn = null;


    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function login()
    {
        $stmt = $this->conn->prepare("SELECT * FROM " . $this->table . " WHERE email = :email");

        $stmt->execute([":email" => $this->email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($this->password, $user['password'])) {
            $this->username = $user['username'];
            $this->email = $user['email'];
            return true;
        } else {
            return false;
        }
    }

    public function Register()
    {
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (username,
                                                                        firstname,
                                                                        middlename, 
                                                                        lastname,
                                                                        birthdate, 
                                                                        email, password)

                                                                        VALUES 
                                                                        (
                                                                        :username,
                                                                        :firstname, 
                                                                        :middlename, 
                                                                        :lastname, 
                                                                        :birthdate,
                                                                        :email, 
                                                                        :password
                                                                        )");
        $stmt->execute([
            ":username" => $this->username,
            ":firstname" => $this->firstname,
            ":middlename" => $this->middlename,
            ":lastname" => $this->lastname,
            ":birthdate" => $this->birthdate,
            ":email" => $this->email,
            ":password" => password_hash($this->password, PASSWORD_DEFAULT)
        ]);

        if($stmt->rowCount() > 0){
            return true;
        } else {
            return false;
        }
    }

    public function getUserByEmail($email)
    {
        $stmt = $this->conn->prepare("SELECT * FROM " . $this->table . " WHERE email = :email");
        $stmt->execute([":email" => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

?>
