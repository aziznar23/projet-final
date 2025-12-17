<?php
session_start();

// Si l'utilisateur est déjà connecté, rediriger selon son rôle
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: ../backoffice/admin.php');
        exit;
    } else {
        header('Location: /user/public/index.php');
        exit;
    }
}

include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/user.php');
include_once(__DIR__ . '/../../controller/UserController.php');

$userController = new UserController();
$message = '';

if (isset($_POST['submit'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = $userController->login($email, $password);

    if ($user) {
        // Démarrer une nouvelle session propre
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['user_nom'] = $user['nom'] ?? '';
        $_SESSION['user_prenom'] = $user['prenom'] ?? '';
        $_SESSION['user_email'] = $user['email'] ?? '';
        $_SESSION['user_avatar'] = $user['avatar'] ?? '/user/public/uploads/avatars/default-avatar.png';
        $_SESSION['user_role'] = $user['role'] ?? 'user';
     
        if ($user['role'] === 'admin') {
            header('Location: ../backoffice/admin.php');
            exit;
        }
        header('Location: /user/public/index.php');
        exit;
    } else {
        // Vérifier si le compte existe mais n'est pas activé
        if ($userController->emailExists($email) && !$userController->isAccountActivated($email)) {
            $message = "Votre compte n'est pas encore activé. Veuillez vérifier vos emails pour le lien d'activation.";
        } else {
            $message = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Electric Xtra</title>
    
    <!-- POLICES GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/user/public/css/templatemo-electric-xtra.css">
    
    <!-- face-api.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
    <style>
        /* Cache l'avatar et le nom dans la navbar sur la page login */
        .user-info {
            display: none !important;
        }
        
        /* Assure que les liens de connexion sont visibles */
        .nav-links .nav-link[href*="login"] {
            display: inline-block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        
        .nav-links .nav-link[href*="signup"] {
            display: inline-block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        
        /* Styles pour Google Login */
        .login-options {
            margin-top: 30px;
        }
        
        .separator {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
            color: #8a8fa3;
            font-size: 14px;
        }
        
        .separator::before,
        .separator::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .separator span {
            padding: 0 15px;
            background: var(--dark);
        }
        
        .google-login-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            background: white;
            color: #333;
            border: 1px solid #ddd;
            padding: 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-family: 'Rajdhani', sans-serif;
            font-size: 16px;
            transition: all 0.3s ease;
            width: 100%;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
        }
        
        .google-login-btn:hover {
            background: #f8f8f8;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            border-color: #ccc;
        }
        
        .google-login-btn:active {
            transform: translateY(0);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .google-icon {
            width: 20px;
            height: 20px;
        }
        
        .social-login-note {
            text-align: center;
            color: #8a8fa3;
            font-size: 12px;
            margin-top: 10px;
            padding: 0 10px;
        }
        
        /* Animation pour le bouton Google */
        @keyframes googlePulse {
            0% { box-shadow: 0 0 0 0 rgba(66, 133, 244, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(66, 133, 244, 0); }
            100% { box-shadow: 0 0 0 0 rgba(66, 133, 244, 0); }
        }
        
        .google-login-btn:hover {
            animation: googlePulse 1.5s infinite;
        }
        
        /* Styles responsifs */
        @media (max-width: 768px) {
            .google-login-btn {
                padding: 12px;
                font-size: 15px;
            }
            
            .separator {
                margin: 20px 0;
            }
        }
        
        /* Styles pour la section login */
        .login-container {
            max-width: 450px;
            margin: 0 auto;
        }
        
        .login-form {
            background: rgba(255, 255, 255, 0.05);
            padding: 30px;
            border-radius: 15px;
            border: 1px solid rgba(0, 178, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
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
            <ul class="nav-links" id="navLinks">
                <li><a href="/user/public/index.php" class="nav-link">Home</a></li>
                <li><a href="/user/public/index.php#features" class="nav-link">Features</a></li>
                <li><a href="/user/public/index.php#about" class="nav-link">About</a></li>
                <li><a href="/user/public/index.php#contact" class="nav-link">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Cache complètement le menu utilisateur sur la page login -->
                    <script>
                        // Rediriger si l'utilisateur est déjà connecté
                        window.location.href = "<?php echo ($_SESSION['user_role'] ?? 'user') === 'admin' ? '../backoffice/admin.php' : '/user/public/index.php'; ?>";
                    </script>
                <?php else: ?>
                    <li><a href="/user/view/frontoffice/login.php" class="nav-link active">Login</a></li>
                    <li><a href="/user/view/frontoffice/signup.php" class="nav-link">Sign Up</a></li>
                <?php endif; ?>
            </ul>
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Login Section -->
    <section class="login-hero">
        <div class="login-container">
            <h1 class="login-title">Connexion</h1>

            <?php if (!empty($message)): ?>
                <div class="error-message">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="login-form">
                <!-- Bouton Google (en premier) -->
                <a href="google-login.php" class="google-login-btn">
                    <svg class="google-icon" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Continuer avec Google
                </a>

                <!-- Bouton Face ID -->
                <button type="button" id="start-face-auth" class="google-login-btn" style="background: transparent; border: 1px solid #00B2FF; color: #00B2FF;">
                    <i class="fa fa-user-shield"></i> Se connecter avec Face ID
                </button>
                
                <!-- Container Face ID (Hidden by default) -->
                <div id="face-auth-container" style="display: none; margin-bottom: 20px; text-align: center;">
                    <div style="position: relative; width: 100%; max-width: 320px; height: 240px; margin: 0 auto; background: #000; border-radius: 8px; overflow: hidden;">
                        <video id="video" autoplay muted playsinline style="width: 100%; height: 100%; object-fit: cover;"></video>
                        <canvas id="overlay" style="position: absolute; top: 0; left: 0;"></canvas>
                    </div>
                    <p id="face-status" style="margin-top: 10px; font-size: 13px; color: #8a8fa3;">Initialisation...</p>
                </div>
                
                <div class="social-login-note">
                    <i class="fa fa-lock" style="margin-right: 5px;"></i>
                    Connexion sécurisée via Google ou Face ID
                </div>
                
                <div class="separator">
                    <span>Ou avec votre email</span>
                </div>

                <!-- Formulaire de connexion classique -->
                <form id="loginForm" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="text" name="email" id="email" 
                               placeholder="votre@email.com" 
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" name="password" id="password" 
                               placeholder="Votre mot de passe">
                    </div>
                    
                    <button type="submit" name="submit" class="login-btn">Se connecter</button>
                </form>

                <div class="signup-link">
                    <p>Pas encore inscrit ? <a href="signup.php">Créer un compte</a></p>
                    <p style="margin-top: 10px;"><a href="forgot-password.php">Mot de passe oublié ?</a></p>
                </div>
                
                <div id="errorMessage" class="error-message" style="display: none;"></div>
            </div>
            
            <!-- Informations supplémentaires -->
            <div class="login-info" style="margin-top: 20px; text-align: center; color: #8a8fa3; font-size: 13px;">
                <p>
                    <i class="fa fa-shield-alt" style="margin-right: 5px;"></i>
                    Votre sécurité est notre priorité. Toutes les connexions sont cryptées.
                </p>
            </div>
        </div>
    </section>

    <!-- Contrôle de saisie avec JS -->
    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            let email = document.getElementById('email').value.trim();
            let password = document.getElementById('password').value.trim();
            let errorMsg = '';

            if (email === '') {
                errorMsg = "L'email est requis.";
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errorMsg = "Format d'email invalide.";
            } else if (password === '') {
                errorMsg = "Le mot de passe est requis.";
            }

            if (errorMsg !== '') {
                e.preventDefault();
                document.getElementById('errorMessage').textContent = errorMsg;
                document.getElementById('errorMessage').style.display = 'block';
            } else {
                document.getElementById('errorMessage').style.display = 'none';
            }
        });
        
        // Vérification côté client si l'utilisateur est déjà connecté
        document.addEventListener('DOMContentLoaded', function() {
            // Cette vérification est un backup si PHP a raté la redirection
            <?php if (isset($_SESSION['user_id'])): ?>
                const userRole = "<?= $_SESSION['user_role'] ?? 'user' ?>";
                if (userRole === 'admin') {
                    window.location.href = "../backoffice/admin.php";
                } else {
                    window.location.href = "/user/public/index.php";
                }
            <?php endif; ?>
            
            // Animation pour les boutons
            const googleBtn = document.querySelector('.google-login-btn');
            if (googleBtn) {
                googleBtn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                
                googleBtn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            }
            
            // Effet de focus pour les inputs
            const inputs = document.querySelectorAll('input[type="text"], input[type="password"], input[type="email"]');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-2px)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
                });
            });
        });
        
        // Toggle password visibility (optionnel)
        const togglePassword = document.createElement('span');
        togglePassword.innerHTML = '👁️';
        togglePassword.style.cssText = 'position: absolute; right: 10px; top: 40px; cursor: pointer; opacity: 0.7;';
        togglePassword.addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.innerHTML = '👁️‍🗨️';
            } else {
                passwordInput.type = 'password';
                this.innerHTML = '👁️';
            }
        });
        
        const passwordGroup = document.querySelector('input[name="password"]').parentElement;
        passwordGroup.style.position = 'relative';
        passwordGroup.appendChild(togglePassword);
    </script>
    
    <!-- Script pour les particules -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialisation des particules
            const particlesContainer = document.getElementById('particles');
            if (particlesContainer) {
                for (let i = 0; i < 50; i++) {
                    const particle = document.createElement('div');
                    particle.className = 'particle';
                    particle.style.cssText = `
                        position: absolute;
                        width: ${Math.random() * 3 + 1}px;
                        height: ${Math.random() * 3 + 1}px;
                        background: rgba(0, 178, 255, ${Math.random() * 0.3 + 0.1});
                        border-radius: 50%;
                        left: ${Math.random() * 100}%;
                        top: ${Math.random() * 100}%;
                        animation: float ${Math.random() * 10 + 10}s linear infinite;
                    `;
                    particlesContainer.appendChild(particle);
                }
                
                // Ajouter l'animation CSS
                const style = document.createElement('style');
                style.textContent = `
                    @keyframes float {
                        0% {
                            transform: translateY(0) translateX(0);
                            opacity: 0;
                        }
                        10% {
                            opacity: 1;
                        }
                        90% {
                            opacity: 1;
                        }
                        100% {
                            transform: translateY(-100vh) translateX(${Math.random() * 100 - 50}px);
                            opacity: 0;
                        }
                    }
                `;
                document.head.appendChild(style);
            }
        });
    </script>
    <!-- Script pour Face ID -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
             const startFaceBtn = document.getElementById('start-face-auth');
             const faceContainer = document.getElementById('face-auth-container');
             const video = document.getElementById('video');
             const statusText = document.getElementById('face-status');
             
             let modelsLoaded = false;
             let isDetecting = false;

             async function loadModels() {
                statusText.textContent = "Chargement des modèles...";
                try {
                    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
                    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
                    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
                    modelsLoaded = true;
                    return true;
                } catch (err) {
                    console.error("Erreur modèles:", err);
                    statusText.textContent = "Erreur chargement IA.";
                    return false;
                }
             }

             if (startFaceBtn) {
                 startFaceBtn.addEventListener('click', async () => {
                     if (faceContainer.style.display === 'none') {
                         faceContainer.style.display = 'block';
                         startFaceBtn.innerHTML = '<i class="fa fa-times"></i> Annuler Face ID';
                         
                         if (!modelsLoaded) await loadModels();
                         
                         try {
                             const stream = await navigator.mediaDevices.getUserMedia({ video: {} });
                             video.srcObject = stream;
                             isDetecting = true;
                             statusText.textContent = "Recherche de visage...";
                             
                             video.addEventListener('play', () => {
                                const canvas = document.getElementById('overlay');
                                const displaySize = { width: video.clientWidth || 320, height: video.clientHeight || 240 };
                                faceapi.matchDimensions(canvas, displaySize);
                                
                                const intervalId = setInterval(async () => {
                                    if (!isDetecting) {
                                        clearInterval(intervalId);
                                        return;
                                    }

                                    const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
                                    
                                    if (detection) {
                                        // Visage trouvé ! Tenter la connexion
                                        statusText.textContent = "Visage détecté ! Vérification...";
                                        statusText.style.color = "#2ed573";
                                        
                                        // Arrêter la détection pour ne pas spammer
                                        isDetecting = false;
                                        
                                        // Envoyer au serveur
                                        const descriptor = Array.from(detection.descriptor);
                                        
                                        fetch('../../controller/login_face.php', {
                                            method: 'POST',
                                            headers: { 'Content-Type': 'application/json' },
                                            body: JSON.stringify({ descriptor: descriptor })
                                        })
                                        .then(res => res.json())
                                        .then(data => {
                                            if (data.success) {
                                                statusText.textContent = "✅ Authentification réussie ! Redirection...";
                                                setTimeout(() => { window.location.href = data.redirect; }, 1000);
                                            } else {
                                                statusText.textContent = "❌ " + (data.message || "Non reconnu");
                                                statusText.style.color = "#ff4757";
                                                // Relancer la détection après 2s si échec
                                                setTimeout(() => { isDetecting = true; statusText.textContent = "Recherche de visage..."; statusText.style.color = "#8a8fa3"; }, 2000);
                                            }
                                        })
                                        .catch(err => {
                                            console.error(err);
                                            statusText.textContent = "Erreur serveur.";
                                            isDetecting = true; 
                                        });
                                    }
                                }, 500);
                             });
                             
                         } catch (err) {
                             statusText.textContent = "Erreur caméra: " + err.message;
                         }
                     } else {
                         // Annuler
                         faceContainer.style.display = 'none';
                         startFaceBtn.innerHTML = '<i class="fa fa-user-shield"></i> Se connecter avec Face ID';
                         isDetecting = false;
                         if (video.srcObject) {
                             video.srcObject.getTracks().forEach(track => track.stop());
                             video.srcObject = null;
                         }
                     }
                 });
             }
        });
    </script>
</body>
</html>