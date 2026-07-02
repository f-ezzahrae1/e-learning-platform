<?php
// Logique de traitement pour la création d'un examen
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = trim($_POST['title']);
        $course_id = (int)$_POST['course_id'];
        $duration = (int)$_POST['duration'];

        if (empty($title) || empty($course_id)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }

        $stmt = $conn->prepare("INSERT INTO exams (course_id, title, duration_minutes) VALUES (?, ?, ?)");
        $stmt->execute([$course_id, $title, $duration]);

        $exam_id = $conn->lastInsertId();
        $success = "Examen créé avec succès.";
        header("Location: manage-exams.php?id=" . $exam_id);
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
