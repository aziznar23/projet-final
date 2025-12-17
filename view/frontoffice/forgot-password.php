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
$message_type = '';

if (isset($_POST['submit'])) {
    $email = $_POST['email'] ?? '';
    
    if (!empty($email)) {
        if ($userController->requestPasswordReset($email)) {
            $message = "📧 Un email de réinitialisation a été envoyé à votre adresse. Vérifiez votre boîte de réception.";
            $message_type = "success";
        } else {
            $message = "❌ Aucun compte trouvé avec cet email ou compte non activé.";
            $message_type = "error";
        }
    } else {
        $message = "⚠️ Veuillez entrer votre adresse email.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - Electric Xtra</title>
    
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

    <!-- Forgot Password Section -->
    <section class="login-hero">
        <div class="login-container">
            <h1 class="login-title">Mot de passe oublié</h1>

            <?php if (!empty($message)): ?>
                <div class="<?= $message_type == 'success' ? 'success-message' : 'error-message' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" 
                           placeholder="votre@email.com" 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                           required>
                </div>
                
                <button type="submit" name="submit" class="login-btn">Envoyer le lien de réinitialisation</button>
            </form>

            <div class="signup-link">
                <p><a href="login.php">← Retour à la connexion</a></p>
            </div>
        </div>
    </section>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            if (email === '') {
                e.preventDefault();
                alert('Veuillez entrer votre adresse email.');
            }
        });
    </script>
</body>
</html>