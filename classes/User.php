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

        if ($user
            && is_string($user['password'] ?? null)
            && $user['password'] !== ''
            && password_verify($this->password, $user['password'])) {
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

    public function loginWithGoogle(array $profile): array
    {
        $this->conn->beginTransaction();

        try {
            $statement = $this->conn->prepare(
                'SELECT * FROM ' . $this->table . ' WHERE google_id = :google_id OR email = :email FOR UPDATE'
            );
            $statement->execute([
                ':google_id' => $profile['google_id'],
                ':email' => $profile['email'],
            ]);
            $matches = $statement->fetchAll(PDO::FETCH_ASSOC);

            $googleMatch = null;
            $emailMatch = null;
            foreach ($matches as $match) {
                if (($match['google_id'] ?? null) === $profile['google_id']) {
                    $googleMatch = $match;
                }
                if (strcasecmp((string) $match['email'], $profile['email']) === 0) {
                    $emailMatch = $match;
                }
            }

            if ($googleMatch && $emailMatch && $googleMatch['user_id'] !== $emailMatch['user_id']) {
                throw new DomainException('Google identity conflicts with an existing email account.');
            }

            $user = $googleMatch ?: $emailMatch;
            $created = false;
            if ($user) {
                if (!empty($user['google_id']) && !hash_equals((string) $user['google_id'], $profile['google_id'])) {
                    throw new DomainException('Email is already linked to another Google account.');
                }

                $update = $this->conn->prepare(
                    'UPDATE ' . $this->table . ' SET google_id = :google_id, name = :name, '
                    . 'profile_image = :profile_image, provider = CASE WHEN password IS NULL THEN \'google\' ELSE provider END '
                    . 'WHERE user_id = :user_id'
                );
                $update->execute([
                    ':google_id' => $profile['google_id'],
                    ':name' => $profile['name'],
                    ':profile_image' => $profile['profile_image'],
                    ':user_id' => $user['user_id'],
                ]);
            } else {
                $insert = $this->conn->prepare(
                    'INSERT INTO ' . $this->table . ' '
                    . '(name, firstname, lastname, email, password, google_id, profile_image, provider) '
                    . 'VALUES (:name, :firstname, :lastname, :email, NULL, :google_id, :profile_image, \'google\')'
                );
                $insert->execute([
                    ':name' => $profile['name'],
                    ':firstname' => $profile['firstname'] !== '' ? $profile['firstname'] : $profile['name'],
                    ':lastname' => $profile['lastname'],
                    ':email' => $profile['email'],
                    ':google_id' => $profile['google_id'],
                    ':profile_image' => $profile['profile_image'],
                ]);
                $user = ['user_id' => (int) $this->conn->lastInsertId()];
                $created = true;
            }

            $fetch = $this->conn->prepare('SELECT * FROM ' . $this->table . ' WHERE user_id = :user_id LIMIT 1');
            $fetch->execute([':user_id' => $user['user_id']]);
            $user = $fetch->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                throw new RuntimeException('Google user could not be loaded.');
            }

            $this->conn->commit();
            return ['user' => $user, 'created' => $created];
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }
}

?>
