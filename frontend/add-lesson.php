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
if (!isset($_GET['course_id'])) {
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['course_id'];

// VÃ©rifier si le cours appartient Ã  l'enseignant
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit();
}

// RÃ©cupÃ©rer le dernier numÃ©ro d'ordre des leÃ§ons
$stmt = $conn->prepare("SELECT MAX(order_number) as max_order FROM lessons WHERE course_id = ?");
$stmt->execute([$course_id]);
$result = $stmt->fetch();
$next_order = isset($result['max_order']) ? $result['max_order'] + 1 : 1;

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $video_url = trim($_POST['video_url']);
        $order_number = (int)$_POST['order_number'];

        if (empty($title) || empty($content)) {
            throw new Exception("Le titre et le contenu sont obligatoires.");
        }

        // VÃ©rifier si la table lessons existe
        try {
            $table_exists = $conn->query("SELECT 1 FROM lessons LIMIT 1")->rowCount() > 0;
        } catch (PDOException $e) {
            $table_exists = false;
        }

        if (!$table_exists) {
            throw new Exception("La table 'lessons' n'existe pas. Veuillez exÃ©cuter le script SQL pour crÃ©er la table.");
        }

        // InsÃ©rer la nouvelle leÃ§on
        $stmt = $conn->prepare("
            INSERT INTO lessons (course_id, title, content, video_url, order_number)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if (!$stmt->execute([$course_id, $title, $content, $video_url, $order_number])) {
            throw new Exception("Erreur lors de l'insertion : " . implode(", ", $stmt->errorInfo()));
        }

        $success = "La leÃ§on a Ã©tÃ© ajoutÃ©e avec succÃ¨s.";
        
        // Rediriger vers la page des dÃ©tails du cours
        header("Location: course-details.php?id=$course_id&lesson_added=1");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
        // Afficher plus de dÃ©tails sur l'erreur
        error_log("Erreur lors de l'ajout d'une leÃ§on : " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une leÃ§on - E-Learning Platform</title>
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
                        <h2 class="mb-0">Ajouter une leÃ§on au cours : <?php echo htmlspecialchars($course['title']); ?></h2>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="title" class="form-label">Titre de la leÃ§on</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Contenu de la leÃ§on</label>
                                <textarea class="form-control" id="content" name="content" rows="10" required></textarea>
                                <div class="form-text">
                                    Vous pouvez utiliser le format Markdown pour formater votre texte.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="video_url" class="form-label">URL de la vidÃ©o (optionnel)</label>
                                <input type="url" class="form-control" id="video_url" name="video_url">
                                <div class="form-text">
                                    L'URL doit Ãªtre une URL d'intÃ©gration (embed) de YouTube ou Vimeo.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="order_number" class="form-label">Ordre de la leÃ§on</label>
                                <input type="number" class="form-control" id="order_number" name="order_number" 
                                       value="<?php echo $next_order; ?>" min="1" required>
                                <div class="form-text">
                                    DÃ©termine l'ordre d'affichage de la leÃ§on dans le cours.
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Ajouter la leÃ§on
                                </button>
                                <a href="course-details.php?id=<?php echo $course_id; ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Annuler
                                </a>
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

