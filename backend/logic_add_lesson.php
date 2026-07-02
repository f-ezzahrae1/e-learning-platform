<?php
// Logique de traitement pour l'ajout d'une leçon
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $video_url = trim($_POST['video_url']);
        $order_number = (int)$_POST['order_number'];

        if (empty($title) || empty($content)) {
            throw new Exception("Le titre et le contenu sont obligatoires.");
        }

        // Insérer la nouvelle leçon
        $stmt = $conn->prepare("
            INSERT INTO lessons (course_id, title, content, video_url, order_number)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if (!$stmt->execute([$course_id, $title, $content, $video_url, $order_number])) {
            throw new Exception("Erreur lors de l'insertion.");
        }

        $success = "La leçon a été ajoutée avec succès.";
        header("Location: course-details.php?id=$course_id&lesson_added=1");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
