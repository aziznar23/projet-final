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

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Valider le token
    if (!empty($token) && strlen($token) === 100) {
        if ($userController->activateAccount($token)) {
            $message = "✅ Votre compte a été activé avec succès ! Vous pouvez maintenant vous connecter.";
            $message_type = "success";
        } else {
            $message = "❌ Lien d'activation invalide, expiré ou compte déjà activé.";
            $message_type = "error";
        }
    } else {
        $message = "❌ Token d'activation invalide.";
        $message_type = "error";
    }
} else {
    $message = "❌ Aucun token d'activation fourni.";
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activation du compte - Electric Xtra</title>
    
    <!-- POLICES GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/user/public/css/templatemo-electric-xtra.css">
    
    <style>
        .activation-container {
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .activation-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 40px;
            border-radius: 15px;
            border: 1px solid #00B2FF;
            box-shadow: 0 0 30px rgba(0, 178, 255, 0.3);
            max-width: 500px;
            width: 100%;
        }
        .success-message {
            background: rgba(0, 255, 0, 0.1);
            border: 1px solid #00ff00;
            color: #00ff00;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .error-message {
            background: rgba(255, 0, 0, 0.1);
            border: 1px solid #ff0000;
            color: #ff0000;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .activation-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
    </style>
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

    <!-- Activation Section -->
    <section class="activation-container">
        <div class="activation-card">
            <div class="activation-icon">
                <?php if ($message_type == 'success'): ?>
                    ✅
                <?php else: ?>
                    ❌
                <?php endif; ?>
            </div>
            
            <h1 class="login-title">Activation du compte</h1>

            <div class="<?= $message_type == 'success' ? 'success-message' : 'error-message' ?>">
                <?= htmlspecialchars($message) ?>
            </div>

            <div style="margin-top: 30px;">
                <?php if ($message_type == 'success'): ?>
                    <a href="/user/view/frontoffice/login.php" class="login-btn" style="display: inline-block; margin: 10px;">
                        Se connecter
                    </a>
                <?php else: ?>
                    <a href="/user/view/frontoffice/signup.php" class="login-btn" style="display: inline-block; margin: 10px;">
                        Créer un compte
                    </a>
                    <a href="/user/view/frontoffice/login.php" class="login-btn" style="display: inline-block; margin: 10px; background: #666;">
                        Page de connexion
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($message_type == 'error'): ?>
                <div style="margin-top: 20px; font-size: 0.9rem; color: #888;">
                    <p>Si le problème persiste, contactez le support.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.activation-card');
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);
            
            <?php if ($message_type == 'success'): ?>
                setTimeout(() => {
                    window.location.href = '/user/view/frontoffice/login.php';
                }, 5000);
            <?php endif; ?>
        });
    </script>
</body>
</html>