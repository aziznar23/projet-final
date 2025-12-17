<?php
//include(__DIR__ . '/../../../config.php');
//include(__DIR__ . '/../../../model/Post.php');
include(__DIR__ . '/../../../controller/PostController.php');

$postController = new PostController();
$id = $_GET['post_id'] ?? 0;

// Vérifier si on vient du dashboard
$fromDashboard = isset($_GET['from']) && $_GET['from'] === 'dashboard';

if($_POST) {
    $post = new Post(
        $id,
        $_POST['title'],
        $_POST['content'],
        date('Y-m-d H:i:s')
    );
    
    if($postController->updatePost($id, $_POST['title'], $_POST['content'])) {
        // Rediriger vers le dashboard si on vient du dashboard
        if($fromDashboard) {
            header("Location: ../../BackOffice/dashboard.php");
        } else {
            header("Location: ../index.php");
        }
        exit;
    }
}

$post = $postController->getPostById($id);
if(!$post) {
    if($fromDashboard) {
        header("Location: ../../BackOffice/dashboard.php");
    } else {
        header("Location: ../index.php");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le Post - Festivo Forum</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Styles spécifiques pour la page de modification de post */
        .features {
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin-top: 20px;
        }
        
        .features-container {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .feature-content {
            width: 85%;
            max-width: 1000px;
            min-width: 850px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 94, 0, 0.2);
            border-radius: 15px;
            padding: 50px;
            backdrop-filter: blur(10px);
            box-shadow: 0 0 40px rgba(255, 94, 0, 0.1);
            animation: formAppear 0.8s ease-out;
            margin: 0 auto;
            position: relative;
            left: 5%;
        }
        
        @keyframes formAppear {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 40px;
            font-size: 2.5rem;
            background: linear-gradient(45deg, #FF5E00, #00B2FF);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-transform: uppercase;
        }
        
        .update-post-form h3 {
            text-align: center;
            margin-bottom: 40px;
            color: #FF5E00;
            font-size: 1.4rem;
            font-weight: 500;
            opacity: 0.9;
        }
        
        .form-group {
            margin-bottom: 30px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 12px;
            color: #FF5E00;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 1rem;
            letter-spacing: 1px;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 18px;
            background: rgba(255,255,255,0.05);
            border: 2px solid rgba(255,94,0,0.3);
            color: white;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            font-family: 'Rajdhani', sans-serif;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #FF5E00;
            box-shadow: 0 0 20px rgba(255, 94, 0, 0.3);
            background: rgba(255,255,255,0.08);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 200px;
        }
        
        .form-actions {
            display: flex;
            gap: 30px;
            justify-content: center;
            margin-top: 40px;
        }
        
        .cta-button {
            padding: 15px 40px;
            font-size: 1.1rem;
            min-width: 200px;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            border-radius: 5px;
            font-family: 'Orbitron', monospace;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }
        
        .cta-primary {
            background: linear-gradient(45deg, #FF5E00, #00B2FF);
            color: white;
            animation: pulse 2s infinite;
        }
        
        .cta-secondary {
            background: transparent;
            color: #FF5E00;
            border: 2px solid #FF5E00;
        }
        
        .cta-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 94, 0, 0.4);
        }
        
        .cta-secondary:hover {
            background: rgba(255, 94, 0, 0.1);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 94, 0, 0.2);
            border-color: #ffffff;
        }
        
        .error-message {
            color: #FF5E00;
            font-size: 0.9rem;
            margin-top: 8px;
            display: block;
        }
        
        .character-count {
            text-align: right;
            font-size: 0.9rem;
            color: #888;
            margin-top: 10px;
        }
        
        @keyframes pulse {
            0%, 100% { 
                transform: scale(1);
                box-shadow: 0 0 30px rgba(255, 94, 0, 0.5);
            }
            50% { 
                transform: scale(1.05);
                box-shadow: 0 0 40px rgba(255, 94, 0, 0.8);
            }
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .feature-content {
                width: 90%;
                padding: 45px 50px;
            }
            
            .section-title {
                font-size: 2.2rem;
            }
        }
        
        @media (max-width: 992px) {
            .feature-content {
                width: 95%;
                padding: 40px;
                left: 0;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .form-actions {
                flex-direction: column;
                align-items: center;
                gap: 20px;
            }
            
            .cta-button {
                width: 100%;
                max-width: 300px;
                min-width: unset;
            }
        }
        
        @media (max-width: 768px) {
            .features {
                padding: 30px 15px;
                margin-top: 10px;
            }
            
            .feature-content {
                padding: 30px 20px;
                width: 100%;
                left: 0;
                min-width: unset;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Grid Background -->
    <div class="grid-bg"></div>
    <div class="gradient-overlay"></div>
    <div class="scanlines"></div>

    <!-- Animated Shapes -->
    <div class="shapes-container">
        <div class="shape shape-circle"></div>
        <div class="shape shape-triangle"></div>
        <div class="shape shape-square"></div>
    </div>

    <!-- Floating Particles -->
    <div id="particles"></div>

    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="<?php echo $fromDashboard ? '../../BackOffice/dashboard.php' : '../index.php'; ?>" class="logo-link">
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
                <span class="logo-text">FESTIVO FORUM</span>
            </a>
            <ul class="nav-links" id="navLinks">
                <li><a href="<?php echo $fromDashboard ? '../../BackOffice/dashboard.php' : '../index.php'; ?>" class="nav-link"><?php echo $fromDashboard ? 'Dashboard' : 'Accueil'; ?></a></li>
                <li><a href="addPost.php" class="nav-link">Créer Post</a></li>
                <li><a href="searchPosts.php" class="nav-link">Rechercher</a></li>
            </ul>
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <section class="features">
        <div class="features-container">
            <div class="feature-content">
                <h2 class="section-title">Modifier le Post</h2>
                
                <div class="update-post-form">
                    <form method="POST" class="post-form" id="postForm">
                        <?php if($fromDashboard): ?>
                            <input type="hidden" name="from" value="dashboard">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="title">Titre</label>
                            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($post->getTitle()); ?>">
                            <div class="error-message" id="titleError"></div>
                        </div>

                        <div class="form-group">
                            <label for="content">Contenu</label>
                            <textarea id="content" name="content" rows="12"><?php echo htmlspecialchars($post->getContent()); ?></textarea>
                            <div class="error-message" id="contentError"></div>
                            <div class="character-count">
                                Caractères: <span id="charCount"><?php echo strlen($post->getContent()); ?></span>/10 minimum
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="cta-button cta-primary">
                                Modifier le post
                            </button>
                            <a href="<?php echo $fromDashboard ? '../../BackOffice/dashboard.php' : '../index.php'; ?>" class="cta-button cta-secondary">
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <script src="../assets/js/script.js"></script>
    <script>
        // Contrôle de saisie en temps réel pour la modification
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('postForm');
            const titleInput = document.getElementById('title');
            const contentInput = document.getElementById('content');
            const titleError = document.getElementById('titleError');
            const contentError = document.getElementById('contentError');
            const charCount = document.getElementById('charCount');

            // Initialiser le compteur de caractères avec la valeur actuelle
            const initialContent = contentInput.value;
            charCount.textContent = initialContent.length;
            updateCharCountColor(initialContent.length);

            // Compteur de caractères en temps réel
            contentInput.addEventListener('input', function() {
                const count = this.value.length;
                charCount.textContent = count;
                updateCharCountColor(count);
            });

            // Validation du titre
            titleInput.addEventListener('blur', function() {
                validateTitle();
            });

            // Validation du contenu
            contentInput.addEventListener('blur', function() {
                validateContent();
            });

            // Validation lors de la soumission
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const isTitleValid = validateTitle();
                const isContentValid = validateContent();
                
                if (isTitleValid && isContentValid) {
                    this.submit();
                } else {
                    // Effet visuel d'erreur
                    showErrorNotification();
                }
            });

            function updateCharCountColor(count) {
                if (count < 10) {
                    charCount.style.color = '#FF5E00';
                } else {
                    charCount.style.color = '#00B2FF';
                }
            }

            function validateTitle() {
                const title = titleInput.value.trim();
                if (title.length === 0) {
                    showError(titleError, 'Le titre est obligatoire');
                    titleInput.style.borderColor = '#FF5E00';
                    return false;
                } else if (title.length < 3) {
                    showError(titleError, 'Le titre doit contenir au moins 3 caractères');
                    titleInput.style.borderColor = '#FF5E00';
                    return false;
                } else if (title.length > 255) {
                    showError(titleError, 'Le titre ne peut pas dépasser 255 caractères');
                    titleInput.style.borderColor = '#FF5E00';
                    return false;
                } else {
                    hideError(titleError);
                    titleInput.style.borderColor = 'rgba(255,94,0,0.3)';
                    return true;
                }
            }

            function validateContent() {
                const content = contentInput.value.trim();
                if (content.length === 0) {
                    showError(contentError, 'Le contenu est obligatoire');
                    contentInput.style.borderColor = '#FF5E00';
                    return false;
                } else if (content.length < 10) {
                    showError(contentError, 'Le contenu doit contenir au moins 10 caractères');
                    contentInput.style.borderColor = '#FF5E00';
                    return false;
                } else {
                    hideError(contentError);
                    contentInput.style.borderColor = 'rgba(255,94,0,0.3)';
                    return true;
                }
            }

            function showError(errorElement, message) {
                errorElement.textContent = message;
                errorElement.style.display = 'block';
                
                // Animation d'erreur
                errorElement.style.animation = 'shake 0.5s ease-in-out';
                setTimeout(() => {
                    errorElement.style.animation = '';
                }, 500);
            }

            function hideError(errorElement) {
                errorElement.style.display = 'none';
            }

            function showErrorNotification() {
                // Créer une notification d'erreur stylisée
                const notification = document.createElement('div');
                notification.innerHTML = `
                    <div style="
                        position: fixed;
                        top: 100px;
                        right: 20px;
                        background: rgba(255, 94, 0, 0.9);
                        color: white;
                        padding: 15px 20px;
                        border-radius: 5px;
                        border: 1px solid #FF5E00;
                        box-shadow: 0 0 20px rgba(255, 94, 0, 0.5);
                        z-index: 10000;
                        font-family: 'Rajdhani', sans-serif;
                        animation: slideInRight 0.5s ease-out;
                    ">
                        <strong>❌ Erreur de validation</strong><br>
                        Veuillez corriger les erreurs dans le formulaire.
                    </div>
                `;
                
                document.body.appendChild(notification);
                
                // Supprimer la notification après 5 secondes
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.5s ease-in';
                    setTimeout(() => {
                        document.body.removeChild(notification);
                    }, 500);
                }, 5000);
            }

            // Ajouter les animations CSS
            const style = document.createElement('style');
            style.textContent = `
                @keyframes shake {
                    0%, 100% { transform: translateX(0); }
                    25% { transform: translateX(-5px); }
                    75% { transform: translateX(5px); }
                }
                
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
                
                .error-message {
                    transition: all 0.3s ease;
                }
                
                input:focus, textarea:focus {
                    border-color: #FF5E00 !important;
                    box-shadow: 0 0 10px rgba(255, 94, 0, 0.3) !important;
                    outline: none;
                }
            `;
            document.head.appendChild(style);

            // Validation en temps réel avec délai
            let validationTimeout;
            contentInput.addEventListener('input', function() {
                clearTimeout(validationTimeout);
                validationTimeout = setTimeout(() => {
                    validateContent();
                }, 1000);
            });

            titleInput.addEventListener('input', function() {
                clearTimeout(validationTimeout);
                validationTimeout = setTimeout(() => {
                    validateTitle();
                }, 1000);
            });

            // Validation initiale au chargement de la page
            validateTitle();
            validateContent();
        });
    </script>
</body>
</html>