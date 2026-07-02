<?php
class Administrateur extends Utilisateur {
    public function __construct($conn) {
        parent::__construct($conn);
        $this->setRole('administrateur');
    }

    // Méthodes d'administration
    public function getAllUsers() {
        $stmt = $this->conn->prepare("SELECT * FROM utilisateur ORDER BY role, nom, prenom");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllCourses() {
        $stmt = $this->conn->prepare("
            SELECT c.*, u.nom as enseignant_nom, u.prenom as enseignant_prenom,
                   cat.name as categorie_name
            FROM cours c
            JOIN utilisateur u ON c.enseignant_id = u.id
            JOIN categories cat ON c.categorie_id = cat.id
            ORDER BY c.date DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllCategories() {
        $stmt = $this->conn->prepare("SELECT * FROM categories ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function addCategory($name) {
        $stmt = $this->conn->prepare("INSERT INTO categories (name) VALUES (?)");
        return $stmt->execute([$name]);
    }

    public function deleteCategory($id) {
        $stmt = $this->conn->prepare("DELETE FROM categories WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteUser($id) {
        $stmt = $this->conn->prepare("DELETE FROM utilisateur WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteCourse($id) {
        $stmt = $this->conn->prepare("DELETE FROM cours WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getSystemStats() {
        $stats = [];
        
        // Total utilisateurs par rôle
        $stmt = $this->conn->prepare("SELECT role, COUNT(*) as count FROM utilisateur GROUP BY role");
        $stmt->execute();
        $stats['users_by_role'] = $stmt->fetchAll();

        // Total cours
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM cours");
        $stmt->execute();
        $stats['total_courses'] = $stmt->fetchColumn();

        // Total inscriptions
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM inscription");
        $stmt->execute();
        $stats['total_enrollments'] = $stmt->fetchColumn();

        // Total examens
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM exam");
        $stmt->execute();
        $stats['total_exams'] = $stmt->fetchColumn();

        return $stats;
    }
} 
