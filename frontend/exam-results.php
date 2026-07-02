<?php
require_once 'includes/db.php';
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$attempt_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer les informations de la tentative
$stmt = $pdo->prepare("
    SELECT ea.*, e.title as exam_title, c.title as course_title 
    FROM exam_attempts ea
    JOIN exams e ON ea.exam_id = e.id
    JOIN courses c ON e.course_id = c.id
    WHERE ea.id = ? AND ea.user_id = ?
");
$stmt->execute([$attempt_id, $user_id]);
$attempt = $stmt->fetch();

if (!$attempt) {
    header('Location: dashboard.php');
    exit();
}

// Récupérer les questions et les réponses
$stmt = $pdo->prepare("
    SELECT q.*, er.response_text, er.answer_id, er.points_earned
    FROM exam_questions q
    LEFT JOIN exam_responses er ON q.id = er.question_id AND er.attempt_id = ?
    WHERE q.exam_id = ?
    ORDER BY q.order_number
");
$stmt->execute([$attempt_id, $attempt['exam_id']]);
$questions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de l'Examen</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>Résultats de l'Examen</h1>
        
        <div class="exam-summary">
            <h2><?php echo htmlspecialchars($attempt['exam_title']); ?></h2>
            <p class="course-title">Cours : <?php echo htmlspecialchars($attempt['course_title']); ?></p>
            
            <div class="score-container">
                <div class="score <?php echo $attempt['status'] === 'completed' ? 'passed' : 'failed'; ?>">
                    <span class="score-value"><?php echo round($attempt['score'], 1); ?>%</span>
                    <span class="score-label">Score final</span>
                </div>
                <div class="status">
                    <?php if ($attempt['status'] === 'completed'): ?>
                        <span class="status-badge passed">Réussi</span>
                    <?php else: ?>
                        <span class="status-badge failed">Échoué</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="exam-details">
                <p>Date : <?php echo date('d/m/Y H:i', strtotime($attempt['start_time'])); ?></p>
                <p>Durée : <?php 
                    $duration = strtotime($attempt['end_time']) - strtotime($attempt['start_time']);
                    echo floor($duration / 60) . ' minutes ' . ($duration % 60) . ' secondes';
                ?></p>
            </div>
        </div>

        <div class="questions-review">
            <h3>Détail des Questions</h3>
            
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-review">
                    <h4>Question <?php echo $index + 1; ?></h4>
                    <p class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></p>
                    
                    <?php if ($question['question_type'] === 'multiple_choice' || $question['question_type'] === 'true_false'): ?>
                        <?php
                        $stmt = $pdo->prepare("
                            SELECT a.*, 
                                   CASE WHEN a.id = ? THEN 1 ELSE 0 END as is_selected,
                                   CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END as is_correct
                            FROM exam_answers a
                            WHERE a.question_id = ?
                        ");
                        $stmt->execute([$question['answer_id'], $question['id']]);
                        $answers = $stmt->fetchAll();
                        ?>
                        <div class="answers-review">
                            <?php foreach ($answers as $answer): ?>
                                <div class="answer-review <?php 
                                    echo $answer['is_correct'] ? 'correct' : '';
                                    echo $answer['is_selected'] && !$answer['is_correct'] ? 'incorrect' : '';
                                ?>">
                                    <input type="radio" 
                                           disabled 
                                           <?php echo $answer['is_selected'] ? 'checked' : ''; ?>>
                                    <label><?php echo htmlspecialchars($answer['answer_text']); ?></label>
                                    <?php if ($answer['is_correct']): ?>
                                        <span class="correct-badge">Correct</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="answer-review">
                            <p>Votre réponse : <?php echo htmlspecialchars($question['response_text']); ?></p>
                            <?php
                            $stmt = $pdo->prepare("SELECT answer_text FROM exam_answers WHERE question_id = ?");
                            $stmt->execute([$question['id']]);
                            $correct_answer = $stmt->fetchColumn();
                            ?>
                            <p>Réponse correcte : <?php echo htmlspecialchars($correct_answer); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="question-feedback">
                        <?php if ($question['points_earned'] > 0): ?>
                            <span class="feedback correct">Points gagnés : <?php echo $question['points_earned']; ?>/<?php echo $question['points']; ?></span>
                        <?php else: ?>
                            <span class="feedback incorrect">Points gagnés : 0/<?php echo $question['points']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="actions">
            <a href="dashboard.php" class="btn-secondary">Retour au tableau de bord</a>
            <?php if ($attempt['status'] === 'failed'): ?>
                <a href="take-exam.php?id=<?php echo $attempt['exam_id']; ?>" class="btn-primary">Réessayer l'examen</a>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .exam-summary {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .score-container {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin: 1.5rem 0;
        }

        .score {
            font-size: 2.5rem;
            font-weight: bold;
            text-align: center;
            padding: 1rem;
            border-radius: 50%;
            width: 150px;
            height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .score.passed {
            background: #d4edda;
            color: #155724;
        }

        .score.failed {
            background: #f8d7da;
            color: #721c24;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }

        .status-badge.passed {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.failed {
            background: #f8d7da;
            color: #721c24;
        }

        .question-review {
            background: #fff;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .answer-review {
            margin: 1rem 0;
            padding: 0.5rem;
            border-radius: 4px;
        }

        .answer-review.correct {
            background: #d4edda;
        }

        .answer-review.incorrect {
            background: #f8d7da;
        }

        .correct-badge {
            background: #28a745;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
            margin-left: 0.5rem;
        }

        .question-feedback {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #dee2e6;
        }

        .feedback {
            font-weight: bold;
        }

        .feedback.correct {
            color: #28a745;
        }

        .feedback.incorrect {
            color: #dc3545;
        }

        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
    </style>
</body>
</html> 
