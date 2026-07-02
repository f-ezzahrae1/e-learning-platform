<?php
$current_year = date('Y');
?>
<footer class="footer mt-auto py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5 class="text-white mb-3">E-Learning</h5>
                <p class="text-white">Plateforme d'apprentissage en ligne</p>
            </div>
            <div class="col-md-4">
                <h5 class="text-white mb-3">Navigation</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php" class="text-white text-decoration-none">Accueil</a></li>
                    <li><a href="courses.php" class="text-white text-decoration-none">Cours</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5 class="text-white mb-3">Contact</h5>
                <p class="text-white mb-1">info@e-learning.com</p>
                <p class="text-white">+212 661 23 45 67</p>
            </div>
        </div>
        <hr class="border-white opacity-25 my-4">
        <div class="text-center text-white">
            © <?php echo $current_year; ?> E-Learning. Tous droits réservés.
        </div>
    </div>
</footer>

<style>
.footer {
    background: linear-gradient(to right, #2c3e50, #3a506b);
    color: #ffffff;
}

.text-gold {
    color: #ffffff !important;
}

.border-gold {
    border-color: rgba(255, 255, 255, 0.2) !important;
}

.footer a:hover {
    color: #e9ecef !important;
    transition: color 0.3s ease;
}
</style> 
