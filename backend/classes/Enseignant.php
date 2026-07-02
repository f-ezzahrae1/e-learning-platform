<?php
class Enseignant extends Utilisateur {
    public function __construct($conn) {
        parent::__construct($conn);
        $this->setRole('enseignant');
    }

    // Méthodes pour la gestion des examens
    public function creerExam($course_id, $title, $description, $duration_mnt, $passing_score) {
        $stmt = $this->conn->prepare("
            INSERT INTO exam (course_id, title, description, duration_mnt, passing_score, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$course_id, $title, $description, $duration_mnt, $passing_score]);
    }

    public function passerExam($exam_id, $user_id) {
        // Vérifier si l'examen existe et appartient à un cours de l'enseignant
        $stmt = $this->conn->prepare("
            SELECT e.* FROM exam e
            JOIN cours c ON e.course_id = c.id
            WHERE e.id = ? AND c.enseignant_id = ?
        ");
        $stmt->execute([$exam_id, $this->getId()]);
        $exam = $stmt->fetch();

        if (!$exam) {
            return false;
        }

        // Créer une tentative d'examen
        $stmt = $this->conn->prepare("
            INSERT INTO exam_attempts (exam_id, user_id, started_at)
            VALUES (?, ?, NOW())
        ");
        return $stmt->execute([$exam_id, $user_id]);
    }

    public function obtenirResult($exam_id) {
        $stmt = $this->conn->prepare("
            SELECT ea.*, u.nom, u.prenom, e.title as exam_title
            FROM exam_attempts ea
            JOIN utilisateur u ON ea.user_id = u.id
            JOIN exam e ON ea.exam_id = e.id
            JOIN cours c ON e.course_id = c.id
            WHERE e.id = ? AND c.enseignant_id = ?
            ORDER BY ea.started_at DESC
        ");
        $stmt->execute([$exam_id, $this->getId()]);
        return $stmt->fetchAll();
    }

    // Méthodes pour la gestion des cours
    public function getCreatedCourses() {
        $stmt = $this->conn->prepare("
            SELECT c.*, cat.name as categorie_name
            FROM cours c
            JOIN categories cat ON c.categorie_id = cat.id
            WHERE c.enseignant_id = ?
        ");
        $stmt->execute([$this->getId()]);
        return $stmt->fetchAll();
    }

    public function getCreatedExams() {
        $stmt = $this->conn->prepare("
            SELECT e.*, c.titre as cours_titre
            FROM exam e
            JOIN cours c ON e.course_id = c.id
            WHERE c.enseignant_id = ?
        ");
        $stmt->execute([$this->getId()]);
        return $stmt->fetchAll();
    }
} 
