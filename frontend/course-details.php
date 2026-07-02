<?php
include('../backend/db.php');
session_start();

if (!isset($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['id'];

// Récupérer les détails du cours
$stmt = $conn->prepare("
    SELECT c.*, u.username as teacher_name, cat.name as category_name,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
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

// Vérifier si l'utilisateur est déjà inscrit
$is_enrolled = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    $is_enrolled = $stmt->rowCount() > 0;
}

// Récupérer la liste des leçons
$stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_number");
$stmt->execute([$course_id]);
$lessons = $stmt->fetchAll();

// Traiter l'inscription au cours
if (isset($_POST['enroll']) && isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $course_id]);
        $is_enrolled = true;
        header("Location: course-details.php?id=$course_id&enrolled=1");
        exit();
    } catch(PDOException $e) {
        $error = "Une erreur est survenue lors de l'inscription";
    }
}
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
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Tableau de bord</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../backend/logout.php">Déconnexion</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Connexion</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Inscription</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- En-tête du cours -->
    <header class="course-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="courses.php">Cours</a></li>
                            <li class="breadcrumb-item"><a href="courses.php?category=<?php echo $course['category_id']; ?>"><?php echo htmlspecialchars($course['category_name']); ?></a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($course['title']); ?></li>
                        </ol>
                    </nav>
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2 class="mb-0"><?php echo htmlspecialchars($course['title']); ?></h2>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'teacher' && $_SESSION['user_id'] == $course['teacher_id']): ?>
                            <div>
                                <a href="add-lesson.php?course_id=<?php echo $course['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Ajouter une leçon
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <p class="lead"><?php echo htmlspecialchars($course['description']); ?></p>
                    <div class="d-flex align-items-center mb-3">
                        <span class="me-3"><i class="fas fa-user"></i> Par <?php echo htmlspecialchars($course['teacher_name']); ?></span>
                        <span class="me-3"><i class="fas fa-users"></i> <?php echo $course['student_count']; ?> étudiants</span>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($course['category_name']); ?></span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Prix: <?php echo number_format($course['price'], 2); ?> €</h5>
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'teacher' && $_SESSION['user_id'] === $course['teacher_id']): ?>
                                <div class="d-grid gap-2 mb-3">
                                    <a href="edit-course.php?id=<?php echo $course_id; ?>" class="btn btn-warning btn-lg">
                                        <i class="fas fa-edit"></i> Modifier le cours
                                    </a>
                                    <a href="../backend/delete-course.php?id=<?php echo $course_id; ?>" 
                                       class="btn btn-danger btn-lg"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce cours ? Cette action est irréversible.');">
                                        <i class="fas fa-trash"></i> Supprimer le cours
                                    </a>
                                </div>
                            <?php endif; ?>
                            <?php if ($is_enrolled): ?>
                                <a href="learn.php?course_id=<?php echo $course_id; ?>" class="btn btn-success btn-lg w-100">
                                    Accéder au cours
                                </a>
                            <?php elseif (isset($_SESSION['user_id'])): ?>
                                <form method="POST" action="">
                                    <button type="submit" name="enroll" class="btn btn-primary btn-lg w-100">
                                        S'inscrire au cours
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary btn-lg w-100">
                                    Connectez-vous pour vous inscrire
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-8">
                <!-- Contenu du cours -->
                <div class="course-content mb-5">
                    <h2 class="mb-4">Contenu du cours</h2>
                    <div class="accordion" id="lessonsAccordion">
                        <?php foreach ($lessons as $index => $lesson): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#lesson<?php echo $lesson['id']; ?>">
                                    <span class="me-3">Leçon <?php echo $index + 1; ?></span>
                                    <?php echo htmlspecialchars($lesson['title']); ?>
                                </button>
                            </h2>
                            <div id="lesson<?php echo $lesson['id']; ?>" class="accordion-collapse collapse" 
                                 data-bs-parent="#lessonsAccordion">
                                <div class="accordion-body">
                                    <?php if ($is_enrolled): ?>
                                        <p><?php echo htmlspecialchars($lesson['content']); ?></p>
                                        <?php if ($lesson['video_url']): ?>
                                            <div class="ratio ratio-16x9 mt-3">
                                                <iframe src="<?php echo htmlspecialchars($lesson['video_url']); ?>" 
                                                        allowfullscreen></iframe>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p class="text-muted">Inscrivez-vous pour accéder à cette leçon</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- Informations complémentaires -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Ce que vous apprendrez</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i> Maîtrisez les concepts fondamentaux</li>
                            <li><i class="fas fa-check text-success me-2"></i> Pratiquez avec des exercices concrets</li>
                            <li><i class="fas fa-check text-success me-2"></i> Obtenez un certificat de réussite</li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Prérequis</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-info-circle text-primary me-2"></i> Aucun prérequis spécifique</li>
                            <li><i class="fas fa-info-circle text-primary me-2"></i> Motivation à apprendre</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
