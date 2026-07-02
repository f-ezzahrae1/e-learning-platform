<?php
class Utilisateur {
    private $id;
    private $nom;
    private $prenom;
    private $email;
    private $mot_de_passe;
    private $role;
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Getters
    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getPrenom() { return $this->prenom; }
    public function getEmail() { return $this->email; }
    public function getRole() { return $this->role; }

    // Setters
    public function setNom($nom) { $this->nom = $nom; }
    public function setPrenom($prenom) { $this->prenom = $prenom; }
    public function setEmail($email) { $this->email = $email; }
    public function setMotDePasse($mot_de_passe) { 
        $this->mot_de_passe = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    }
    public function setRole($role) { $this->role = $role; }

    // Méthodes CRUD
    public function save() {
        if ($this->id) {
            // Update
            $stmt = $this->conn->prepare("
                UPDATE utilisateur 
                SET nom = ?, prenom = ?, email = ?, role = ?
                WHERE id = ?
            ");
            return $stmt->execute([$this->nom, $this->prenom, $this->email, $this->role, $this->id]);
        } else {
            // Insert
            $stmt = $this->conn->prepare("
                INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role)
                VALUES (?, ?, ?, ?, ?)
            ");
            return $stmt->execute([$this->nom, $this->prenom, $this->email, $this->mot_de_passe, $this->role]);
        }
    }

    public function delete() {
        if ($this->id) {
            $stmt = $this->conn->prepare("DELETE FROM utilisateur WHERE id = ?");
            return $stmt->execute([$this->id]);
        }
        return false;
    }

    // Méthodes statiques
    public static function getById($conn, $id) {
        $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function getByEmail($conn, $email) {
        $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public static function authenticate($conn, $email, $password) {
        $user = self::getByEmail($conn, $email);
        if ($user && password_verify($password, $user['mot_de_passe'])) {
            return $user;
        }
        return false;
    }
} 
