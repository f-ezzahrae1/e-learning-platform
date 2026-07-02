<?php
include('../backend/db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$user = getUserById($conn, $user_id);

// Récupérer les cours inscrits pour les étudiants
$enrolled_courses = [];
if ($user['role'] == 'student') {
    $stmt = $conn->prepare("
        SELECT c.*, u.username as teacher_name,
               cat.name as category_name
        FROM courses c 
        JOIN enrollments e ON c.id = e.course_id 
        JOIN users u ON c.teacher_id = u.id 
        JOIN categories cat ON c.category_id = cat.id
        WHERE e.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $enrolled_courses = $stmt->fetchAll();
}

// Récupérer les cours créés pour les enseignants
$created_courses = [];
if ($user['role'] == 'teacher') {
    $stmt = $conn->prepare("
        SELECT c.*, cat.name as category_name 
        FROM courses c
        JOIN categories cat ON c.category_id = cat.id 
        WHERE c.teacher_id = ?
    ");
    $stmt->execute([$user_id]);
    $created_courses = $stmt->fetchAll();
}

// Récupérer les statistiques
$stats = ['total_courses' => 0];

if ($user['role'] == 'student') {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM enrollments WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['total_courses'] = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord- E-Learning Platform</title>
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
                    <?php if ($user['role'] == 'teacher'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="create-course.php">Cree Cours</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">Profil</a></li>
                            <li><a class="dropdown-item" href="settings.php">Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../backend/logout.php">Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h1 class="mb-4">Tableau de bord</h1>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="dashboard-stats">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="fs-5"><?php echo $stats['total_courses']; ?></h3>
                            <p class="text-muted mb-0">Totale des Cours</p>
                        </div>
                        <i class="fas fa-book"></i>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($user['role'] == 'student'): ?>
        <!-- Enrolled Courses -->
        <h2 class="mb-4">Mes Cours</h2>
        <div class="row">
            <?php foreach ($enrolled_courses as $course): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                        <p class="text-muted">par <?php echo htmlspecialchars($course['teacher_name']); ?></p>
                        <p class="text-muted">Categories: <?php echo htmlspecialchars($course['category_name']); ?></p>
                    </div>
                    <div class="card-footer">
                        <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">Continue</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($user['role'] == 'teacher'): ?>
        <!-- Created Courses -->
        <h2 class="mb-4">mes cours créés</h2>
        <div class="row">
            <?php foreach ($created_courses as $course): ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                        <p class="text-muted">Categories: <?php echo htmlspecialchars($course['category_name']); ?></p>
                    </div>
                    <div class="card-footer">
                        <a href="edit-course.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">Modifier</a>
                        <a href="../backend/course-stats.php?id=<?php echo $course['id']; ?>" class="btn btn-secondary">Statistiques</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html> 
