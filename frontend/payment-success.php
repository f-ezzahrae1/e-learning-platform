<?php
include('../backend/db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier si un ID de cours est fourni
if (!isset($_GET['course_id'])) {
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['course_id'];

// Récupérer les informations du cours
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement réussi - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">E-Learning</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">Cours</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <div class="card">
                    <div class="card-body">
                        <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                        <h2 class="mt-4 mb-4">Paiement réussi !</h2>
                        <p class="lead">Merci pour votre achat du cours :</p>
                        <h4 class="text-primary mb-4"><?php echo htmlspecialchars($course['title']); ?></h4>
                        <p>Vous pouvez maintenant accéder à votre cours depuis votre tableau de bord.</p>
                        <div class="mt-4">
                            <a href="course-details.php?id=<?php echo $course_id; ?>" class="btn btn-primary me-3">
                                Accéder au cours
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-primary">
                                Aller au tableau de bord
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
