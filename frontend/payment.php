<?php
include('../backend/db.php');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier si un ID de cours est fourni
if (!isset($_GET['course_id'])) {
    header('Location: courses.php');
    exit();
}

$course_id = (int)$_GET['course_id'];

// Récupérer les informations du cours
$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: courses.php');
    exit();
}

// Clé API Stripe (à remplacer par votre clé réelle)
$stripe_publishable_key = 'votre_cle_publique_stripe';

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://js.stripe.com/v3/"></script>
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
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h2 class="card-title mb-4">Paiement pour : <?php echo htmlspecialchars($course['title']); ?></h2>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Détails du cours :</h5>
                                <p><?php echo htmlspecialchars($course['description']); ?></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <h5>Prix :</h5>
                                <h3 class="text-primary"><?php echo number_format($course['price'], 2); ?> €</h3>
                            </div>
                        </div>

                        <hr>

                        <form id="payment-form" class="mt-4">
                            <div class="mb-3">
                                <label for="card-element" class="form-label">
                                    Carte de crédit ou de débit
                                </label>
                                <div id="card-element" class="form-control">
                                    <!-- Stripe Card Element will be inserted here -->
                                </div>
                                <div id="card-errors" role="alert" class="text-danger mt-2"></div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100" id="submit-button">
                                <i class="fas fa-lock me-2"></i>
                                Payer <?php echo number_format($course['price'], 2); ?> €
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Créer une instance de Stripe
        var stripe = Stripe('<?php echo $stripe_publishable_key; ?>');
        var elements = stripe.elements();

        // Style pour l'élément de carte
        var style = {
            base: {
                color: '#32325d',
                fontFamily: '"Helvetica Neue", Helvetica, sans-serif',
                fontSmoothing: 'antialiased',
                fontSize: '16px',
                '::placeholder': {
                    color: '#aab7c4'
                }
            },
            invalid: {
                color: '#fa755a',
                iconColor: '#fa755a'
            }
        };

        // Créer l'élément de carte
        var card = elements.create('card', {style: style});
        card.mount('#card-element');

        // Gérer les erreurs de validation en temps réel
        card.addEventListener('change', function(event) {
            var displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });

        // Gérer la soumission du formulaire
        var form = document.getElementById('payment-form');
        form.addEventListener('submit', function(event) {
            event.preventDefault();

            var submitButton = document.getElementById('submit-button');
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Traitement en cours...';

            stripe.createToken(card).then(function(result) {
                if (result.error) {
                    var errorElement = document.getElementById('card-errors');
                    errorElement.textContent = result.error.message;
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-lock me-2"></i>Payer <?php echo number_format($course['price'], 2); ?> €';
                } else {
                    stripeTokenHandler(result.token);
                }
            });
        });

        function stripeTokenHandler(token) {
            // Envoyer le token au serveur
            fetch('process-payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    token: token.id,
                    course_id: <?php echo $course_id; ?>,
                    amount: <?php echo $course['price'] * 100; ?>
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'payment-success.php?course_id=<?php echo $course_id; ?>';
                } else {
                    document.getElementById('card-errors').textContent = data.error;
                    var submitButton = document.getElementById('submit-button');
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="fas fa-lock me-2"></i>Payer <?php echo number_format($course['price'], 2); ?> €';
                }
            });
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 
