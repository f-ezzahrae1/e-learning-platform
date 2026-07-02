<?php
include('../backend/db.php');
session_start();

// VÃ©rifier si l'utilisateur est connectÃ© et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// VÃ©rifier si l'ID du cours est fourni
if (!isset($_GET['id'])) {
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['id'];

// RÃ©cupÃ©rer les informations du cours
$stmt = $conn->prepare("
    SELECT c.*, cat.id as category_id 
    FROM courses c
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ? AND c.teacher_id = ?
");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch();

// VÃ©rifier si le cours existe et appartient Ã  l'enseignant
if (!$course) {
    header('Location: courses.php');
    exit();
}

// RÃ©cupÃ©rer les catÃ©gories
$stmt = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Traiter la soumission du formulaire
include('../backend/logic_edit_course.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le cours - E-Learning Platform</title>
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
                        <a class="nav-link" href="../backend/logout.php">DÃ©connexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <h2 class="mb-0">Modifier le cours</h2>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Titre du cours</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($course['title']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($course['description']); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="category" class="form-label">CatÃ©gorie</label>
                                <select class="form-select" id="category" name="category_id" required>
                                    <option value="">SÃ©lectionner une catÃ©gorie</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                <?php echo $category['id'] == $course['category_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="price" class="form-label">Prix (â‚¬)</label>
                                <input type="number" class="form-control" id="price" name="price" 
                                       value="<?php echo $course['price']; ?>" min="0" step="0.01" required>
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label">Image du cours</label>
                                <?php if ($course['image_url']): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo htmlspecialchars($course['image_url']); ?>" 
                                             alt="Image actuelle" class="img-thumbnail" style="max-width: 200px;">
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <small class="text-muted">
                                    Formats acceptÃ©s : JPG, JPEG, PNG, GIF. Laissez vide pour conserver l'image actuelle.
                                </small>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                                <a href="course-details.php?id=<?php echo $course_id; ?>" class="btn btn-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

