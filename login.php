<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NS GROUP - Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style-login.css">
</head>
<body>

    <div class="login-container">
        <div class="login-box">
            <div class="brand-section">
              <a href="index.php" class="logo d-flex align-items-center me-auto">
                <div class="logo-img-wrapper">
                    <img src="assets/img/logo_nsgroup.png" alt="NS GROUP" class="login-logo">
                </div>
              </a>
              <p>L'excellence stratégique au service de l'Afrique</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert-container">
                    <div class="alert-chic error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span class="alert-message">
                            <?php 
                                if($_GET['error'] == 'password') echo "Mot de passe incorrect.";
                                elseif($_GET['error'] == 'notfound') echo "Utilisateur non trouvé.";
                                elseif($_GET['error'] == 'rejected') echo "Votre accès a été révoqué par l'administrateur.";
                                else echo "Une erreur est survenue.";
                            ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success']) || isset($_GET['message'])): ?>
                <div class="alert-container">
                    <?php if (isset($_GET['success']) && $_GET['success'] == 'pending'): ?>
                        <div class="alert-chic info" style="background: rgba(255, 94, 20, 0.1); color: #ff5e14; border: 1px solid rgba(255, 94, 20, 0.2);">
                            <i class="bi bi-hourglass-split"></i>
                            <span class="alert-message">Inscription réussie ! Votre accès Manager est en attente de validation.</span>
                        </div>
                    <?php elseif (isset($_GET['success']) || (isset($_GET['message']) && $_GET['message'] == 'registered')): ?>
                        <div class="alert-chic success">
                            <i class="bi bi-check-circle-fill"></i>
                            <span class="alert-message">Inscription réussie ! Connectez-vous.</span>
                        </div>
                    <?php elseif (isset($_GET['message']) && $_GET['message'] == 'logged_out'): ?>
                        <div class="alert-chic info" style="background: rgba(13, 202, 240, 0.1); color: #0dcaf0; border: 1px solid rgba(13, 202, 240, 0.2);">
                            <i class="bi bi-info-circle"></i>
                            <span>Déconnexion réussie. À bientôt !</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="backup/login.php" method="POST">
                <div class="input-group">
                    <label for="email">Email Professionnel</label>
                    <div class="field">
                        <i class="bi bi-envelope"></i>
                        <input type="email" name ="email" id="email" placeholder="nom@nsgroup.com" required>
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">Mot de passe</label>
                    <div class="field">
                        <i class="bi bi-lock"></i>
                        <input type="password" name="password" id="password" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" id="loginBtn">
                    <span class="btn-text">Se connecter</span>
                </button>
            </form>

            <div class="footer-links">
                <a href="#">Mot de passe oublié ?</a>
                <span>Pas encore de compte ? <a href="register.php">S'inscrire</a></span>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-container');
            
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = "opacity 0.6s ease, transform 0.6s ease";
                    alert.style.opacity = "0";
                    alert.style.transform = "translateY(-10px)";
                    
                    setTimeout(function() {
                        alert.remove();
                    }, 600);
                }, 5000); // Augmenté à 5s pour laisser le temps de lire le message manager
            });
        });
    </script>
</body>
</html>