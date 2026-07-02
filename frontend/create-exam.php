<?php
require_once 'includes/db.php';
session_start();

// VÃ©rifier si l'utilisateur est connectÃ© et est un enseignant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// RÃ©cupÃ©rer les cours de l'enseignant
$stmt = $pdo->prepare("SELECT id, title FROM courses WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$courses = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $duration_minutes = $_POST['duration_minutes'];
    $passing_score = $_POST['passing_score'];

    try {
        $pdo->beginTransaction();

        // InsÃ©rer l'examen
        $stmt = $pdo->prepare("INSERT INTO exams (course_id, title, description, duration_minutes, passing_score) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$course_id, $title, $description, $duration_minutes, $passing_score]);
        $exam_id = $pdo->lastInsertId();

        // InsÃ©rer les questions
        foreach ($_POST['questions'] as $index => $question) {
            $stmt = $pdo->prepare("INSERT INTO exam_questions (exam_id, question_text, question_type, points, order_number) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$exam_id, $question['text'], $question['type'], $question['points'], $index + 1]);
            $question_id = $pdo->lastInsertId();

            // InsÃ©rer les rÃ©ponses
            foreach ($question['answers'] as $answer) {
                $stmt = $pdo->prepare("INSERT INTO exam_answers (question_id, answer_text, is_correct) VALUES (?, ?, ?)");
                $stmt->execute([$question_id, $answer['text'], $answer['is_correct']]);
            }
        }

        $pdo->commit();
        $_SESSION['success_message'] = "L'examen a Ã©tÃ© crÃ©Ã© avec succÃ¨s!";
        header('Location: manage-exams.php');
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Une erreur est survenue lors de la crÃ©ation de l'examen.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CrÃ©er un Examen</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container">
        <h1>CrÃ©er un Nouvel Examen</h1>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" id="examForm">
            <div class="form-group">
                <label for="course_id">Cours</label>
                <select name="course_id" id="course_id" required>
                    <option value="">SÃ©lectionnez un cours</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="title">Titre de l'examen</label>
                <input type="text" name="title" id="title" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea name="description" id="description" rows="3"></textarea>
            </div>

            <div class="form-group">
                <label for="duration_minutes">DurÃ©e (minutes)</label>
                <input type="number" name="duration_minutes" id="duration_minutes" required min="1">
            </div>

            <div class="form-group">
                <label for="passing_score">Score de passage (%)</label>
                <input type="number" name="passing_score" id="passing_score" required min="0" max="100" value="60">
            </div>

            <div id="questions-container">
                <h2>Questions</h2>
                <div class="question-template">
                    <div class="form-group">
                        <label>Question</label>
                        <input type="text" name="questions[0][text]" required>
                    </div>

                    <div class="form-group">
                        <label>Type de question</label>
                        <select name="questions[0][type]" class="question-type" required>
                            <option value="multiple_choice">Choix multiple</option>
                            <option value="true_false">Vrai/Faux</option>
                            <option value="short_answer">RÃ©ponse courte</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Points</label>
                        <input type="number" name="questions[0][points]" required min="1" value="1">
                    </div>

                    <div class="answers-container">
                        <div class="answer-template">
                            <input type="text" name="questions[0][answers][0][text]" placeholder="RÃ©ponse" required>
                            <label>
                                <input type="radio" name="questions[0][correct_answer]" value="0" required>
                                Correct
                            </label>
                            <button type="button" class="remove-answer">Supprimer</button>
                        </div>
                    </div>
                    <button type="button" class="add-answer">Ajouter une rÃ©ponse</button>
                </div>
            </div>

            <button type="button" id="add-question">Ajouter une question</button>
            <button type="submit" class="btn-primary">CrÃ©er l'examen</button>
        </form>
    </div>

    <script src="js/exam-form.js"></script>
</body>
</html> 

