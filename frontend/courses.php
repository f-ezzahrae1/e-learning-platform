<?php
include('../backend/db.php');
session_start();

// Récupérer les catégories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Filtres
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Construction de la requête
$query = "SELECT c.*, u.username as teacher_name, cat.name as category_name,
          (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as student_count
          FROM courses c
          JOIN users u ON c.teacher_id = u.id
          JOIN categories cat ON c.category_id = cat.id
          WHERE 1=1";

$params = [];

if ($category_id) {
    $query .= " AND c.category_id = ?";
    $params[] = $category_id;
}

if ($search) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Tri
switch ($sort) {
    case 'popular':
        $query .= " ORDER BY student_count DESC";
        break;
    case 'price_low':
        $query .= " ORDER BY c.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY c.price DESC";
        break;
    default: // newest
        $query .= " ORDER BY c.created_at DESC";
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$courses = $stmt->fetchAll();

if (isset($_GET['deleted']) && $_GET['deleted'] == 1): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Le cours a été supprimé avec succès.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == 'delete'): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        Une erreur est survenue lors de la suppression du cours.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours - E-Learning Platform</title>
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
                        <a class="nav-link active" href="courses.php">Cours</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Catégories</a>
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

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Découvrez nos cours</h1>
            <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'teacher'): ?>
                <a href="create-course.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Créer un nouveau cours
                </a>
            <?php endif; ?>
        </div>

        <!-- Filtres -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form action="" method="GET" class="d-flex gap-3">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher un cours..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    
                    <select name="category" class="form-select" style="width: 200px;">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                    <?php echo $category_id == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="sort" class="form-select" style="width: 200px;">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Plus récents</option>
                        <option value="popular" <?php echo $sort == 'popular' ? 'selected' : ''; ?>>Plus populaires</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Prix croissant</option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Prix décroissant</option>
                    </select>

                    <button type="submit" class="btn btn-primary">Filtrer</button>
                </form>
            </div>
        </div>

        <!-- Liste des cours -->
        <div class="row">
            <?php foreach ($courses as $course): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($course['category_name']); ?></span>
                                <span class="price"><?php echo number_format($course['price'], 2); ?> €</span>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>...</p>
                            <p class="text-muted">Par <?php echo htmlspecialchars($course['teacher_name']); ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-users"></i> <?php echo $course['student_count']; ?> étudiants
                                </small>
                                <a href="course-details.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">
                                    En savoir plus
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($courses)): ?>
            <div class="col-12">
                <div class="alert alert-info">
                    Aucun cours ne correspond à vos critères de recherche.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html> 
