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
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Traiter la mise à jour des paramètres
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;
    $errors = [];

    // Traiter les notifications par email
    if (isset($_POST['email_notifications'])) {
        // Ici vous pouvez ajouter la logique pour sauvegarder les préférences de notifications
        $success = true;
    }

    // Traiter la suppression du compte
    if (isset($_POST['delete_account']) && isset($_POST['confirm_password'])) {
        if (password_verify($_POST['confirm_password'], $user['password'])) {
            try {
                // Supprimer les inscriptions aux cours
                $stmt = $conn->prepare("DELETE FROM enrollments WHERE user_id = ?");
                $stmt->execute([$user_id]);

                // Supprimer le compte
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);

                // Déconnecter l'utilisateur
                session_destroy();
                header('Location: login.php?message=account_deleted');
                exit();
            } catch(PDOException $e) {
                $errors[] = "Une erreur est survenue lors de la suppression du compte.";
            }
        } else {
            $errors[] = "Mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - E-Learning Platform</title>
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
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php echo htmlspecialchars($user['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php">Profil</a></li>
                            <li><a class="dropdown-item active" href="settings.php">Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../backend/logout.php">Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h1 class="mb-4">Paramètres</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-0"><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($success) && $success): ?>
            <div class="alert alert-success">
                Paramètres mis à jour avec succès.
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-8">
                <!-- Paramètres de notification -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Notifications</h5>
                        <form method="POST" action="">
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="email_notifications" 
                                       name="email_notifications" checked>
                                <label class="form-check-label" for="email_notifications">
                                    Recevoir des notifications par email
                                </label>
                            </div>
                            <button type="submit" class="btn btn-primary">Enregistrer les préférences</button>
                        </form>
                    </div>
                </div>

                <!-- Suppression du compte -->
                <div class="card border-danger">
                    <div class="card-body">
                        <h5 class="card-title text-danger">Zone dangereuse</h5>
                        <p class="card-text">La suppression de votre compte est irréversible. Toutes vos données seront perdues.</p>
                        <form method="POST" action="" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer votre compte ? Cette action est irréversible.');">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirmez votre mot de passe</label>
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" required>
                            </div>
                            <button type="submit" name="delete_account" class="btn btn-danger">
                                Supprimer mon compte
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Informations du compte</h5>
                        <p class="mb-1"><strong>Type de compte:</strong> <?php echo ucfirst($user['role']); ?></p>
                        <p class="mb-1"><strong>Membre depuis:</strong> <?php echo date('d/m/Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
