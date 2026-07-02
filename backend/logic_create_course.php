<?php
// Logique de traitement pour la création d'un cours
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Valider les données
        if (empty($_POST['title']) || empty($_POST['description']) || 
            empty($_POST['category_id']) || !isset($_POST['price'])) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }

        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category_id = (int)$_POST['category_id'];
        $price = (float)$_POST['price'];

        // Insérer le cours
        $stmt = $conn->prepare("
            INSERT INTO courses (title, description, category_id, teacher_id, price, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$title, $description, $category_id, $teacher_id, $price]);

        $course_id = $conn->lastInsertId();
        $success = "Le cours a été créé avec succès.";
        
        // Rediriger vers la page du cours après 2 secondes
        header("refresh:2;url=course-details.php?id=" . $course_id);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
