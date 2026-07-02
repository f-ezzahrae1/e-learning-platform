<?php
class Cours {
    private $id;
    private $titre;
    private $desc;
    private $date;
    private $categorie_id;
    private $enseignant_id;
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Getters
    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function getDesc() { return $this->desc; }
    public function getDate() { return $this->date; }
    public function getCategorieId() { return $this->categorie_id; }
    public function getEnseignantId() { return $this->enseignant_id; }

    // Setters
    public function setTitre($titre) { $this->titre = $titre; }
    public function setDesc($desc) { $this->desc = $desc; }
    public function setDate($date) { $this->date = $date; }
    public function setCategorieId($categorie_id) { $this->categorie_id = $categorie_id; }
    public function setEnseignantId($enseignant_id) { $this->enseignant_id = $enseignant_id; }

    // Méthodes du diagramme de classes
    public function ajouterCours() {
        $stmt = $this->conn->prepare("
            INSERT INTO cours (titre, `desc`, date, categorie_id, enseignant_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $this->titre,
            $this->desc,
            $this->date,
            $this->categorie_id,
            $this->enseignant_id
        ]);
    }

    public function modifierCours() {
        if (!$this->id) return false;
        
        $stmt = $this->conn->prepare("
            UPDATE cours 
            SET titre = ?, `desc` = ?, date = ?, categorie_id = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $this->titre,
            $this->desc,
            $this->date,
            $this->categorie_id,
            $this->id
        ]);
    }

    public function supprimerCours() {
        if (!$this->id) return false;
        
        $stmt = $this->conn->prepare("DELETE FROM cours WHERE id = ?");
        return $stmt->execute([$this->id]);
    }

    public function consulterCours() {
        if (!$this->id) return false;
        
        $stmt = $this->conn->prepare("
            SELECT c.*, u.nom as enseignant_nom, u.prenom as enseignant_prenom,
                   cat.name as categorie_name
            FROM cours c
            JOIN utilisateur u ON c.enseignant_id = u.id
            JOIN categories cat ON c.categorie_id = cat.id
            WHERE c.id = ?
        ");
        $stmt->execute([$this->id]);
        return $stmt->fetch();
    }

    // Méthodes statiques
    public static function getById($conn, $id) {
        $stmt = $conn->prepare("SELECT * FROM cours WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function getAllByEnseignant($conn, $enseignant_id) {
        $stmt = $conn->prepare("SELECT * FROM cours WHERE enseignant_id = ?");
        $stmt->execute([$enseignant_id]);
        return $stmt->fetchAll();
    }

    public static function getAllByCategorie($conn, $categorie_id) {
        $stmt = $conn->prepare("SELECT * FROM cours WHERE categorie_id = ?");
        $stmt->execute([$categorie_id]);
        return $stmt->fetchAll();
    }
} 
