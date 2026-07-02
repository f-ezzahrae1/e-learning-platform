<?php
// Logique de traitement pour la modification d'un cours
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (empty($_POST['title']) || empty($_POST['description']) || empty($_POST['category_id']) || !isset($_POST['price'])) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }

        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category_id = (int)$_POST['category_id'];
        $price = (float)$_POST['price'];

        $stmt = $conn->prepare("UPDATE courses SET title=?, description=?, category_id=?, price=? WHERE id=?");
        $stmt->execute([$title, $description, $category_id, $price, $course_id]);

        $success = "Le cours a été modifié avec succès.";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
