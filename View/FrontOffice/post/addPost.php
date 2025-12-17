<?php
if($_POST && isset($_POST['title']) && isset($_POST['content'])) {
    include(__DIR__ . '/../../../model/Post.php');
    include(__DIR__ . '/../../../controller/PostController.php');

    // Créer un nouveau Post et utiliser les setters
    $post = new Post();
    $post->setTitle(trim($_POST['title']));
$post->setContent(trim($_POST['content']));
$post->setImageUrl(isset($_POST['image_url']) ? trim($_POST['image_url']) : null);
    $post->setCreatedAt(date('Y-m-d H:i:s'));
    
    $postController = new PostController();
    if($postController->addPost($post)) {
        header("Location: ../index.php");
        exit;
    } else {
        // En cas d'erreur, afficher un message
        $error_message = "Erreur lors de la création du post. Veuillez réessayer.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Post - Festivo Forum</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <!-- Chatbot Styles -->
    <link href="../assets/css/chatbot.css" rel="stylesheet">
    <style>
        /* Styles spécifiques pour la page d'ajout de post */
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
        
        .create-post-form h3 {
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
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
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
            display: none;
        }
        
        .character-count {
            text-align: right;
            font-size: 0.8rem;
            color: #888;
            margin-top: 8px;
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
        
        /* Styles pour les suggestions AI */
        .ai-suggestions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .ai-suggestion-btn {
            padding: 8px 16px;
            background: rgba(0, 178, 255, 0.1);
            border: 1px solid rgba(0, 178, 255, 0.3);
            color: #00B2FF;
            border-radius: 20px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Rajdhani', sans-serif;
        }
        
        .ai-suggestion-btn:hover {
            background: rgba(0, 178, 255, 0.2);
            transform: translateY(-2px);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .feature-content {
                width: 95%;
                min-width: unset;
                padding: 40px;
                left: 0;
            }
            
            .form-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .cta-button {
                width: 100%;
                max-width: 300px;
            }
            
            .section-title {
                font-size: 2rem;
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
            }
            
            .section-title {
                font-size: 1.8rem;
            }
            
            .form-actions {
                gap: 15px;
            }
            
            .cta-button {
                padding: 12px 30px;
                min-width: 180px;
                font-size: 1rem;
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
            <a href="../index.php" class="logo-link">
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
                <li><a href="../index.php" class="nav-link">Accueil</a></li>
                <li><a href="addPost.php" class="nav-link active">Créer Post</a></li>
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
                <h2 class="section-title">Créer un Post</h2>
                
                <div class="create-post-form">
                    <h3>Partagez vos idées avec la communauté</h3>
                    
                    <?php if(isset($error_message)): ?>
                        <div style="background: rgba(220, 53, 69, 0.2); border: 1px solid #dc3545; color: #dc3545; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                            <strong>❌ Erreur:</strong> <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="post-form" id="postForm">
                        <div class="form-group">
                            <label for="title">Titre</label>
                            <input type="text" id="title" name="title" placeholder="Entrez un titre accrocheur...">
                            <div class="error-message" id="titleError"></div>
                            
                            <!-- Image choisie (stockée en base, pas dans le contenu) -->
                            <input type="hidden" id="image_url" name="image_url">
                            <div id="selectedImagePreview" style="margin-top:12px; display:none;">
                                <span style="color:#ccc; font-size:0.9rem;">Image sélectionnée :</span>
                                <img id="selectedImage" src="" alt="" style="display:block; margin-top:6px; max-width:60%; max-height:220px; border-radius:10px; border:1px solid rgba(255,94,0,0.4); box-shadow:0 4px 12px rgba(0,0,0,0.35);">
                            </div>
                            
                            <!-- Suggestions AI pour le titre -->
                            <div class="ai-suggestions" id="titleSuggestions">
                                <button type="button" class="ai-suggestion-btn" onclick="suggestTitle('technologie')">
                                    💡 Idée technologie
                                </button>
                                <button type="button" class="ai-suggestion-btn" onclick="suggestTitle('gaming')">
                                    🎮 Idée gaming
                                </button>
                                <button type="button" class="ai-suggestion-btn" onclick="suggestTitle('programmation')">
                                    💻 Idée programmation
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="content">Contenu</label>
                            <textarea id="content" name="content" rows="12" placeholder="Rédigez votre contenu ici..."></textarea>
                            <div class="error-message" id="contentError"></div>
                            <div class="character-count">
                                Caractères: <span id="charCount">0</span>/10 minimum
                            </div>
                            
                            <!-- Suggestions AI pour le contenu -->
                            <div class="ai-suggestions" id="contentSuggestions">
                                <button type="button" class="ai-suggestion-btn" onclick="expandContent()">
                                    📝 Développer l'idée
                                </button>
                                <button type="button" class="ai-suggestion-btn" onclick="improveContent()">
                                    ✨ Améliorer la rédaction
                                </button>
                                <button type="button" class="ai-suggestion-btn" onclick="addIntroduction()">
                                    🚀 Ajouter une introduction
                                </button>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="cta-button cta-primary">
                                + Ajouter le post
                            </button>
                            <!-- Bouton Suggérer une image -->
                            <button type="button" id="suggestImageBtn" class="cta-button" style="background: linear-gradient(45deg, #a400ff, #7e00e4); color: white; border: none;">
                                🖼️ Suggérer Image
                            </button>
                            <a href="../index.php" class="cta-button cta-secondary">
                                X Annuler
                            </a>
                            <button type="button" id="aiAssistantBtn" class="cta-button" style="background: linear-gradient(45deg, #00B2FF, #FF5E00);">
                                🤖 Assistant AI
                            </button>
                        </div>

                        <!-- Conteneur pour les images suggérées -->
                        <div id="imageSuggestionsContainer" style="display:none; margin-top: 30px; animation: formAppear 0.5s ease-out;">
                            <h4 style="color: #a400ff; margin-bottom: 20px; font-family: 'Orbitron', monospace;">
                                IMAGES SUGGÉRÉES <span id="loadingSpinner" style="display:none;">⏳</span>
                            </h4>
                            <div id="imagesGrid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                <!-- Les images seront injectées ici -->
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <script src="../assets/js/script.js"></script>
    <!-- Chatbot Script -->
    <script src="../assets/js/chatbot.js"></script>
    <script>
        // Contrôle de saisie en temps réel
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('postForm');
            const titleInput = document.getElementById('title');
            const contentInput = document.getElementById('content');
            const titleError = document.getElementById('titleError');
            const contentError = document.getElementById('contentError');
            const charCount = document.getElementById('charCount');
            const aiAssistantBtn = document.getElementById('aiAssistantBtn');

            // Compteur de caractères en temps réel
            contentInput.addEventListener('input', function() {
                const count = this.value.length;
                charCount.textContent = count;
                
                if (count < 10) {
                    charCount.style.color = '#FF5E00';
                } else {
                    charCount.style.color = '#00B2FF';
                }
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
                const isTitleValid = validateTitle();
                const isContentValid = validateContent();
                
                if (!isTitleValid || !isContentValid) {
                    e.preventDefault();
                    // Effet visuel d'erreur
                    showErrorNotification();
                    return false;
                }
                // Si validation OK, laisser le formulaire se soumettre normalement
            });

            // Assistant AI Button
            if (aiAssistantBtn) {
                aiAssistantBtn.addEventListener('click', function() {
                    // Ouvrir le chatbot
                    const chatbotToggle = document.getElementById('chatbotToggle');
                    if (chatbotToggle) {
                        chatbotToggle.click();
                    }
                    
                    // Ajouter un message contextuel
                    setTimeout(() => {
                        const chatbotInput = document.getElementById('chatbotInput');
                        if (chatbotInput) {
                            const currentTitle = titleInput.value.trim();
                            const currentContent = contentInput.value.trim();
                            
                            let message = "J'ai besoin d'aide pour créer un post sur Festivo Forum. ";
                            
                            if (currentTitle) {
                                message += `Titre actuel: "${currentTitle}". `;
                            }
                            
                            if (currentContent) {
                                message += `Contenu actuel: "${currentContent.substring(0, 100)}...". `;
                            }
                            
                            message += "Peux-tu m'aider à améliorer ce post ?";
                            
                            chatbotInput.value = message;
                            chatbotInput.focus();
                        }
                    }, 500);
                });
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
        });

        // Fonctions pour les suggestions AI
        function suggestTitle(topic) {
            const titleInput = document.getElementById('title');
            const suggestions = {
                'technologie': [
                    "L'avenir de l'IA dans notre quotidien",
                    "Les tendances tech à suivre en 2024",
                    "Comment la technologie transforme notre société",
                    "Les innovations qui vont changer le monde"
                ],
                'gaming': [
                    "Mon expérience avec le dernier jeu à succès",
                    "Les tendances du gaming en ligne",
                    "Conseils pour progresser dans les jeux compétitifs",
                    "L'évolution des graphismes dans le jeu vidéo"
                ],
                'programmation': [
                    "Mes astuces pour apprendre à coder efficacement",
                    "Les langages de programmation les plus demandés",
                    "Comment résoudre les bugs les plus courants",
                    "Les meilleures pratiques en développement web"
                ]
            };
            
            if (suggestions[topic]) {
                const randomSuggestion = suggestions[topic][Math.floor(Math.random() * suggestions[topic].length)];
                titleInput.value = randomSuggestion;
                titleInput.focus();
                
                // Trigger input event pour validation
                const event = new Event('input', { bubbles: true });
                titleInput.dispatchEvent(event);
            }
        }

        function expandContent() {
            const contentInput = document.getElementById('content');
            const titleInput = document.getElementById('title');
            const currentContent = contentInput.value.trim();
            const currentTitle = titleInput.value.trim();
            
            if (currentContent.length < 50) {
                // Si le contenu est court, ajouter une structure
                const expandedContent = currentContent + "\n\n**Introduction:**\n" +
                    (currentTitle ? `Dans ce post, je vais aborder le sujet "${currentTitle}". ` : '') +
                    "C'est un sujet qui me tient particulièrement à cœur et que je souhaite partager avec la communauté.\n\n" +
                    "**Développement:**\n" +
                    "Voici quelques points clés que je souhaite développer :\n" +
                    "• Point 1\n" +
                    "• Point 2\n" +
                    "• Point 3\n\n" +
                    "**Conclusion:**\n" +
                    "En conclusion, c'est un sujet passionnant qui mérite notre attention.";
                
                contentInput.value = expandedContent;
            } else {
                // Si le contenu est déjà développé, ajouter une section
                contentInput.value = currentContent + "\n\n**Pour aller plus loin:**\n" +
                    "N'hésitez pas à partager vos expériences et vos questions dans les commentaires. " +
                    "C'est en échangeant nos idées que nous progressons ensemble !";
            }
            
            contentInput.focus();
            
            // Update character count
            const event = new Event('input', { bubbles: true });
            contentInput.dispatchEvent(event);
        }

        function improveContent() {
            const contentInput = document.getElementById('content');
            const currentContent = contentInput.value.trim();
            
            if (currentContent) {
                // Améliorations simples de formatage
                let improvedContent = currentContent
                    .replace(/\n{3,}/g, '\n\n') // Réduire les sauts de ligne multiples
                    .replace(/^([A-Za-z])/gm, match => match.toUpperCase()); // Capitaliser les débuts de ligne
                
                // Ajouter des paragraphes si nécessaire
                if (!improvedContent.includes('\n\n')) {
                    const sentences = improvedContent.split('. ');
                    if (sentences.length > 3) {
                        improvedContent = sentences.join('. ').replace(/. ([A-Z])/g, '. \n\n$1');
                    }
                }
                
                contentInput.value = improvedContent;
                contentInput.focus();
                
                // Update character count
                const event = new Event('input', { bubbles: true });
                contentInput.dispatchEvent(event);
            }
        }

        function addIntroduction() {
            const contentInput = document.getElementById('content');
            const titleInput = document.getElementById('title');
            const currentContent = contentInput.value.trim();
            const currentTitle = titleInput.value.trim();
            
            let introduction = "Bonjour à tous,\n\n";
            
            if (currentTitle) {
                introduction += `Aujourd'hui, je souhaite aborder avec vous le sujet de "${currentTitle}". `;
            } else {
                introduction += "Aujourd'hui, je souhaite partager avec vous quelques réflexions. ";
            }
            
            introduction += "C'est un thème qui me passionne et que je trouve particulièrement pertinent " +
                          "dans le contexte actuel.\n\n" +
                          "J'espère que cette discussion pourra être enrichissante pour tous !\n\n" +
                          "---\n\n";
            
            contentInput.value = introduction + currentContent;
            contentInput.focus();
            
            // Update character count
            const event = new Event('input', { bubbles: true });
            contentInput.dispatchEvent(event);
        }

        // Fonction pour insérer du texte depuis le chatbot
        window.insertIntoForm = function(fieldId, text) {
            const field = document.getElementById(fieldId);
            if (field) {
                if (fieldId === 'content' && field.value) {
                    // Pour le contenu, ajouter à la fin
                    field.value = field.value + "\n\n" + text;
                } else {
                    // Pour le titre, remplacer
                    field.value = text;
                }
                
                field.focus();
                
                // Trigger input event pour validation
                const event = new Event('input', { bubbles: true });
                field.dispatchEvent(event);
                
                // Afficher une confirmation
                showSuccessNotification(fieldId === 'title' ? 'Titre' : 'Contenu', 'ajouté avec succès !');
                
                return true;
            }
            return false;
        };

        function showSuccessNotification(field, message) {
            const notification = document.createElement('div');
            notification.innerHTML = `
                <div style="
                    position: fixed;
                    top: 100px;
                    right: 20px;
                    background: rgba(0, 178, 255, 0.9);
                    color: white;
                    padding: 15px 20px;
                    border-radius: 5px;
                    border: 1px solid #00B2FF;
                    box-shadow: 0 0 20px rgba(0, 178, 255, 0.5);
                    z-index: 10000;
                    font-family: 'Rajdhani', sans-serif;
                    animation: slideInRight 0.5s ease-out;
                ">
                    <strong>✅ ${field} ${message}</strong>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Supprimer la notification après 3 secondes
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.5s ease-in';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 500);
            }, 3000);
        }

        // Exposer les fonctions globalement pour le chatbot
        window.suggestTitle = suggestTitle;

        // ==========================================
        // LOGIQUE DE SUGGESTION D'IMAGES
        // ==========================================
        document.addEventListener('DOMContentLoaded', function() {
            const suggestBtn = document.getElementById('suggestImageBtn');
            const imagesContainer = document.getElementById('imageSuggestionsContainer');
            const imagesGrid = document.getElementById('imagesGrid');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const titleInput = document.getElementById('title');
            
            if (suggestBtn) {
                suggestBtn.addEventListener('click', function() {
                    const title = titleInput.value.trim();
                    if (title.length < 3) {
                        showErrorNotification("Veuillez entrer un titre d'abord !");
                        titleInput.style.borderColor = '#FF5E00';
                        titleInput.focus();
                        return;
                    }
                    
                    // Afficher le conteneur et le chargement
                    imagesContainer.style.display = 'block';
                    loadingSpinner.style.display = 'inline-block';
                    imagesGrid.innerHTML = '';
                    
                    // Appel API
                    fetch(`../../../controller/api/suggestImages.php?title=${encodeURIComponent(title)}`)
                        .then(response => response.json())
                        .then(data => {
                            loadingSpinner.style.display = 'none';
                            
                            if (data.success && data.images.length > 0) {
                                // Afficher les images
                                data.images.forEach(img => {
                                    const imgDiv = document.createElement('div');
                                    imgDiv.className = 'suggestion-item';
                                    imgDiv.style.cssText = `
                                        cursor: pointer;
                                        border: 2px solid transparent;
                                        border-radius: 8px;
                                        overflow: hidden;
                                        transition: all 0.3s ease;
                                        position: relative;
                                        background: rgba(255,255,255,0.05);
                                    `;
                                    
                                    imgDiv.innerHTML = `
                                        <img src="${img.url}" alt="${img.alt}" style="width: 100%; height: 150px; object-fit: cover; display: block;">
                                        <div style="padding: 8px; text-align: center; font-size: 0.8rem; color: #ccc;">
                                            Cliquez pour insérer
                                        </div>
                                    `;
                                    
                                    // Effet au survol
                                    imgDiv.onmouseover = function() {
                                        this.style.transform = 'translateY(-5px)';
                                        this.style.borderColor = '#a400ff';
                                        this.style.boxShadow = '0 5px 15px rgba(164, 0, 255, 0.3)';
                                    };
                                    imgDiv.onmouseout = function() {
                                        this.style.transform = 'translateY(0)';
                                        this.style.borderColor = 'transparent';
                                        this.style.boxShadow = 'none';
                                    };
                                    
                                    // Action au clic
                                    imgDiv.onclick = function() {
                                        insertImageIntoContent(img.url, img.alt);
                                    };
                                    
                                    imagesGrid.appendChild(imgDiv);
                                });
                                
                                // Scroll vers les suggestions
                                imagesContainer.scrollIntoView({ behavior: 'smooth' });
                                
                            } else {
                                imagesGrid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #888;">Aucune image trouvée pour ce titre.</div>';
                            }
                        })
                        .catch(error => {
                            loadingSpinner.style.display = 'none';
                            console.error('Erreur:', error);
                            imagesGrid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #FF5E00;">Erreur lors du chargement des images.</div>';
                        });
                });
            }
            
            function insertImageIntoContent(url, alt) {
                // Ne pas insérer l'URL dans le textarea : on stocke dans un champ caché et on affiche un aperçu
                const imageInput = document.getElementById('image_url');
                const previewBox = document.getElementById('selectedImagePreview');
                const previewImg = document.getElementById('selectedImage');
                
                if (imageInput && previewBox && previewImg) {
                    imageInput.value = url;
                    previewImg.src = url;
                    previewImg.alt = alt || 'Image sélectionnée';
                    previewBox.style.display = 'block';
                }
                
                // Notification de succès
                const notification = document.createElement('div');
                notification.innerHTML = `
                    <div style="
                        position: fixed;
                        bottom: 20px;
                        right: 20px;
                        background: rgba(164, 0, 255, 0.9);
                        color: white;
                        padding: 15px 20px;
                        border-radius: 5px;
                        border: 1px solid #a400ff;
                        box-shadow: 0 0 20px rgba(164, 0, 255, 0.5);
                        z-index: 10000;
                        font-family: 'Rajdhani', sans-serif;
                        animation: slideInRight 0.5s ease-out;
                    ">
                        <strong>🖼️ Image sélectionnée !</strong>
                    </div>
                `;
                document.body.appendChild(notification);
                setTimeout(() => {
                    notification.remove();
                }, 3000);
            }
            
            function showErrorNotification(message) {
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
                        <strong>⚠️ ${message}</strong>
                    </div>
                `;
                document.body.appendChild(notification);
                setTimeout(() => {
                    notification.remove();
                }, 3000);
            }
        });
        window.expandContent = expandContent;
        window.improveContent = improveContent;
        window.addIntroduction = addIntroduction;
    </script>
</body>
</html>