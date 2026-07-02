<?php
include('../backend/db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Récupérer les examens selon le rôle
if ($role === 'teacher') {
    // Pour les enseignants, récupérer les examens de leurs cours
    $stmt = $conn->prepare("
        SELECT e.*, c.title as course_title,
        (SELECT COUNT(*) FROM exam_results WHERE exam_id = e.id) as attempt_count
        FROM exams e
        JOIN courses c ON e.course_id = c.id
        WHERE c.teacher_id = ?
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$user_id]);
} else {
    // Pour les étudiants, récupérer les examens des cours auxquels ils sont inscrits
    $stmt = $conn->prepare("
        SELECT e.*, c.title as course_title,
        (SELECT COUNT(*) FROM exam_results WHERE exam_id = e.id AND user_id = ?) as attempt_count
        FROM exams e
        JOIN courses c ON e.course_id = c.id
        JOIN enrollments en ON c.id = en.course_id
        WHERE en.user_id = ?
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
}

$exams = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examens - E-Learning Platform</title>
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
                    <li class="nav-item">
                        <a class="nav-link active" href="exams.php">Examens</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../backend/logout.php">Déconnexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Examens</h1>
            <?php if ($role === 'teacher'): ?>
                <a href="create-exam.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Créer un examen
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($exams)): ?>
            <div class="alert alert-info">
                <?php if ($role === 'teacher'): ?>
                    Vous n'avez pas encore créé d'examens.
                <?php else: ?>
                    Aucun examen disponible pour vos cours.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($exams as $exam): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($exam['title']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars($exam['description']); ?></p>
                                <p class="text-muted">Cours : <?php echo htmlspecialchars($exam['course_title']); ?></p>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-clock"></i> Durée : <?php echo $exam['duration_minutes']; ?> minutes</li>
                                    <li><i class="fas fa-check"></i> Score minimum : <?php echo $exam['passing_score']; ?>%</li>
                                    <li><i class="fas fa-pen"></i> Tentatives : <?php echo $exam['attempt_count']; ?></li>
                                </ul>
                            </div>
                            <div class="card-footer">
                                <?php if ($role === 'teacher'): ?>
                                    <a href="edit-exam.php?id=<?php echo $exam['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> Modifier
                                    </a>
                                    <a href="exam-results.php?id=<?php echo $exam['id']; ?>" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-chart-bar"></i> Résultats
                                    </a>
                                <?php else: ?>
                                    <a href="take-exam.php?id=<?php echo $exam['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-pen"></i> Passer l'examen
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
