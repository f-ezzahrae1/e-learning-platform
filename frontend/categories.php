<?php
include('../backend/db.php');
include('../backend/includes/course_images.php');
session_start();

// Récupérer toutes les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Récupérer les cours pour chaque catégorie
$courses_by_category = [];
foreach ($categories as $category) {
    $stmt = $conn->prepare("
        SELECT c.*, u.username as teacher_name,
        (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
        FROM courses c
        JOIN users u ON c.teacher_id = u.id
        WHERE c.category_id = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$category['id']]);
    $courses_by_category[$category['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .category-card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease-in-out;
            height: 100%;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        .category-card:hover {
            transform: translateY(-10px);
        }
        .category-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .category-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.7));
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 20px;
        }
        .course-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-top: 10px;
            display: inline-block;
        }
    </style>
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
                        <a class="nav-link active" href="categories.php">Catégories</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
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

    <div class="container py-5">
        <h1 class="text-center mb-5">Catégories de cours</h1>

        <div class="row g-4">
            <?php foreach ($categories as $category): 
                $course_count = count($courses_by_category[$category['id']]);
                $category_slug = strtolower(str_replace(' ', '-', $category['name']));
                $image_url = isset($default_images[$category_slug]) ? $default_images[$category_slug] : $default_images['programmation'];
            ?>
                <div class="col-md-4">
                    <div class="category-card card">
                        <div class="position-relative">
                            <img src="<?php echo $image_url; ?>" class="category-image" alt="<?php echo htmlspecialchars($category['name']); ?>">
                            <div class="category-overlay">
                                <h2 class="h4 mb-2"><?php echo htmlspecialchars($category['name']); ?></h2>
                                <span class="course-count">
                                    <i class="fas fa-book-open me-2"></i>
                                    <?php echo $course_count; ?> cours disponibles
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($courses_by_category[$category['id']])): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach (array_slice($courses_by_category[$category['id']], 0, 3) as $course): ?>
                                        <a href="course-details.php?id=<?php echo $course['id']; ?>" 
                                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                                <small class="text-muted">Par <?php echo htmlspecialchars($course['teacher_name']); ?></small>
                                            </div>
                                            <span class="badge bg-primary rounded-pill">
                                                <i class="fas fa-users"></i> <?php echo $course['student_count']; ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (count($courses_by_category[$category['id']]) > 3): ?>
                                    <div class="text-center mt-3">
                                        <a href="#" class="btn btn-outline-primary btn-sm">Voir tous les cours</a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="text-muted mb-0">Aucun cours disponible dans cette catégorie.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
