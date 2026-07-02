<?php
include('db.php');
session_start();

// Vérifier si l'utilisateur est connecté et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../frontend/login.php');
    exit();
}

// Vérifier si l'ID du cours est fourni
if (!isset($_GET['id'])) {
    header('Location: ../frontend/dashboard.php');
    exit();
}

$course_id = (int)$_GET['id'];
$teacher_id = $_SESSION['user_id'];

// Vérifier si le cours appartient à l'enseignant
$stmt = $conn->prepare("
    SELECT c.* 
    FROM courses c
    WHERE c.id = ? AND c.teacher_id = ?
");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: ../frontend/dashboard.php');
    exit();
}

// Récupérer les statistiques du cours
$stmt = $conn->prepare("SELECT COUNT(*) as total_students FROM enrollments WHERE course_id = ?");
$stmt->execute([$course_id]);
$total_students = $stmt->fetch()['total_students'];

// Récupérer le nombre de leçons
$stmt = $conn->prepare("SELECT COUNT(*) as total_lessons FROM lessons WHERE course_id = ?");
$stmt->execute([$course_id]);
$total_lessons = $stmt->fetch()['total_lessons'];

// Récupérer le nombre d'examens
$stmt = $conn->prepare("SELECT COUNT(*) as total_exams FROM exams WHERE course_id = ?");
$stmt->execute([$course_id]);
$total_exams = $stmt->fetch()['total_exams'];

// Récupérer la progression moyenne des étudiants
$stmt = $conn->prepare("
    SELECT 
        COALESCE(
            (SELECT COUNT(*) * 100.0 / (
                SELECT COUNT(*) 
                FROM lessons 
                WHERE course_id = ?
            )
            FROM lesson_progress lp
            JOIN lessons l ON l.id = lp.lesson_id
            WHERE l.course_id = ? AND lp.completed = 1
        ), 0
    ) as avg_progress
");
$stmt->execute([$course_id, $course_id]);
$avg_progress = round($stmt->fetch()['avg_progress']);

// Récupérer les dernières inscriptions
$stmt = $conn->prepare("
    SELECT u.username, e.enrolled_at
    FROM enrollments e
    JOIN users u ON e.user_id = u.id
    WHERE e.course_id = ?
    ORDER BY e.enrolled_at DESC
    LIMIT 5
");
$stmt->execute([$course_id]);
$recent_enrollments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques du cours - <?php echo htmlspecialchars($course['title']); ?></title>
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
                        <a class="nav-link" href="exams.php">Examens</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Déconnexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                <li class="breadcrumb-item active" aria-current="page">Statistiques du cours</li>
            </ol>
        </nav>

        <div class="row mb-4">
            <div class="col-md-8">
                <h1><?php echo htmlspecialchars($course['title']); ?></h1>
            </div>
            <div class="col-md-4 text-end">
                <a href="edit-course.php?id=<?php echo $course_id; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Modifier le cours
                </a>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-users fa-2x text-primary mb-2"></i>
                        <h5 class="card-title"><?php echo $total_students; ?></h5>
                        <p class="card-text">Étudiants inscrits</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-book fa-2x text-success mb-2"></i>
                        <h5 class="card-title"><?php echo $total_lessons; ?></h5>
                        <p class="card-text">Leçons</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-tasks fa-2x text-warning mb-2"></i>
                        <h5 class="card-title"><?php echo $total_exams; ?></h5>
                        <p class="card-text">Examens</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center h-100">
                    <div class="card-body">
                        <i class="fas fa-chart-line fa-2x text-info mb-2"></i>
                        <h5 class="card-title"><?php echo $avg_progress; ?>%</h5>
                        <p class="card-text">Progression moyenne</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Dernières inscriptions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_enrollments)): ?>
                            <p class="text-muted">Aucune inscription récente</p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($recent_enrollments as $enrollment): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($enrollment['username']); ?>
                                        <small class="text-muted">
                                            <?php echo date('d/m/Y', strtotime($enrollment['enrolled_at'])); ?>
                                        </small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
