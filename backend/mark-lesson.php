<?php
include('db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ../frontend/login.php');
    exit();
}

// Vérifier si les paramètres nécessaires sont présents
if (!isset($_POST['course_id']) || !isset($_POST['lesson_id'])) {
    header('Location: ../frontend/courses.php');
    exit();
}

$course_id = (int)$_POST['course_id'];
$lesson_id = (int)$_POST['lesson_id'];
$user_id = $_SESSION['user_id'];

// Vérifier si l'utilisateur est inscrit au cours
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);
if (!$stmt->fetch()) {
    header('Location: course-details.php?id=' . $course_id);
    exit();
}

try {
    // Vérifier si la progression existe déjà
    $stmt = $conn->prepare("SELECT id FROM lesson_progress WHERE user_id = ? AND course_id = ? AND lesson_id = ?");
    $stmt->execute([$user_id, $course_id, $lesson_id]);
    
    if (!$stmt->fetch()) {
        // Insérer la nouvelle progression
        $stmt = $conn->prepare("
            INSERT INTO lesson_progress (user_id, course_id, lesson_id, completed) 
            VALUES (?, ?, ?, 1)
        ");
        $stmt->execute([$user_id, $course_id, $lesson_id]);
    }

    // Rediriger vers la page du cours avec un message de succès
    header("Location: learn.php?course_id=$course_id&lesson=$lesson_id&success=1");
    exit();
} catch(PDOException $e) {
    // En cas d'erreur, rediriger avec un message d'erreur
    header("Location: learn.php?course_id=$course_id&lesson=$lesson_id&error=1");
    exit();
} 
