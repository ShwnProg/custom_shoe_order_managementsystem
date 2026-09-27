<?php

class User
{
    private $table = "users";

    public $id;
    public $sessionVersion;

    public $firstname;
    public $middlename;
    public $lastname;
    public $contact;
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
            // The existing username column stores the account contact number.
            $this->id = $user['user_id'];
            $this->contact = $user['contact'];
            $this->email = $user['email'];
            $this->sessionVersion = (int) $user['session_version'];
            return true;
        } else {
            return false;
        }
    }

    public function Register()
    {
        $stmt = $this->conn->prepare("INSERT INTO " . $this->table . " (contact,
                                                                        firstname,
                                                                        middlename, 
                                                                        lastname,
                                                                        birthdate, 
                                                                        email, password)

                                                                        VALUES 
                                                                        (
                                                                        :contact,
                                                                        :firstname, 
                                                                        :middlename, 
                                                                        :lastname, 
                                                                        :birthdate,
                                                                        :email, 
                                                                        :password
                                                                        )");
        $stmt->execute([
            ":contact" => $this->contact,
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
