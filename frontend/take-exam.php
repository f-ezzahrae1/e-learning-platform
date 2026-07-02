<?php
require_once 'includes/db.php';
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$exam_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer les informations de l'examen
$stmt = $pdo->prepare("
    SELECT e.*, c.title as course_title 
    FROM exams e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.id = ?
");
$stmt->execute([$exam_id]);
$exam = $stmt->fetch();

if (!$exam) {
    header('Location: dashboard.php');
    exit();
}

// Vérifier si l'étudiant est inscrit au cours
$stmt = $pdo->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$user_id, $exam['course_id']]);
if (!$stmt->fetch()) {
    header('Location: dashboard.php');
    exit();
}

// Vérifier si l'étudiant a déjà commencé l'examen
$stmt = $pdo->prepare("
    SELECT * FROM exam_attempts 
    WHERE user_id = ? AND exam_id = ? AND status = 'in_progress'
");
$stmt->execute([$user_id, $exam_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    // Créer une nouvelle tentative
    $stmt = $pdo->prepare("
        INSERT INTO exam_attempts (user_id, exam_id, status) 
        VALUES (?, ?, 'in_progress')
    ");
    $stmt->execute([$user_id, $exam_id]);
    $attempt_id = $pdo->lastInsertId();
} else {
    $attempt_id = $attempt['id'];
}

// Récupérer les questions de l'examen
$stmt = $pdo->prepare("
    SELECT * FROM exam_questions 
    WHERE exam_id = ? 
    ORDER BY order_number
");
$stmt->execute([$exam_id]);
$questions = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $total_points = 0;
        $earned_points = 0;

        foreach ($questions as $question) {
            $total_points += $question['points'];
            
            if ($question['question_type'] === 'multiple_choice' || $question['question_type'] === 'true_false') {
                $answer_id = $_POST['answers'][$question['id']] ?? null;
                
                if ($answer_id) {
                    $stmt = $pdo->prepare("
                        INSERT INTO exam_responses (attempt_id, question_id, answer_id) 
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$attempt_id, $question['id'], $answer_id]);

                    // Vérifier si la réponse est correcte
                    $stmt = $pdo->prepare("SELECT is_correct FROM exam_answers WHERE id = ?");
                    $stmt->execute([$answer_id]);
                    $is_correct = $stmt->fetchColumn();

                    if ($is_correct) {
                        $earned_points += $question['points'];
                    }
                }
            } else {
                $response_text = $_POST['answers'][$question['id']] ?? '';
                
                $stmt = $pdo->prepare("
                    INSERT INTO exam_responses (attempt_id, question_id, response_text) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$attempt_id, $question['id'], $response_text]);

                // Vérifier la réponse courte
                $stmt = $pdo->prepare("SELECT answer_text FROM exam_answers WHERE question_id = ?");
                $stmt->execute([$question['id']]);
                $correct_answer = $stmt->fetchColumn();

                if (strtolower(trim($response_text)) === strtolower(trim($correct_answer))) {
                    $earned_points += $question['points'];
                }
            }
        }

        // Calculer le score final
        $score = ($earned_points / $total_points) * 100;
        $status = $score >= $exam['passing_score'] ? 'completed' : 'failed';

        // Mettre à jour la tentative
        $stmt = $pdo->prepare("
            UPDATE exam_attempts 
            SET score = ?, status = ?, end_time = CURRENT_TIMESTAMP 
            WHERE id = ?
        ");
        $stmt->execute([$score, $status, $attempt_id]);

        $pdo->commit();
        header("Location: exam-results.php?id=" . $attempt_id);
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Une erreur est survenue lors de la soumission de l'examen.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passer l'Examen</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1><?php echo htmlspecialchars($exam['title']); ?></h1>
        <p class="course-title">Cours : <?php echo htmlspecialchars($exam['course_title']); ?></p>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="exam-info">
            <p>Durée : <?php echo $exam['duration_minutes']; ?> minutes</p>
            <p>Score de passage : <?php echo $exam['passing_score']; ?>%</p>
        </div>

        <form method="POST" id="examForm">
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-container">
                    <h3>Question <?php echo $index + 1; ?></h3>
                    <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>
                    <p class="points">Points : <?php echo $question['points']; ?></p>

                    <?php if ($question['question_type'] === 'multiple_choice' || $question['question_type'] === 'true_false'): ?>
                        <?php
                        $stmt = $pdo->prepare("SELECT * FROM exam_answers WHERE question_id = ?");
                        $stmt->execute([$question['id']]);
                        $answers = $stmt->fetchAll();
                        ?>
                        <div class="answers">
                            <?php foreach ($answers as $answer): ?>
                                <div class="answer">
                                    <input type="radio" 
                                           name="answers[<?php echo $question['id']; ?>]" 
                                           value="<?php echo $answer['id']; ?>" 
                                           required>
                                    <label><?php echo htmlspecialchars($answer['answer_text']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="answer">
                            <input type="text" 
                                   name="answers[<?php echo $question['id']; ?>]" 
                                   required>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit" class="btn-primary">Soumettre l'examen</button>
        </form>
    </div>

    <script>
        // Timer pour l'examen
        let timeLeft = <?php echo $exam['duration_minutes'] * 60; ?>;
        const timerDisplay = document.createElement('div');
        timerDisplay.className = 'timer';
        document.querySelector('.exam-info').appendChild(timerDisplay);

        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerDisplay.textContent = `Temps restant : ${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                document.getElementById('examForm').submit();
            } else {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            }
        }

        updateTimer();
    </script>
</body>
</html> 
