<?php
require_once 'includes/db.php';
session_start();

// Vérifier si l'utilisateur est connecté et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: ../frontend/login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Récupérer les examens de l'enseignant
$stmt = $pdo->prepare("
    SELECT e.*, c.title as course_title,
           (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id) as total_attempts,
           (SELECT COUNT(*) FROM exam_attempts WHERE exam_id = e.id AND status = 'completed') as passed_attempts
    FROM exams e
    JOIN courses c ON e.course_id = c.id
    WHERE c.teacher_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$teacher_id]);
$exams = $stmt->fetchAll();

// Exemple de données pour un examen
$exam_data = [
    'course_id' => 1, // ID du cours
    'title' => 'Examen de Programmation PHP',
    'description' => 'Testez vos connaissances en PHP',
    'duration_minutes' => 60,
    'passing_score' => 70,
    'questions' => [
        [
            'text' => 'Quelle est la fonction PHP pour afficher du texte ?',
            'type' => 'multiple_choice',
            'points' => 2,
            'answers' => [
                ['text' => 'echo()', 'is_correct' => true],
                ['text' => 'print()', 'is_correct' => false],
                ['text' => 'display()', 'is_correct' => false]
            ]
        ],
        [
            'text' => 'PHP est un langage de programmation côté serveur',
            'type' => 'true_false',
            'points' => 1,
            'answers' => [
                ['text' => 'Vrai', 'is_correct' => true],
                ['text' => 'Faux', 'is_correct' => false]
            ]
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les Examens</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <div class="page-header">
            <h1>Gérer les Examens</h1>
            <a href="create-exam.php" class="btn-primary">Créer un Nouvel Examen</a>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="exams-grid">
            <?php foreach ($exams as $exam): ?>
                <div class="exam-card">
                    <div class="exam-header">
                        <h3><?php echo htmlspecialchars($exam['title']); ?></h3>
                        <span class="course-badge"><?php echo htmlspecialchars($exam['course_title']); ?></span>
                    </div>

                    <div class="exam-details">
                        <p><strong>Durée :</strong> <?php echo $exam['duration_minutes']; ?> minutes</p>
                        <p><strong>Score de passage :</strong> <?php echo $exam['passing_score']; ?>%</p>
                        <p><strong>Date de création :</strong> <?php echo date('d/m/Y', strtotime($exam['created_at'])); ?></p>
                    </div>

                    <div class="exam-stats">
                        <div class="stat">
                            <span class="stat-value"><?php echo $exam['total_attempts']; ?></span>
                            <span class="stat-label">Tentatives</span>
                        </div>
                        <div class="stat">
                            <span class="stat-value"><?php echo $exam['passed_attempts']; ?></span>
                            <span class="stat-label">Réussites</span>
                        </div>
                        <?php if ($exam['total_attempts'] > 0): ?>
                            <div class="stat">
                                <span class="stat-value">
                                    <?php echo round(($exam['passed_attempts'] / $exam['total_attempts']) * 100); ?>%
                                </span>
                                <span class="stat-label">Taux de réussite</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="exam-actions">
                        <a href="edit-exam.php?id=<?php echo $exam['id']; ?>" class="btn-secondary">Modifier</a>
                        <a href="view-exam-results.php?id=<?php echo $exam['id']; ?>" class="btn-secondary">Voir les résultats</a>
                        <button type="button" 
                                class="btn-danger delete-exam" 
                                data-exam-id="<?php echo $exam['id']; ?>"
                                data-exam-title="<?php echo htmlspecialchars($exam['title']); ?>">
                            Supprimer
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h2>Confirmer la suppression</h2>
            <p>Êtes-vous sûr de vouloir supprimer l'examen "<span id="examTitle"></span>" ?</p>
            <p class="warning">Cette action est irréversible.</p>
            <div class="modal-actions">
                <button id="confirmDelete" class="btn-danger">Supprimer</button>
                <button id="cancelDelete" class="btn-secondary">Annuler</button>
            </div>
        </div>
    </div>

    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .exams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .exam-card {
            background: #fff;
            border-radius: 8px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .exam-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .course-badge {
            background: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .exam-details {
            margin-bottom: 1rem;
        }

        .exam-details p {
            margin: 0.5rem 0;
        }

        .exam-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 4px;
        }

        .stat {
            text-align: center;
        }

        .stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: #495057;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #6c757d;
        }

        .exam-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal-content {
            background: #fff;
            padding: 2rem;
            border-radius: 8px;
            max-width: 500px;
            margin: 2rem auto;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .warning {
            color: #dc3545;
            font-weight: bold;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('deleteModal');
            const examTitle = document.getElementById('examTitle');
            const confirmDelete = document.getElementById('confirmDelete');
            const cancelDelete = document.getElementById('cancelDelete');
            let examIdToDelete = null;

            // Gérer l'ouverture du modal
            document.querySelectorAll('.delete-exam').forEach(button => {
                button.addEventListener('click', function() {
                    examIdToDelete = this.dataset.examId;
                    examTitle.textContent = this.dataset.examTitle;
                    modal.style.display = 'block';
                });
            });

            // Gérer la fermeture du modal
            cancelDelete.addEventListener('click', function() {
                modal.style.display = 'none';
                examIdToDelete = null;
            });

            // Gérer la confirmation de suppression
            confirmDelete.addEventListener('click', function() {
                if (examIdToDelete) {
                    window.location.href = `delete-exam.php?id=${examIdToDelete}`;
                }
            });

            // Fermer le modal en cliquant en dehors
            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                    examIdToDelete = null;
                }
            });
        });
    </script>
</body>
</html> 
