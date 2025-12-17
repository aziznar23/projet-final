<?php
session_start();
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/User.php');
include_once(__DIR__ . '/../../controller/UserController.php');

$userController = new UserController();
$message = '';

// VOS CLÉS reCAPTCHA - À MODIFIER
$recaptcha_site_key = "6LfsjSYsAAAAAGseyv278fRMmFmAH_GWVA28tMQn"; 
$recaptcha_secret_key = "6LfsjSYsAAAAAOUj56eHHLZUZdpFfJN4T8m1p_dk"; 

if (isset($_POST['submit'])) {
    // VÉRIFICATION reCAPTCHA
    if (isset($_POST['g-recaptcha-response'])) {
        $recaptcha_response = $_POST['g-recaptcha-response'];
        $url = "https://www.google.com/recaptcha/api/siteverify";
        $data = [
            'secret' => $recaptcha_secret_key,
            'response' => $recaptcha_response,
            'remoteip' => $_SERVER['REMOTE_ADDR']
        ];
        
        $options = [
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/x-www-form-urlencoded',
                'content' => http_build_query($data)
            ]
        ];
        
        $context = stream_context_create($options);
        $verify = file_get_contents($url, false, $context);
        $captcha_success = json_decode($verify);
        
        if (!$captcha_success->success) {
            $message = "❌ Veuillez vérifier que vous n'êtes pas un robot.";
        } else {
            // Si reCAPTCHA valide, continuer avec l'inscription
            $nom = $_POST['nom'] ?? '';
            $prenom = $_POST['prenom'] ?? '';
            $email = $_POST['email'] ?? '';
            $telephone = $_POST['telephone'] ?? '';
            $statut = $_POST['statut'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($password !== $confirm_password) {
                $message = "Les mots de passe ne correspondent pas.";
            } else {
                $user = new User($nom, $email, $password, 'user', $prenom, $telephone, $statut);
                $face_descriptor = $_POST['face_descriptor'] ?? null;

                if ($userController->addUser($user, $face_descriptor)) {
                    $message = "✅ Inscription réussie ! Un email d'activation a été envoyé à votre adresse.";
                } else {
                    $message = "❌ Erreur : cet email existe peut-être déjà.";
                }
            }
        }
    } else {
        $message = "❌ Veuillez compléter le reCAPTCHA.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Electric Xtra</title>
    
    <!-- POLICES GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/user/public/css/templatemo-electric-xtra.css">
    
    <!-- face-api.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
    
    <!-- reCAPTCHA -->
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    
    <style>
        .recaptcha-container {
            margin: 20px 0;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid rgba(0, 178, 255, 0.2);
            text-align: center;
        }
        
        .recaptcha-note {
            font-size: 12px;
            color: #8a8fa3;
            margin-top: 8px;
            text-align: center;
        }
        
        .recaptcha-note i {
            color: #00B2FF;
            margin-right: 5px;
        }
        
        .g-recaptcha {
            display: inline-block;
        }
        
        @media (max-width: 768px) {
            .g-recaptcha {
                transform: scale(0.85);
                transform-origin: left;
            }
        }
        
        /* Nouveaux styles pour la validation des mots de passe */
        .password-strength {
            margin-top: 5px;
            font-size: 13px;
            padding: 8px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .strength-very-weak {
            background: rgba(255, 71, 87, 0.1);
            color: #ff4757;
            border: 1px solid rgba(255, 71, 87, 0.3);
        }

        .strength-weak {
            background: rgba(255, 107, 0, 0.1);
            color: #ff6b00;
            border: 1px solid rgba(255, 107, 0, 0.3);
        }

        .strength-medium {
            background: rgba(255, 165, 0, 0.1);
            color: #ffa500;
            border: 1px solid rgba(255, 165, 0, 0.3);
        }

        .strength-strong {
            background: rgba(46, 213, 115, 0.1);
            color: #2ed573;
            border: 1px solid rgba(46, 213, 115, 0.3);
        }

        .strength-very-strong {
            background: rgba(0, 184, 148, 0.1);
            color: #00b894;
            border: 1px solid rgba(0, 184, 148, 0.3);
        }

        .password-requirements {
            margin: 10px 0;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px solid rgba(0, 178, 255, 0.2);
        }

        .requirement-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .requirement-list li {
            margin: 6px 0;
            font-size: 13px;
            display: flex;
            align-items: center;
        }

        .requirement-list li i {
            margin-right: 8px;
            font-size: 14px;
        }

        .requirement-met {
            color: #2ed573;
        }

        .requirement-not-met {
            color: #ff4757;
        }

        .password-suggestion {
            margin-top: 10px;
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            border: 1px dashed rgba(0, 178, 255, 0.5);
            animation: pulse 2s infinite;
        }

        .suggestion-title {
            font-weight: bold;
            color: #00B2FF;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .suggestion-password {
            font-family: monospace;
            padding: 8px 12px;
            background: rgba(0, 178, 255, 0.1);
            border-radius: 4px;
            margin: 8px 0;
            display: inline-block;
            color: #00B2FF;
            font-weight: bold;
        }

        .copy-suggestion {
            background: rgba(0, 178, 255, 0.2);
            border: 1px solid rgba(0, 178, 255, 0.5);
            color: #00B2FF;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 8px;
        }

        .copy-suggestion:hover {
            background: rgba(0, 178, 255, 0.3);
        }

        .copy-suggestion.copied {
            background: rgba(46, 213, 115, 0.2);
            border-color: #2ed573;
            color: #2ed573;
        }
        
        .password-toggle {
            position: absolute;
            right: 10px;
            top: 35px;
            background: none;
            border: none;
            color: #8a8fa3;
            cursor: pointer;
            font-size: 14px;
        }
        
        .form-group {
            position: relative;
        }

        @keyframes pulse {
            0% { border-color: rgba(0, 178, 255, 0.5); }
            50% { border-color: rgba(0, 178, 255, 0.8); }
            100% { border-color: rgba(0, 178, 255, 0.5); }
        }
        
        /* Style pour les champs de mot de passe avec icône */
        .password-field-container {
            position: relative;
        }
        
        .password-field-container input {
            padding-right: 40px;
        }
        
        .toggle-password-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #8a8fa3;
            cursor: pointer;
            font-size: 14px;
            padding: 5px;
        }
        
        .toggle-password-btn:hover {
            color: #00B2FF;
        }
        
        .password-info {
            font-size: 12px;
            color: #8a8fa3;
            margin-top: 5px;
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
                    <li class="user-menu">
                        <div class="user-info">
                            <img src="<?= !empty($_SESSION['user_avatar']) ? htmlspecialchars($_SESSION['user_avatar']) : '/user/public/uploads/avatars/default-avatar.png' ?>" alt="Avatar" class="nav-avatar">
                            <span><?= htmlspecialchars(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')) ?></span>
                        </div>
                        <a href="/user/view/frontoffice/logout.php" class="logout-btn">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="/user/view/frontoffice/login.php" class="nav-link">Login</a></li>
                    <li><a href="/user/view/frontoffice/signup.php" class="nav-link active">Sign Up</a></li>
                <?php endif; ?>
            </ul>
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Sign Up Section -->
    <section class="login-hero">
        <div class="login-container">
            <h1 class="login-title">Rejoignez-nous</h1>

            <?php if (!empty($message)): ?>
                <div class="<?= strpos($message, '✅') !== false ? 'success-message' : 'error-message' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form id="signupForm" method="POST" class="login-form">
                <!-- Ligne pour Nom et Prénom -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom</label>
                        <input type="text" name="nom" id="nom" 
                               placeholder="Votre nom" 
                               value="<?= isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : '' ?>"
                               >
                    </div>

                    <div class="form-group">
                        <label for="prenom">Prénom</label>
                        <input type="text" name="prenom" id="prenom" 
                               placeholder="Votre prénom" 
                               value="<?= isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : '' ?>"
                               >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" 
                           placeholder="votre@email.com" 
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                           >
                </div>

                <!-- Ligne pour Téléphone et Statut -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" name="telephone" id="telephone" 
                               placeholder="Votre numéro" 
                               value="<?= isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : '' ?>"
                               >
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut</label>
                        <select name="statut" id="statut" >
                            <option value="">Choisissez...</option>
                            <option value="prof" <?= (isset($_POST['statut']) && $_POST['statut'] == 'prof') ? 'selected' : '' ?>>Prof</option>
                            <option value="etudiant" <?= (isset($_POST['statut']) && $_POST['statut'] == 'etudiant') ? 'selected' : '' ?>>Étudiant</option>
                            <option value="developpeur" <?= (isset($_POST['statut']) && $_POST['statut'] == 'developpeur') ? 'selected' : '' ?>>Développeur</option>
                            <option value="autres" <?= (isset($_POST['statut']) && $_POST['statut'] == 'autres') ? 'selected' : '' ?>>Autres</option>
                        </select>
                    </div>
                </div>
                
                <!-- Ligne pour les mots de passe -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <div class="password-field-container">
                            <input type="password" name="password" id="password" 
                                   placeholder="Votre mot de passe"
                                   minlength="6"
                                   >
                            <button type="button" class="toggle-password-btn" onclick="togglePasswordVisibility('password')">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <!-- Indicateur de force du mot de passe -->
                        <div id="passwordStrength" class="password-strength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmation</label>
                        <div class="password-field-container">
                            <input type="password" name="confirm_password" id="confirm_password" 
                                   placeholder="Confirmer le mot de passe"
                                   minlength="6"
                                   >
                            <button type="button" class="toggle-password-btn" onclick="togglePasswordVisibility('confirm_password')">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Exigences du mot de passe -->
                <div class="password-requirements">
                    <h4 style="margin-top: 0; color: #00B2FF; font-size: 14px;">Exigences du mot de passe :</h4>
                    <ul class="requirement-list" id="requirementList">
                        <li id="reqLength"><i class="fa fa-circle"></i> Au moins 8 caractères</li>
                        <li id="reqLowercase"><i class="fa fa-circle"></i> Au moins une lettre minuscule</li>
                        <li id="reqUppercase"><i class="fa fa-circle"></i> Au moins une lettre majuscule</li>
                        <li id="reqNumber"><i class="fa fa-circle"></i> Au moins un chiffre</li>
                        <li id="reqSpecial"><i class="fa fa-circle"></i> Au moins un caractère spécial</li>
                        <li id="reqNoCommon"><i class="fa fa-circle"></i> Pas de mots courants</li>
                    </ul>
                </div>
                
                <!-- Suggestion de mot de passe fort (apparaît seulement si mot de passe faible) -->
                <div id="passwordSuggestion" class="password-suggestion" style="display: none;">
                    <div class="suggestion-title">💡 Suggestion de mot de passe fort :</div>
                    <div class="suggestion-password" id="suggestedPassword"></div>
                    <button type="button" class="copy-suggestion" onclick="useSuggestedPassword()">
                        <i class="fa fa-copy"></i> Utiliser ce mot de passe
                    </button>
                </div>

                <!-- Face ID Section -->
                <div class="form-group" style="margin-top: 20px; text-align: center;">
                    <label style="display: block; margin-bottom: 10px; color: #00B2FF;">Face ID (Optionnel)</label>
                    
                    <div id="face-container">
                        <video id="video" autoplay muted playsinline></video>
                        <canvas id="overlay"></canvas>
                        <div id="face-placeholder">
                            <i class="fa fa-user-shield" style="font-size: 3em; color: #00B2FF; margin-bottom: 10px;"></i>
                            <p>Activez la caméra pour configurer Face ID</p>
                        </div>
                    </div>
                    
                    <button type="button" id="start-camera-btn" class="login-btn" style="background: transparent; border: 1px solid #00B2FF; margin-top: 10px;">
                        <i class="fa fa-camera"></i> Activer Face ID
                    </button>
                    <button type="button" id="capture-btn" class="login-btn" style="display: none; background: #2ed573; border-color: #2ed573; margin-top: 10px;">
                        <i class="fa fa-check-circle"></i> Capturer mon visage
                    </button>
                    <p id="face-status" style="font-size: 12px; margin-top: 5px; color: #8a8fa3;"></p>
                    <input type="hidden" name="face_descriptor" id="face_descriptor">
                </div>

                <style>
                    #face-container {
                        position: relative;
                        width: 100%;
                        max-width: 320px;
                        height: 240px;
                        margin: 0 auto;
                        background: rgba(0, 0, 0, 0.2);
                        border-radius: 8px;
                        overflow: hidden;
                        border: 1px dashed rgba(0, 178, 255, 0.3);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }
                    #video {
                        position: absolute;
                        width: 100%;
                        height: 100%;
                        object-fit: cover;
                        display: none;
                    }
                    #overlay {
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                    }
                    #face-placeholder {
                        text-align: center;
                        color: #8a8fa3;
                        font-size: 13px;
                    }
                </style>
                
                <!-- reCAPTCHA -->
                <div class="recaptcha-container">
                    <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($recaptcha_site_key) ?>"></div>
                    <div class="recaptcha-note">
                        <i class="fa fa-shield-alt"></i>
                        Cette vérification nous aide à lutter contre les robots
                    </div>
                </div>
                
                <button type="submit" name="submit" class="login-btn">
                    <i class="fa fa-user-plus"></i> Créer mon compte
                </button>
            </form>

            <div class="signup-link">
                <p>Déjà inscrit ? <a href="login.php">Se connecter</a></p>
                <p style="margin-top: 10px;">
                   
                </p>
            </div>
            
            <div id="errorMessage" class="error-message" style="display: none;"></div>
        </div>
    </section>

    <!-- Contrôle de saisie avec JS -->
    <script>
        // Configuration des exigences de mot de passe
        const passwordRequirements = {
            minLength: 8,
            requireLowercase: true,
            requireUppercase: true,
            requireNumbers: true,
            requireSpecialChars: true,
            blacklistedWords: ['password', '123456', 'qwerty', 'azerty', 'admin', 'user', 'test']
        };

        // Générer un mot de passe fort
        function generateStrongPassword() {
            const lowercase = 'abcdefghijklmnopqrstuvwxyz';
            const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            const numbers = '0123456789';
            const special = '!@#$%^&*()_+-=[]{}|;:,.<>?';
            
            let password = '';
            
            // Assurer au moins un de chaque type
            password += lowercase[Math.floor(Math.random() * lowercase.length)];
            password += uppercase[Math.floor(Math.random() * uppercase.length)];
            password += numbers[Math.floor(Math.random() * numbers.length)];
            password += special[Math.floor(Math.random() * special.length)];
            
            // Compléter avec des caractères aléatoires
            const allChars = lowercase + uppercase + numbers + special;
            for (let i = 0; i < 8; i++) {
                password += allChars[Math.floor(Math.random() * allChars.length)];
            }
            
            // Mélanger le mot de passe
            password = password.split('').sort(() => Math.random() - 0.5).join('');
            
            return password;
        }

        // Analyser la force du mot de passe
        function analyzePasswordStrength(password) {
            if (!password || password.length === 0) {
                return { score: 0, strength: 'Aucun' };
            }
            
            let score = 0;
            
            // Longueur
            if (password.length >= 8) score += 1;
            if (password.length >= 12) score += 1;
            if (password.length >= 16) score += 1;
            
            // Diversité des caractères
            if (/[a-z]/.test(password)) score += 1; // minuscule
            if (/[A-Z]/.test(password)) score += 1; // majuscule
            if (/[0-9]/.test(password)) score += 1; // chiffre
            if (/[^A-Za-z0-9]/.test(password)) score += 1; // spécial
            
            // Complexité
            const uniqueChars = new Set(password).size;
            if (uniqueChars >= 8) score += 1;
            if (uniqueChars >= 12) score += 1;
            
            // Vérifier les mots courants
            const hasCommonWord = passwordRequirements.blacklistedWords.some(word => 
                password.toLowerCase().includes(word.toLowerCase())
            );
            if (!hasCommonWord) score += 1;
            
            // Éviter les séquences
            const hasSequence = /(123|234|345|456|567|678|789|987|876|765|654|543|432|321)/.test(password) ||
                               /(qwer|wert|erty|rtyu|tyui|yuio|uiop|asdf|sdfg|dfgh|fghj|ghjk|hjkl|zxcv|xcvb|cvbn|vbnm)/.test(password.toLowerCase());
            if (!hasSequence) score += 1;
            
            // Déterminer la force
            let strength = 'Très faible';
            if (score >= 2) strength = 'Faible';
            if (score >= 4) strength = 'Moyen';
            if (score >= 6) strength = 'Fort';
            if (score >= 8) strength = 'Très fort';
            
            return { score, strength };
        }

        // Mettre à jour l'affichage des exigences
        function updateRequirements(password) {
            if (!password || password.length === 0) {
                // Réinitialiser tous à non satisfait
                document.querySelectorAll('.requirement-list li i').forEach(icon => {
                    icon.className = 'fa fa-circle requirement-not-met';
                    icon.style.color = '#ff4757';
                });
                return {
                    reqLength: false,
                    reqLowercase: false,
                    reqUppercase: false,
                    reqNumber: false,
                    reqSpecial: false,
                    reqNoCommon: false
                };
            }
            
            const requirements = {
                reqLength: password.length >= passwordRequirements.minLength,
                reqLowercase: /[a-z]/.test(password),
                reqUppercase: /[A-Z]/.test(password),
                reqNumber: /[0-9]/.test(password),
                reqSpecial: /[^A-Za-z0-9]/.test(password),
                reqNoCommon: !passwordRequirements.blacklistedWords.some(word => 
                    password.toLowerCase().includes(word.toLowerCase())
                )
            };
            
            // Mettre à jour l'affichage
            Object.keys(requirements).forEach(reqId => {
                const element = document.getElementById(reqId);
                if (element) {
                    const icon = element.querySelector('i');
                    if (requirements[reqId]) {
                        icon.className = 'fa fa-check-circle requirement-met';
                        icon.style.color = '#2ed573';
                    } else {
                        icon.className = 'fa fa-times-circle requirement-not-met';
                        icon.style.color = '#ff4757';
                    }
                }
            });
            
            return requirements;
        }

        // Mettre à jour l'indicateur de force
        function updatePasswordStrength(password) {
            const strengthDiv = document.getElementById('passwordStrength');
            const suggestionDiv = document.getElementById('passwordSuggestion');
            
            if (!password || password.length === 0) {
                // Champ vide : cacher l'indicateur et la suggestion
                strengthDiv.textContent = '';
                strengthDiv.className = 'password-strength';
                suggestionDiv.style.display = 'none';
                return;
            }
            
            const analysis = analyzePasswordStrength(password);
            const requirements = updateRequirements(password);
            
            // Afficher la force
            strengthDiv.textContent = `Force : ${analysis.strength}`;
            strengthDiv.className = `password-strength strength-${analysis.strength.toLowerCase().replace(/ /g, '-')}`;
            
            // Afficher la suggestion seulement si le mot de passe est faible (score < 4)
            if (analysis.score < 4 && password.length > 0) {
                const suggestedPassword = generateStrongPassword();
                document.getElementById('suggestedPassword').textContent = suggestedPassword;
                suggestionDiv.style.display = 'block';
            } else {
                suggestionDiv.style.display = 'none';
            }
            
            return analysis;
        }

        // Utiliser le mot de passe suggéré
        function useSuggestedPassword() {
            const suggestedPassword = document.getElementById('suggestedPassword').textContent;
            const passwordField = document.getElementById('password');
            const confirmField = document.getElementById('confirm_password');
            
            passwordField.value = suggestedPassword;
            confirmField.value = suggestedPassword;
            
            // Mettre à jour l'affichage
            updatePasswordStrength(suggestedPassword);
            
            // Feedback visuel
            const copyBtn = document.querySelector('.copy-suggestion');
            copyBtn.innerHTML = '<i class="fa fa-check"></i> Mot de passe copié !';
            copyBtn.className = 'copy-suggestion copied';
            
            setTimeout(() => {
                copyBtn.innerHTML = '<i class="fa fa-copy"></i> Utiliser ce mot de passe';
                copyBtn.className = 'copy-suggestion';
            }, 2000);
        }

        // Basculer la visibilité du mot de passe
        function togglePasswordVisibility(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            
            // Changer l'icône
            const icon = passwordField.parentElement.querySelector('.toggle-password-btn i');
            if (type === 'text') {
                icon.className = 'fa fa-eye-slash';
            } else {
                icon.className = 'fa fa-eye';
            }
        }

        // Validation en temps réel
        document.getElementById('password').addEventListener('input', function(e) {
            const password = e.target.value;
            updatePasswordStrength(password);
        });

        // Validation lors de la soumission
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            let nom = document.getElementById('nom').value.trim();
            let prenom = document.getElementById('prenom').value.trim();
            let email = document.getElementById('email').value.trim();
            let telephone = document.getElementById('telephone').value.trim();
            let statut = document.getElementById('statut').value;
            let password = document.getElementById('password').value.trim();
            let confirm_password = document.getElementById('confirm_password').value.trim();
            let recaptcha = document.querySelector('.g-recaptcha-response');
            let errorMsg = '';

            // Validation des champs
            if (nom === '') {
                errorMsg = "Le nom est requis.";
            } else if (prenom === '') {
                errorMsg = "Le prénom est requis.";
            } else if (email === '') {
                errorMsg = "L'email est requis.";
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                errorMsg = "Format d'email invalide.";
            } else if (telephone === '') {
                errorMsg = "Le numéro de téléphone est requis.";
            } else if (!/^[0-9+\-\s()]{10,}$/.test(telephone)) {
                errorMsg = "Format de téléphone invalide (au moins 10 chiffres).";
            } else if (statut === '') {
                errorMsg = "Veuillez sélectionner votre statut.";
            } else if (password === '') {
                errorMsg = "Le mot de passe est requis.";
            } else if (password.length < 6) {
                errorMsg = "Le mot de passe doit contenir au moins 6 caractères.";
            } else if (confirm_password === '') {
                errorMsg = "La confirmation du mot de passe est requise.";
            } else if (password !== confirm_password) {
                errorMsg = "Les mots de passe ne correspondent pas.";
            } else if (!grecaptcha.getResponse()) {
                errorMsg = "Veuillez vérifier que vous n'êtes pas un robot.";
            }
            
            // Validation avancée du mot de passe (optionnelle, peut être supprimée)
            const analysis = analyzePasswordStrength(password);
            if (analysis.score < 2 && password.length > 0) {
                errorMsg = "Votre mot de passe est trop faible. Un mot de passe fort vous a été suggéré.";
            }

            if (errorMsg !== '') {
                e.preventDefault();
                document.getElementById('errorMessage').textContent = errorMsg;
                document.getElementById('errorMessage').style.display = 'block';
                document.getElementById('errorMessage').scrollIntoView({ behavior: 'smooth' });
                
                // Focus sur le champ problématique
                if (errorMsg.includes('mot de passe')) {
                    document.getElementById('password').focus();
                }
            } else {
                document.getElementById('errorMessage').style.display = 'none';
            }
        });
        
        // Validation en temps réel pour la confirmation
        document.getElementById('confirm_password').addEventListener('input', function() {
            let password = document.getElementById('password').value;
            let confirm = this.value;
            
            if (confirm !== '') {
                if (password !== confirm) {
                    this.style.borderColor = '#ff4757';
                    this.style.boxShadow = '0 0 0 2px rgba(255, 71, 87, 0.2)';
                    document.getElementById('password').style.borderColor = '#ff4757';
                    document.getElementById('password').style.boxShadow = '0 0 0 2px rgba(255, 71, 87, 0.2)';
                } else {
                    this.style.borderColor = '#2ed573';
                    this.style.boxShadow = '0 0 0 2px rgba(46, 213, 115, 0.2)';
                    document.getElementById('password').style.borderColor = '#2ed573';
                    document.getElementById('password').style.boxShadow = '0 0 0 2px rgba(46, 213, 115, 0.2)';
                }
            } else {
                this.style.borderColor = '';
                this.style.boxShadow = '';
                document.getElementById('password').style.borderColor = '';
                document.getElementById('password').style.boxShadow = '';
            }
        });
        
        // Reset border on focus
        const inputs = document.querySelectorAll('input, select');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            });
        });
        
        // Initialiser les icônes des exigences
        document.querySelectorAll('.requirement-list li i').forEach(icon => {
            icon.className = 'fa fa-circle requirement-not-met';
            icon.style.color = '#ff4757';
        });

        // --- Face ID Logic ---
        const video = document.getElementById('video');
        const overlay = document.getElementById('overlay');
        const startBtn = document.getElementById('start-camera-btn');
        const captureBtn = document.getElementById('capture-btn');
        const statusText = document.getElementById('face-status');
        const faceInput = document.getElementById('face_descriptor');
        const container = document.getElementById('face-container');
        const placeholder = document.getElementById('face-placeholder');

        let modelsLoaded = false;
        let stream = null;

        async function loadModels() {
            statusText.textContent = "Chargement des modèles IA...";
            try {
                // Charger les modèles depuis un CDN fiable
                const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
                await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
                await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
                modelsLoaded = true;
                statusText.textContent = "Modèles chargés. Prêt.";
                return true;
            } catch (err) {
                console.error("Erreur chargement modèles:", err);
                statusText.textContent = "Erreur de chargement de l'IA.";
                statusText.style.color = "#ff4757";
                return false;
            }
        }

        startBtn.addEventListener('click', async () => {
             if (!modelsLoaded) {
                 const loaded = await loadModels();
                 if (!loaded) return;
             }

             try {
                 stream = await navigator.mediaDevices.getUserMedia({ video: {} });
                 video.srcObject = stream;
                 video.style.display = 'block';
                 placeholder.style.display = 'none';
                 startBtn.style.display = 'none';
                 captureBtn.style.display = 'inline-block';
                 
                 // Démarrer la détection
                 video.addEventListener('play', () => {
                     const canvas = faceapi.createCanvasFromMedia(video);
                     // Ajuster la taille du canvas au conteneur (320x240) ou à la vidéo réelle
                     const displaySize = { width: video.clientWidth || 320, height: video.clientHeight || 240 };
                     faceapi.matchDimensions(overlay, displaySize);

                     setInterval(async () => {
                         if (video.paused || video.ended) return;
                         
                         const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptors();
                         const resizedDetections = faceapi.resizeResults(detections, displaySize);
                         
                         const context = overlay.getContext('2d');
                         context.clearRect(0, 0, overlay.width, overlay.height);
                         faceapi.draw.drawDetections(overlay, resizedDetections);
                         
                         if (detections.length > 0) {
                             statusText.textContent = "Visage détecté !";
                             statusText.style.color = "#2ed573";
                             captureBtn.disabled = false;
                         } else {
                             statusText.textContent = "Aucun visage détecté...";
                             statusText.style.color = "#ffa500";
                             captureBtn.disabled = true;
                         }
                     }, 200);
                 });
             } catch (err) {
                 console.error("Erreur caméra:", err);
                 statusText.textContent = "Impossible d'accéder à la caméra.";
             }
        });

        captureBtn.addEventListener('click', async () => {
            if (!video.srcObject) return;
            
            statusText.textContent = "Capture en cours...";
            
            // Faire une détection unique précise
            const detection = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks().withFaceDescriptor();
            
            if (detection) {
                // Convertir le descripteur (Float32Array) en tableau normal puis en JSON
                const descriptorArray = Array.from(detection.descriptor);
                faceInput.value = JSON.stringify(descriptorArray);
                
                statusText.textContent = "✅ Visage capturé avec succès !";
                statusText.style.color = "#2ed573";
                container.style.border = "2px solid #2ed573";
                
                // optionnel : arrêter la caméra
                // stream.getTracks().forEach(track => track.stop());
            } else {
                statusText.textContent = "❌ Capture échouée. Réessayez.";
                statusText.style.color = "#ff4757";
            }
        });
    </script>
</body>
</html>