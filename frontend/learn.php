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
$user_id = $_SESSION['user_id'];

// Vérifier si l'utilisateur est inscrit au cours
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $course_id]);
if (!$stmt->fetch()) {
    header('Location: course-details.php?id=' . $course_id);
    exit();
}

// Récupérer les informations du cours
$stmt = $conn->prepare("
    SELECT c.*, u.username as teacher_name, cat.name as category_name
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ?
");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Récupérer les leçons du cours
$stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_number");
$stmt->execute([$course_id]);
$lessons = $stmt->fetchAll();

// Récupérer la progression de l'utilisateur
$stmt = $conn->prepare("
    SELECT lesson_id, completed 
    FROM lesson_progress 
    WHERE user_id = ? AND course_id = ?
");
$stmt->execute([$user_id, $course_id]);
$progress = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Calculer le pourcentage de progression
$total_lessons = count($lessons);
$completed_lessons = count(array_filter($progress));
$progress_percentage = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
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

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar avec la liste des leçons -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <div class="mb-3 p-3">
                        <h6 class="sidebar-heading text-muted">Progression du cours</h6>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: <?php echo $progress_percentage; ?>%"
                                 aria-valuenow="<?php echo $progress_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                <?php echo $progress_percentage; ?>%
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="sidebar-heading px-3 mt-4 mb-1 text-muted">
                        <span>Leçons du cours</span>
                    </h6>
                    <div class="nav flex-column">
                        <?php foreach ($lessons as $index => $lesson): ?>
                            <a class="nav-link <?php echo isset($progress[$lesson['id']]) ? 'text-success' : ''; ?>" 
                               href="?course_id=<?php echo $course_id; ?>&lesson=<?php echo $lesson['id']; ?>">
                                <i class="fas <?php echo isset($progress[$lesson['id']]) ? 'fa-check-circle' : 'fa-circle'; ?> me-2"></i>
                                Leçon <?php echo $index + 1; ?>: <?php echo htmlspecialchars($lesson['title']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </nav>

            <!-- Contenu principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1><?php echo htmlspecialchars($course['title']); ?></h1>
                </div>

                <?php
                // Afficher la leçon sélectionnée ou la première leçon par défaut
                $current_lesson = null;
                if (isset($_GET['lesson'])) {
                    foreach ($lessons as $lesson) {
                        if ($lesson['id'] == $_GET['lesson']) {
                            $current_lesson = $lesson;
                            break;
                        }
                    }
                }
                if (!$current_lesson && !empty($lessons)) {
                    $current_lesson = $lessons[0];
                }
                ?>

                <?php if ($current_lesson): ?>
                    <div class="lesson-content">
                        <h2><?php echo htmlspecialchars($current_lesson['title']); ?></h2>
                        
                        <?php if ($current_lesson['video_url']): ?>
                            <div class="ratio ratio-16x9 mb-4">
                                <iframe src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" 
                                        allowfullscreen></iframe>
                            </div>
                        <?php endif; ?>

                        <div class="lesson-text">
                            <?php echo nl2br(htmlspecialchars($current_lesson['content'])); ?>
                        </div>

                        <div class="mt-4">
                            <form method="POST" action="mark-lesson.php">
                                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                <input type="hidden" name="lesson_id" value="<?php echo $current_lesson['id']; ?>">
                                <button type="submit" class="btn btn-success">
                                    Marquer comme terminé
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        Aucune leçon n'est disponible pour ce cours.
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html> 
