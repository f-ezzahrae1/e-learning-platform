<?php
require_once 'vendor/autoload.php';
require_once 'db.php';
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecté']);
    exit();
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);
$token = $input['token'] ?? null;
$course_id = (int)($input['course_id'] ?? 0);
$amount = (int)($input['amount'] ?? 0);

if (!$token || !$course_id || !$amount) {
    echo json_encode(['success' => false, 'error' => 'Données invalides']);
    exit();
}

try {
    // Configurer Stripe
    \Stripe\Stripe::setApiKey('votre_cle_secrete_stripe');

    // Créer le paiement
    $charge = \Stripe\Charge::create([
        'amount' => $amount, // Le montant est en centimes
        'currency' => 'eur',
        'description' => 'Paiement pour le cours #' . $course_id,
        'source' => $token,
    ]);

    if ($charge->status === 'succeeded') {
        // Enregistrer l'inscription au cours
        $stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id, payment_id) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $course_id, $charge->id]);

        // Enregistrer la transaction
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, course_id, amount, payment_id, status) VALUES (?, ?, ?, ?, 'completed')");
        $stmt->execute([$_SESSION['user_id'], $course_id, $amount / 100, $charge->id]);

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Le paiement a échoué']);
    }
} catch (\Stripe\Exception\CardException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (\Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Une erreur est survenue']);
} 
