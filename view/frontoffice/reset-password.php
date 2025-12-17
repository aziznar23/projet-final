<?php
session_start();

// Chemins absolus corrigés
$root_path = $_SERVER['DOCUMENT_ROOT'] . '/user';

// Inclure les fichiers avec les bons chemins
include_once($root_path . '/config/database.php');
include_once($root_path . '/model/User.php');
include_once($root_path . '/controller/UserController.php');

$userController = new UserController();
$message = '';
$message_type = 'error';
$token_valid = false;

// Vérifier le token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $token_valid = $userController->isResetTokenValid($token);
    
    if (!$token_valid) {
        $message = "❌ Lien de réinitialisation invalide ou expiré.";
    }
} else {
    $message = "❌ Aucun token de réinitialisation fourni.";
}

// Traitement du formulaire de réinitialisation
if (isset($_POST['submit']) && $token_valid) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password === $confirm_password) {
        if (strlen($new_password) >= 6) {
            if ($userController->resetPassword($token, $new_password)) {
                $message = "✅ Votre mot de passe a été réinitialisé avec succès !";
                $message_type = "success";
                $token_valid = false; // Le token est maintenant invalidé
            } else {
                $message = "❌ Erreur lors de la réinitialisation du mot de passe.";
            }
        } else {
            $message = "⚠️ Le mot de passe doit contenir au moins 6 caractères.";
        }
    } else {
        $message = "⚠️ Les mots de passe ne correspondent pas.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation mot de passe - Electric Xtra</title>
    
    <!-- POLICES GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/user/public/css/templatemo-electric-xtra.css">
</head>

<body class="tm-bg-dark">
    <!-- Background Elements -->
    <div class="grid-bg"></div>
    <div class="gradient-overlay"></div>
    <div class="scanlines"></div>
    
    <!-- Shapes -->
    <div class="shapes-container">
        <div class="shape shape-circle"></div>
        <div class="shape shape-triangle"></div>
        <div class="shape shape-square"></div>
    </div>
    
    <!-- Particles -->
    <div id="particles"></div>

    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="/user/public/index.php" class="logo-link">
                <svg class="logo-svg" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" style="stop-color:#FF5E00;stop-opacity:1" />
                            <stop offset="100%" style="stop-color:#00B2FF;stop-opacity:1" />
                        </linearGradient>
                    </defs>
                    <polygon points="20,2 38,14 38,26 20,38 2,26 2,14" fill="none" stroke="url(#logoGradient)" stroke-width="2"/>
                    <polygon points="20,8 32,16 32,24 20,32 8,24 8,16" fill="url(#logoGradient)" opacity="0.3"/>
                    <circle cx="20" cy="20" r="3" fill="url(#logoGradient)"/>
                </svg>
                <span class="logo-text">ELECTRIC XTRA</span>
            </a>
        </div>
    </nav>

    <!-- Reset Password Section -->
    <section class="login-hero">
        <div class="login-container">
            <h1 class="login-title">Nouveau mot de passe</h1>

            <?php if (!empty($message)): ?>
                <div class="<?= $message_type == 'success' ? 'success-message' : 'error-message' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valid): ?>
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input type="password" name="new_password" id="new_password" 
                               placeholder="Votre nouveau mot de passe" 
                               minlength="6" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <input type="password" name="confirm_password" id="confirm_password" 
                               placeholder="Confirmer le mot de passe" 
                               minlength="6" required>
                    </div>
                    
                    <button type="submit" name="submit" class="login-btn">Réinitialiser le mot de passe</button>
                </form>
            <?php elseif ($message_type != 'success'): ?>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="forgot-password.php" class="login-btn">Demander un nouveau lien</a>
                </div>
            <?php endif; ?>

            <?php if ($message_type == 'success'): ?>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="login.php" class="login-btn">Se connecter</a>
                </div>
            <?php else: ?>
                <div class="signup-link">
                    <p><a href="login.php">← Retour à la connexion</a></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Validation des mots de passe
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 6 caractères.');
                return;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return;
            }
        });
    </script>
</body>
</html>