<?php
include('../backend/db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier si l'ID de la leçon est fourni
if (!isset($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$lesson_id = (int)$_GET['id'];

// Récupérer les informations de la leçon et du cours
$stmt = $conn->prepare("
    SELECT l.*, c.title as course_title, c.id as course_id
    FROM lessons l
    JOIN courses c ON l.course_id = c.id
    WHERE l.id = ?
");
$stmt->execute([$lesson_id]);
$lesson = $stmt->fetch();

if (!$lesson) {
    header('Location: courses.php');
    exit();
}

// Vérifier si l'utilisateur a accès à ce cours
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role === 'student') {
    // Vérifier si l'étudiant est inscrit au cours
    $stmt = $conn->prepare("
        SELECT 1 FROM enrollments 
        WHERE student_id = ? AND course_id = ?
    ");
    $stmt->execute([$user_id, $lesson['course_id']]);
    if (!$stmt->fetch()) {
        header('Location: courses.php');
        exit();
    }
} elseif ($role === 'teacher') {
    // Vérifier si l'enseignant est le propriétaire du cours
    $stmt = $conn->prepare("
        SELECT 1 FROM courses 
        WHERE id = ? AND teacher_id = ?
    ");
    $stmt->execute([$lesson['course_id'], $user_id]);
    if (!$stmt->fetch()) {
        header('Location: courses.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($lesson['title']); ?> - E-Learning Platform</title>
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
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="courses.php">Cours</a></li>
                <li class="breadcrumb-item">
                    <a href="course-details.php?id=<?php echo $lesson['course_id']; ?>">
                        <?php echo htmlspecialchars($lesson['course_title']); ?>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <?php echo htmlspecialchars($lesson['title']); ?>
                </li>
            </ol>
        </nav>

        <div class="card">
            <div class="card-header">
                <h1 class="mb-0"><?php echo htmlspecialchars($lesson['title']); ?></h1>
                <small class="text-muted">
                    Leçon <?php echo $lesson['order_number']; ?>
                </small>
            </div>
            <div class="card-body">
                <?php if ($lesson['video_url']): ?>
                    <div class="ratio ratio-16x9 mb-4">
                        <iframe src="<?php echo htmlspecialchars($lesson['video_url']); ?>" 
                                allowfullscreen></iframe>
                    </div>
                <?php endif; ?>

                <div class="lesson-content">
                    <?php echo nl2br(htmlspecialchars($lesson['content'])); ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
