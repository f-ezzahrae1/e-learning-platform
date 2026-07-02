<?php
require_once 'includes/db.php';
session_start();

// Vérifier si l'utilisateur est connecté et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../frontend/login.php');
    exit();
}

$exam_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($exam_id > 0) {
    try {
        // Vérifier que l'examen appartient à l'enseignant
        $stmt = $pdo->prepare("
            SELECT 1 FROM exams e
            JOIN courses c ON e.course_id = c.id
            WHERE e.id = ? AND c.teacher_id = ?
        ");
        $stmt->execute([$exam_id, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            // Supprimer l'examen (les contraintes de clé étrangère avec ON DELETE CASCADE
            // s'occuperont de supprimer les questions, réponses et tentatives associées)
            $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
            $stmt->execute([$exam_id]);
            
            $_SESSION['success_message'] = "L'examen a été supprimé avec succès.";
        } else {
            $_SESSION['error_message'] = "Vous n'êtes pas autorisé à supprimer cet examen.";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Une erreur est survenue lors de la suppression de l'examen.";
    }
}

header('Location: manage-exams.php');
exit(); 
