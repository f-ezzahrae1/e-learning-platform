<?php
class Etudiant extends Utilisateur {
    public function __construct($conn) {
        parent::__construct($conn);
        $this->setRole('etudiant');
    }

    // Méthodes du diagramme de classes
    public function inscrireCours($cours_id) {
        $stmt = $this->conn->prepare("
            INSERT INTO inscription (user_id, course_id, enrolled_at)
            VALUES (?, ?, NOW())
        ");
        return $stmt->execute([$this->getId(), $cours_id]);
    }

    public function suivreCours($cours_id) {
        // Vérifier si l'étudiant est inscrit au cours
        if (!$this->isInscrit($cours_id)) {
            return false;
        }

        // Récupérer les leçons du cours
        $stmt = $this->conn->prepare("SELECT * FROM lecon WHERE course_id = ? ORDER BY order_nbr");
        $stmt->execute([$cours_id]);
        $lecons = $stmt->fetchAll();

        // Récupérer la progression de l'étudiant
        $stmt = $this->conn->prepare("
            SELECT * FROM lecon_progression 
            WHERE user_id = ? AND cours_id = ?
        ");
        $stmt->execute([$this->getId(), $cours_id]);
        $progression = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return [
            'lecons' => $lecons,
            'progression' => $progression
        ];
    }

    // Méthodes utilitaires
    public function isInscrit($cours_id) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) FROM inscription 
            WHERE user_id = ? AND course_id = ?
        ");
        $stmt->execute([$this->getId(), $cours_id]);
        return $stmt->fetchColumn() > 0;
    }

    public function getCoursInscrits() {
        $stmt = $this->conn->prepare("
            SELECT c.*, u.nom as enseignant_nom, u.prenom as enseignant_prenom,
                   cat.name as categorie_name
            FROM cours c
            JOIN inscription i ON c.id = i.course_id
            JOIN utilisateur u ON c.enseignant_id = u.id
            JOIN categories cat ON c.categorie_id = cat.id
            WHERE i.user_id = ?
        ");
        $stmt->execute([$this->getId()]);
        return $stmt->fetchAll();
    }

    public function getProgression($cours_id) {
        $stmt = $this->conn->prepare("
            SELECT lp.* FROM lecon_progression lp
            WHERE lp.user_id = ? AND lp.cours_id = ?
        ");
        $stmt->execute([$this->getId(), $cours_id]);
        return $stmt->fetchAll();
    }
} 
