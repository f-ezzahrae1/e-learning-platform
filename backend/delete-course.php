<?php
include('db.php');
session_start();

// Vérifier si l'utilisateur est connecté et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../frontend/login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Vérifier si l'ID du cours est fourni
if (!isset($_GET['id'])) {
    header('Location: ../frontend/courses.php');
    exit();
}

$course_id = (int)$_GET['id'];

// Vérifier si le cours existe et appartient à l'enseignant
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ../frontend/courses.php');
    exit();
}

try {
    // Supprimer les inscriptions au cours
    $stmt = $conn->prepare("DELETE FROM enrollments WHERE course_id = ?");
    $stmt->execute([$course_id]);

    // Supprimer les leçons du cours
    $stmt = $conn->prepare("DELETE FROM lessons WHERE course_id = ?");
    $stmt->execute([$course_id]);

    // Supprimer l'image du cours si elle existe et n'est pas l'image par défaut
    if ($course['image_url'] !== 'images/default-course.jpg' && file_exists($course['image_url'])) {
        unlink($course['image_url']);
    }

    // Supprimer le cours
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$course_id, $teacher_id]);

    // Rediriger vers la page des cours avec un message de succès
    header('Location: courses.php?deleted=1');
    exit();
} catch (PDOException $e) {
    // En cas d'erreur, rediriger avec un message d'erreur
    header('Location: courses.php?error=delete');
    exit();
}
?> 
