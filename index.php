<?php
include('backend/db.php');
include('backend/includes/course_images.php');
session_start();

// Récupérer les cours populaires
$stmt = $conn->query("
    SELECT c.*, u.username as teacher_name, cat.name as category_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count
    FROM courses c
    JOIN users u ON c.teacher_id = u.id
    JOIN categories cat ON c.category_id = cat.id
    ORDER BY enrollment_count DESC
    LIMIT 3
");
$popular_courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .content {
            flex: 1 0 auto;
        }
        .hero-section {
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('images/hero-bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            margin-bottom: 50px;
        }
        .course-card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease-in-out;
            height: 100%;
        }
        .course-card:hover {
            transform: translateY(-10px);
        }
        .course-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .category-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 8px 12px;
            font-size: 0.9rem;
        }
        .price-tag {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .card-footer {
            border-top: none;
            background: transparent !important;
        }
        .btn-outline-primary:hover,
        .btn-outline-success:hover,
        .btn-outline-warning:hover {
            transform: scale(1.05);
            transition: transform 0.2s ease-in-out;
        }
        /* Styles pour la section éducation */
        .card-img-top {
            height: 200px;
            object-fit: cover;
        }
        .card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease-in-out;
        }
        .card:hover {
            transform: translateY(-10px);
        }
        .badge {
            font-size: 0.9rem;
            padding: 8px 12px;
        }
    </style>
</head>
<body class="d-flex flex-column h-100">
    <div class="content">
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
                            <a class="nav-link" href="frontend/courses.php">Cours</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="frontend/categories.php">Catégories</a>
                        </li>
                    </ul>
                    <ul class="navbar-nav">
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="frontend/dashboard.php">Tableau de bord</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="backend/logout.php">Déconnexion</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="frontend/login.php">Connexion</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="frontend/register.php">Inscription</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="hero-section text-center">
            <div class="container">
                <h1 class="display-4 mb-4">Bienvenue sur notre plateforme d'apprentissage en ligne</h1>
                <p class="lead mb-5">Découvrez des cours de qualité dispensés par des experts. Apprenez à votre rythme, où que vous soyez.</p>
                <a href="frontend/courses.php" class="btn btn-primary btn-lg">Commencer maintenant</a>
            </div>
        </section>

        <!-- Cours populaires -->
        <section class="container mb-5">
            <h2 class="text-center mb-4">Cours populaires</h2>
            <div class="row g-4">
                <?php foreach ($popular_courses as $course): ?>
                    <div class="col-md-4">
                        <div class="card course-card">
                            <div class="position-relative">
                                <img src="<?php echo get_course_image($course); ?>" 
                                     class="course-image" 
                                     alt="<?php echo htmlspecialchars($course['title']); ?>">
                                <span class="badge bg-<?php echo get_category_color($course['category_name']); ?> category-badge">
                                    <?php echo htmlspecialchars($course['category_name']); ?>
                                </span>
                                <div class="price-tag">
                                    <?php if ($course['price'] > 0): ?>
                                        <?php echo number_format($course['price'], 2); ?> €
                                    <?php else: ?>
                                        Gratuit
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                <p class="card-text"><?php echo substr(htmlspecialchars($course['description']), 0, 100); ?>...</p>
                            </div>
                            <div class="card-footer bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="fas fa-users"></i> <?php echo $course['enrollment_count']; ?> étudiants
                                    </small>
                                    <a href="frontend/course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        En savoir plus
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    
    <?php include('frontend/includes/footer.php'); ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
