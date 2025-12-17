<?php
session_start();
include_once(__DIR__ . '/../../controller/PostController.php');
include_once(__DIR__ . '/../../controller/CommentController.php');

$postController = new PostController();
$commentController = new CommentController();

// Traitement du rating
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id']) && isset($_POST['rating'])) {
    $post_id = (int)$_POST['post_id'];
    $rating = (int)$_POST['rating'];
    
    if ($rating >= 1 && $rating <= 5) {
        $result = $postController->updateRating($post_id, $rating);
        
        // Rediriger vers la même page
        $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        header("Location: index.php?page=" . $currentPage);
        exit();
    }
}

// Traitement pour LIKE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_post'])) {
    $post_id = (int)$_POST['like_post'];
    $result = $postController->likePost($post_id);
    
    // Rediriger vers la même page
    $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    header("Location: index.php?page=" . $currentPage);
    exit();
}

// Traitement pour DISLIKE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dislike_post'])) {
    $post_id = (int)$_POST['dislike_post'];
    $result = $postController->dislikePost($post_id);
    
    // Rediriger vers la même page
    $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    header("Location: index.php?page=" . $currentPage);
    exit();
}

// Afficher le message de signalement s'il existe
if (isset($_SESSION['report_message'])) {
    $report_message = $_SESSION['report_message'];
    unset($_SESSION['report_message']);
}

// Récupérer la page courante depuis l'URL
$currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($currentPage < 1) $currentPage = 1;

// Récupérer les posts avec pagination (10 par page) - SEULEMENT LES VISIBLES
$postsData = $postController->getPostsPaginated($currentPage, 10);
$posts = $postsData['posts'];
$totalPosts = $postsData['totalPosts'];
$totalPages = $postsData['totalPages'];
$limit = 10;

// Calculer le début et la fin de l'affichage
if ($totalPosts > 0) {
    $startPost = (($currentPage - 1) * $limit) + 1;
    $endPost = min($currentPage * $limit, $totalPosts);
} else {
    $startPost = 0;
    $endPost = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Festivo Forum - Forum de Discussion</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/style_pagination.css" rel="stylesheet">
    <link href="assets/css/style_rate.css" rel="stylesheet">
    <!-- Chatbot Styles -->
    <link href="assets/css/chatbot.css" rel="stylesheet">
    <style>
        /* Styles inline pour le rating compact */
        .compact-rating {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
            position: relative;
        }

        .post-card {
            position: relative;
        }

        .rating-popup {
            position: absolute;
            top: calc(100% + 5px);
            right: 0;
            background: linear-gradient(145deg, rgba(20, 20, 30, 0.95), rgba(30, 30, 40, 0.95));
            border: 1px solid rgba(255, 94, 0, 0.3);
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            z-index: 1001;
            min-width: 250px;
            display: none;
            animation: fadeIn 0.3s ease;
            backdrop-filter: blur(10px);
            margin-top: 10px;
        } 
        

        .rating-popup.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .rating-popup-content {
            text-align: center;
        }

        .rating-popup-title {
            font-size: 0.9rem;
            color: #FF5E00;
            margin-bottom: 10px;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .selected-rating-display {
            font-size: 1.2rem;
            color: #FF5E00;
            margin-bottom: 10px;
            font-family: 'Orbitron', sans-serif;
            font-weight: 700;
            text-align: center;
            animation: pulse 1s infinite alternate;
            display: none;
        }

        @keyframes pulse {
            from { opacity: 0.7; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .stars-popup {
            display: flex;
            gap: 5px;
            justify-content: center;
            margin-bottom: 15px;
        }

        .star-popup {
            font-size: 28px;
            color: #444;
            cursor: pointer;
            transition: all 0.2s ease;
            padding: 3px;
        }

        .star-popup:hover {
            transform: scale(1.2);
            color: #FF8C00;
        }

        .star-popup.filled {
            color: #FF5E00;
            text-shadow: 0 0 10px rgba(255, 94, 0, 0.8);
        }

        .popup-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .btn-popup-rate {
            padding: 8px 20px;
            background: linear-gradient(45deg, #FF5E00, #FF8C00);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .btn-popup-rate:hover {
            background: linear-gradient(45deg, #FF8C00, #FF5E00);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 94, 0, 0.3);
        }

        .btn-popup-close {
            padding: 8px 20px;
            background: transparent;
            color: #888;
            border: 1px solid #444;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .btn-popup-close:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        /* Affichage compact */
        .rating-display-compact {
            display: flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(255, 94, 0, 0.1);
            border: 1px solid rgba(255, 94, 0, 0.2);
            transition: all 0.3s ease;
        }

        .rating-display-compact:hover {
            background: rgba(255, 94, 0, 0.15);
            border-color: rgba(255, 94, 0, 0.4);
        }

        .average-rating-compact {
            font-size: 1.1rem;
            font-weight: 700;
            color: #FF5E00;
            font-family: 'Orbitron', sans-serif;
            min-width: 35px;
            text-align: center;
        }

        .stars-compact {
            display: flex;
            gap: 2px;
        }

        .star-compact {
            font-size: 16px;
            color: #333;
        }

        .star-compact.filled {
            color: #FF5E00;
        }

        .rating-count-compact {
            font-size: 0.8rem;
            color: #888;
            margin-left: 5px;
            font-family: 'Rajdhani', sans-serif;
            min-width: 30px;
        }

        .rating-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1000;
            display: none;
            background: rgba(0, 0, 0, 0.3);
        }

        .rating-overlay.active {
            display: block;
        }

        .post-card.active-rating {
            z-index: 999;
        }

        /* Animation pour les étoiles */
        @keyframes starSelect {
            0% { transform: scale(1); }
            50% { transform: scale(1.3); }
            100% { transform: scale(1); }
        }

        .star-selected {
            animation: starSelect 0.4s ease;
        }

        /* Message popup */
        .rating-message-popup {
            font-size: 0.85rem;
            padding: 8px 12px;
            border-radius: 5px;
            margin-top: 10px;
            text-align: center;
            display: none;
        }

        .rating-message-popup.success {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
            border: 1px solid #4CAF50;
        }

        .rating-message-popup.error {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border: 1px solid #f44336;
        }

        .rating-message-popup.info {
            background: rgba(33, 150, 243, 0.1);
            color: #2196F3;
            border: 1px solid #2196F3;
        }

        /* Styles pour le formulaire de rating simple (SUPPRIMÉ) */
        .simple-rating-form {
            display: none;
        }

        /* Styles pour le signalement - Style distinct rouge */
        .btn-report {
            background: rgba(220, 53, 69, 0.15);
            border: 1px solid #dc3545;
            color: #dc3545;
            padding: 8px 16px;
            font-size: 0.9em;
            margin-left: 10px;
            border-radius: 4px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
            display: inline-block;
        }
        
        .btn-report::before {
            content: '⚠️';
            margin-right: 6px;
            font-size: 0.9em;
        }
        
        .btn-report:hover {
            background: rgba(220, 53, 69, 0.25);
            border-color: #dc3545;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }
        
        .btn-report:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(220, 53, 69, 0.3);
        }
        
        /* ============================================
           STYLES POUR LIKE/DISLIKE - AMÉLIORÉS
           ============================================ */
        
        .like-dislike-container {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            border: 1px solid rgba(255, 94, 0, 0.15);
            backdrop-filter: blur(5px);
        }
        
        .like-dislike-container form {
            display: inline-block;
            margin: 0;
        }
        
        .like-btn, .dislike-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border: 2px solid;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-width: 120px;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        
        .like-btn {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
            border-color: rgba(76, 175, 80, 0.4);
        }
        
        .like-btn:hover {
            background: rgba(76, 175, 80, 0.25);
            border-color: #4CAF50;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.3);
        }
        
        .like-btn.active {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            border-color: #4CAF50;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);
        }
        
        .like-btn.active:hover {
            background: linear-gradient(135deg, #45a049, #4CAF50);
            box-shadow: 0 6px 25px rgba(76, 175, 80, 0.5);
        }
        
        .dislike-btn {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border-color: rgba(244, 67, 54, 0.4);
        }
        
        .dislike-btn:hover {
            background: rgba(244, 67, 54, 0.25);
            border-color: #f44336;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(244, 67, 54, 0.3);
        }
        
        .dislike-btn.active {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
            border-color: #f44336;
            box-shadow: 0 4px 15px rgba(244, 67, 54, 0.4);
        }
        
        .dislike-btn.active:hover {
            background: linear-gradient(135deg, #d32f2f, #f44336);
            box-shadow: 0 6px 25px rgba(244, 67, 54, 0.5);
        }
        
        .btn-icon {
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }
        
        .like-btn:hover .btn-icon,
        .dislike-btn:hover .btn-icon {
            transform: scale(1.2);
        }
        
        .btn-text {
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .btn-count {
            background: rgba(0, 0, 0, 0.2);
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.85rem;
            min-width: 28px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .like-btn.active .btn-count {
            background: rgba(255, 255, 255, 0.25);
            color: white;
        }
        
        .dislike-btn.active .btn-count {
            background: rgba(255, 255, 255, 0.25);
            color: white;
        }
        
        .like-btn:hover .btn-count,
        .dislike-btn:hover .btn-count {
            transform: scale(1.1);
        }
        
        /* Animation pour les votes */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.15); }
            100% { transform: scale(1); }
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        
        .like-btn.voted, .dislike-btn.voted {
            animation: pulse 0.4s ease;
        }
        
        .like-btn.voted .btn-icon,
        .dislike-btn.voted .btn-icon {
            animation: bounce 0.4s ease;
        }
        
        /* Effet de brillance au survol */
        .like-btn::before,
        .dislike-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }
        
        .like-btn:hover::before,
        .dislike-btn:hover::before {
            left: 100%;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .compact-rating {
                margin-left: 0;
                margin-top: 10px;
            }
            
            .rating-popup {
                right: -50px;
                min-width: 220px;
            }
            
            .post-actions {
                flex-wrap: wrap;
                gap: 10px;
            }
            
            .btn-report {
                margin-left: 0;
            }
            
            .like-dislike-container {
                flex-wrap: wrap;
                justify-content: center;
                gap: 10px;
                padding: 12px;
            }
            
            .like-btn, .dislike-btn {
                min-width: 100px;
                padding: 8px 16px;
                font-size: 0.85rem;
            }
            
            .btn-count {
                padding: 3px 8px;
                font-size: 0.8rem;
            }
        }
        /* ============================================
           AMÉLIORATION DU DESIGN DES BOUTONS
           ============================================ */
           
        /* Boutons d'action principaux (Voir commentaires, Voir réponses) */
        .btn-toggle-comments, .btn-toggle-replies {
            background: linear-gradient(135deg, #FF5E00 0%, #FF9000 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px; /* Plus arrondi */
            font-family: 'Rajdhani', sans-serif;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(255, 94, 0, 0.25);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-toggle-comments:hover, .btn-toggle-replies:hover {
            background: linear-gradient(135deg, #FF9000 0%, #FF5E00 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 94, 0, 0.4);
        }
        
        .btn-toggle-comments:active, .btn-toggle-replies:active {
            transform: translateY(0);
        }

        /* Boutons de suppression (Posts et Commentaires) */
        .btn-danger, .btn-delete {
            background: rgba(25, 25, 35, 0.6);
            color: #ef4444; /* Rouge plus moderne */
            border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 9px 18px;
            border-radius: 8px;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            backdrop-filter: blur(5px);
            letter-spacing: 0.5px;
        }

        .btn-danger:hover, .btn-delete:hover {
            background: rgba(239, 68, 68, 0.1);
            color: #ff5555;
            border-color: #ef4444;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
            transform: translateY(-2px);
        }
        
        /* Bouton "Répondre" */
        .btn-reply {
            background: rgba(25, 25, 35, 0.6);
            color: #0ea5e9; /* Bleu ciel moderne */
            border: 1px solid rgba(14, 165, 233, 0.3);
            padding: 9px 18px;
            border-radius: 8px;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            backdrop-filter: blur(5px);
            letter-spacing: 0.5px;
        }

        .btn-reply:hover, .btn-reply.active {
            background: rgba(14, 165, 233, 0.1);
            color: #38bdf8;
            border-color: #38bdf8;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.2);
            transform: translateY(-2px);
        }

        /* Styles pour les conteneurs d'actions */
        .post-actions, .comment-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        /* Bouton POSTER commentaire/réponse */
        .btn-comment, .btn-reply-submit {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(14, 165, 233, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 15px;
            font-size: 0.95rem;
            display: inline-block;
        }

        .btn-comment:hover, .btn-reply-submit:hover {
            background: linear-gradient(135deg, #3b82f6 0%, #0ea5e9 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4);
        }
        
        /* Bouton Annuler */
        .btn-cancel {
            background: transparent;
            color: #94a3b8;
            border: 1px solid #475569;
            padding: 11px 25px;
            border-radius: 8px;
            font-family: 'Rajdhani', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
            margin-left: 10px;
            font-weight: 500;
        }

        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border-color: #94a3b8;
        }
        
        /* Mise à jour du bouton Signaler pour correspondre aux autres */
        .btn-report {
            border-radius: 8px;
            padding: 9px 18px;
            font-weight: 600;
            font-size: 0.85rem;
            border: 1px solid rgba(220, 53, 69, 0.3);
            background: rgba(220, 53, 69, 0.05);
        }
    </style>
</head>
<body>
    <div class="grid-bg"></div>
    <div class="gradient-overlay"></div>
    <div class="scanlines"></div>

    <div class="shapes-container">
        <div class="shape shape-circle"></div>
        <div class="shape shape-triangle"></div>
        <div class="shape shape-square"></div>
    </div>

    <div id="particles"></div>

    <nav id="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo-link">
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
                <li><a href="index.php" class="nav-link active">Accueil</a></li>
                <li><a href="post/addPost.php" class="nav-link">Créer Post</a></li>
                <li><a href="post/searchPosts.php" class="nav-link">Rechercher</a></li>
            </ul>
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <section class="hero" id="home">
        <div class="hero-content">
            <div class="text-rotator">
                <div class="text-set active">
                    <h1 class="glitch-text" data-text="FESTIVO FORUM">FESTIVO FORUM</h1>
                    <p class="subtitle">Partagez vos idées et découvrez celles des autres</p>
                </div>
                <div class="text-set">
                    <h1 class="glitch-text" data-text="COMMUNAUTÉ">COMMUNAUTÉ</h1>
                    <p class="subtitle">Rejoignez la discussion avec notre communauté</p>
                </div>
                <div class="text-set">
                    <h1 class="glitch-text" data-text="INNOVATION">INNOVATION</h1>
                    <p class="subtitle">L'avenir du partage d'idées commence ici</p>
                </div>
            </div>
        </div>
        <div class="cta-container">
            <a href="post/addPost.php" class="cta-button cta-primary">Créer un Post</a>
            <a href="#posts" class="cta-button cta-secondary">Voir les Posts</a>
        </div>
    </section>

    <!-- Message de signalement -->
    <?php if (isset($report_message)): ?>
    <div class="report-message-container" style="max-width: 800px; margin: 20px auto;">
        <div class="report-message <?php echo $report_message['type']; ?>" 
             style="padding: 15px 20px; border-radius: 5px; text-align: center; font-family: 'Rajdhani', sans-serif; font-weight: 500; animation: slideDown 0.5s ease;
                    <?php echo $report_message['type'] === 'success' ? 
                    'background: rgba(76, 175, 80, 0.1); color: #4CAF50; border: 1px solid #4CAF50;' : 
                    'background: rgba(244, 67, 54, 0.1); color: #f44336; border: 1px solid #f44336;'; ?>">
            <?php echo htmlspecialchars($report_message['text']); ?>
        </div>
    </div>
    <?php endif; ?>

    <section class="features" id="posts">
        <h2 class="section-title">TOUS LES POSTS</h2>
        
        <div class="search-container" style="max-width: 600px; margin: 0 auto 40px;">
            <form action="post/searchPosts.php" method="GET" class="search-form">
                <div class="form-group">
                    <input type="text" name="search" placeholder="Rechercher un post, un utilisateur ou un sujet..." 
                           style="width: 100%; padding: 15px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,94,0,0.3); color: white; border-radius: 5px;">
                </div>
            </form>
        </div>

        <!-- Informations de pagination -->
        <?php if ($totalPosts > 0): ?>
        <div class="pagination-info-top" style="text-align: center; margin-bottom: 20px; color: #FF5E00; font-family: 'Rajdhani', sans-serif;">
            <p style="font-size: 1.1rem; font-weight: 600;">
                Page <span style="color: white;"><?php echo $currentPage; ?></span> sur <span style="color: white;"><?php echo $totalPages; ?></span>
            </p>
        </div>
        <?php endif; ?>

        <div class="posts-container">
<?php
// Helpers d'affichage du contenu
function extractImageFromContent($content) {
    $pattern = '/!\[([^\]]*)\]\(([^)]+)\)/';
    if (preg_match($pattern, $content, $matches)) {
        return [
            'alt' => $matches[1] ?? '',
            'url' => $matches[2] ?? null,
        ];
    }
    return ['alt' => '', 'url' => null];
}

function renderTextOnlyContent($content) {
    // Supprimer les images markdown même si l'URL est sur la ligne suivante
    $patternImageMd = '/!\[[^\]]*\]\s*\(\s*[^)]+\s*\)/s';
    $content = preg_replace($patternImageMd, '', $content);
    // Supprimer les lignes d'alt seules (ex: ![desc])
    $content = preg_replace('/!\[[^\]]*\]\s*/', '', $content);
    // Supprimer les URLs entre parenthèses
    $content = preg_replace('/\(\s*https?:\/\/[^\s)]+\s*\)/i', '', $content);
    // Supprimer les URLs brutes (http/https)
    $content = preg_replace('/https?:\/\/\S+/i', '', $content);
    // Nettoyer les espaces et retours multiples
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = trim($content);
    return nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'));
}
?>

<?php if(!empty($posts)): ?>
                <?php foreach($posts as $post): 
                    $averageRating = number_format($post->getRating(), 1);
                    $ratingCount = $post->getRatingCount();
                    $comments = $commentController->getCommentsWithReplies($post->getPostId());
                    $userVoteStatus = $postController->getUserVoteStatus($post->getPostId());
                ?>
                <div class="post-card" id="post-<?php echo $post->getPostId(); ?>">
                    <div class="post-header">
                        <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                            <h3 class="post-title"><?php echo htmlspecialchars($post->getTitle()); ?></h3>
                            
                            <!-- RATING COMPACT À COTÉ DU TITRE -->
                            <div class="compact-rating">
                                <div class="rating-display-compact" onclick="toggleRatingPopup(<?php echo $post->getPostId(); ?>)">
                                    <div class="average-rating-compact" id="avg-<?php echo $post->getPostId(); ?>"><?php echo $averageRating; ?></div>
                                    <div class="stars-compact" id="compact-stars-<?php echo $post->getPostId(); ?>" 
                                         data-rating="<?php echo round($averageRating); ?>"
                                         data-original="<?php echo $averageRating; ?>"
                                         data-count="<?php echo $ratingCount; ?>">
                                        <!-- Étoiles compactes -->
                                    </div>
                                    <div class="rating-count-compact" id="count-<?php echo $post->getPostId(); ?>">(<?php echo $ratingCount; ?>)</div>
                                </div>
                                
                                <!-- FENÊTRE POPUP DE RATING -->
                                <div class="rating-overlay" id="overlay-<?php echo $post->getPostId(); ?>" 
                                     onclick="closeRatingPopup(<?php echo $post->getPostId(); ?>)"></div>
                                
                                <div class="rating-popup" id="popup-<?php echo $post->getPostId(); ?>">
                                    <div class="rating-popup-content">
                                        <div class="rating-popup-title">Noter "<?php echo htmlspecialchars(substr($post->getTitle(), 0, 20)); ?>"</div>
                                        
                                        <div class="selected-rating-display" id="selected-display-<?php echo $post->getPostId(); ?>">
                                            <span id="selected-value-<?php echo $post->getPostId(); ?>">0</span> étoile(s)
                                        </div>
                                        
                                        <div class="stars-popup" id="popup-stars-<?php echo $post->getPostId(); ?>">
                                            <!-- Étoiles interactives -->
                                        </div>
                                        
                                        <div class="rating-message-popup" id="popup-message-<?php echo $post->getPostId(); ?>"></div>
                                        
                                        <div class="popup-actions">
                                            <button class="btn-popup-rate" 
                                                    onclick="submitPopupRating(<?php echo $post->getPostId(); ?>)">
                                                Noter
                                            </button>
                                            <button class="btn-popup-close" 
                                                    onclick="closeRatingPopup(<?php echo $post->getPostId(); ?>)">
                                                Annuler
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- FIN RATING COMPACT -->
                        </div>
                        
                        <div class="post-meta">
                            <span class="post-date">Posté le <?php echo date('Y-m-d H:i:s', strtotime($post->getCreatedAt())); ?></span>
                        </div>
                    </div>
                    
                    <?php
                        // Image à afficher : priorité à la colonne image_url, sinon la première image markdown du contenu
                        $extracted = extractImageFromContent($post->getContent());
                        $imageUrl = $post->getImageUrl() ?: $extracted['url'];
                        $imageAlt = $extracted['alt'] ?: $post->getTitle();
                    ?>
                    <div class="post-content">
                        <?php if ($imageUrl): ?>
                            <div class="post-image-wrapper" style="margin:10px 0 15px;">
                                <img class="post-image" style="max-width:55%;max-height:320px;height:auto;display:block;margin:0 auto;border-radius:12px;object-fit:contain;" src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        <?php endif; ?>
                        <div class="post-body"><?php echo renderTextOnlyContent($post->getContent()); ?></div>
                    </div>

                    <div class="post-actions">
                        <button type="button" class="btn-toggle-comments" onclick="toggleComments(<?php echo $post->getPostId(); ?>)" data-post-id="<?php echo $post->getPostId(); ?>">
                            Voir commentaires
                        </button>
                        <a href="post/deletePost.php?post_id=<?php echo $post->getPostId(); ?>" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce post ?')">Supprimer</a>
                        <!-- BOUTON SIGNALER LE POST -->
                        <button type="button" class="btn-report" onclick="showReportModal('post', <?php echo $post->getPostId(); ?>)">
                            Signaler
                        </button>
                    </div>
                    
                    <!-- ============================================
                         SECTION LIKE/DISLIKE - AMÉLIORÉE
                         ============================================ -->
                    <div class="like-dislike-container">
                        <!-- Bouton LIKE avec compteur intégré -->
                        <form method="POST" class="like-form">
                            <input type="hidden" name="like_post" value="<?php echo $post->getPostId(); ?>">
                            <button type="submit" 
                                    class="like-btn <?php echo $userVoteStatus['liked'] ? 'active' : ''; ?>"
                                    onclick="this.classList.add('voted'); setTimeout(() => this.classList.remove('voted'), 300);"
                                    title="<?php echo $userVoteStatus['liked'] ? 'Retirer votre like' : 'Ajouter un like'; ?>">
                                <span class="btn-icon">👍</span>
                                <span class="btn-text">Like</span>
                                <span class="btn-count"><?php echo $post->getLikesCount(); ?></span>
                            </button>
                        </form>
                        
                        <!-- Bouton DISLIKE avec compteur intégré -->
                        <form method="POST" class="dislike-form">
                            <input type="hidden" name="dislike_post" value="<?php echo $post->getPostId(); ?>">
                            <button type="submit" 
                                    class="dislike-btn <?php echo $userVoteStatus['disliked'] ? 'active' : ''; ?>"
                                    onclick="this.classList.add('voted'); setTimeout(() => this.classList.remove('voted'), 300);"
                                    title="<?php echo $userVoteStatus['disliked'] ? 'Retirer votre dislike' : 'Ajouter un dislike'; ?>">
                                <span class="btn-icon">👎</span>
                                <span class="btn-text">Dislike</span>
                                <span class="btn-count"><?php echo $post->getDislikesCount(); ?></span>
                            </button>
                        </form>
                    </div>
                    <!-- FIN SECTION LIKE/DISLIKE -->

                    <div class="comments-section" id="comments-<?php echo $post->getPostId(); ?>">
                        <div class="comments-list">
                            <?php if(!empty($comments)): ?>
                                <?php foreach($comments as $comment): ?>
                                    <?php if($comment->getParentCommentId() === null): ?>
                                        <div class="comment">
                                            <div class="comment-header">
                                                <strong><?php echo htmlspecialchars($comment->getAuthor()); ?></strong>
                                                <span class="comment-date"><?php echo $comment->getCreatedAt(); ?></span>
                                            </div>
                                            <div class="comment-content">
                                                <p><?php echo nl2br(htmlspecialchars($comment->getContent())); ?></p>
                                            </div>
                                            <div class="comment-actions">
                                                <a href="comment/deleteComment.php?comment_id=<?php echo $comment->getCommentId(); ?>&post_id=<?php echo $post->getPostId(); ?>" 
                                                   class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce commentaire ?')">Supprimer</a>
                                                <button type="button" class="btn-reply" onclick="toggleReplyForm(<?php echo $comment->getCommentId(); ?>)">Répondre</button>
                                                <!-- BOUTON SIGNALER LE COMMENTAIRE -->
                                                <button type="button" class="btn-report" onclick="showReportModal('comment', <?php echo $comment->getCommentId(); ?>)">
                                                    Signaler
                                                </button>
                                                
                                                <?php 
                                                $replies = $commentController->getReplies($comment->getCommentId());
                                                if(!empty($replies)): ?>
                                                    <button type="button" class="btn-toggle-replies" onclick="toggleReplies(<?php echo $comment->getCommentId(); ?>)" data-comment-id="<?php echo $comment->getCommentId(); ?>">
                                                        Voir réponses
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Formulaire de réponse -->
                                            <div class="reply-form" id="reply-form-<?php echo $comment->getCommentId(); ?>">
                                                <div class="reply-form-container">
                                                    <h5>RÉPONDRE AU COMMENTAIRE</h5>
                                                    <form method="POST" action="comment/addComment.php" onsubmit="return validateReplyForm(this)">
                                                        <input type="hidden" name="post_id" value="<?php echo $post->getPostId(); ?>">
                                                        <input type="hidden" name="parent_comment_id" value="<?php echo $comment->getCommentId(); ?>">
                                                        <input type="hidden" name="author" value="ghzez">
                                                        
                                                        <div class="form-group">
                                                            <textarea name="content" placeholder="Votre réponse... (minimum 2 caractères)" rows="3" 
                                                                      oninput="validateCommentField(this)" 
                                                                      onblur="validateCommentField(this)" required></textarea>
                                                            <div class="char-counter">0/500 caractères</div>
                                                        </div>
                                                        <div class="form-actions">
                                                            <button type="submit" class="btn-reply-submit">Poster la réponse</button>
                                                            <button type="button" class="btn-cancel" onclick="toggleReplyForm(<?php echo $comment->getCommentId(); ?>)">Annuler</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                            
                                            <!-- Section des réponses -->
                                            <div class="replies-section" id="replies-<?php echo $comment->getCommentId(); ?>">
                                                <?php if(!empty($replies)): ?>
                                                    <?php foreach($replies as $reply): ?>
                                                        <div class="comment reply">
                                                            <div class="comment-header">
                                                                <strong><?php echo htmlspecialchars($reply->getAuthor()); ?></strong>
                                                                <span class="comment-date"><?php echo $reply->getCreatedAt(); ?></span>
                                                            </div>
                                                            <div class="comment-content">
                                                                <p><?php echo nl2br(htmlspecialchars($reply->getContent())); ?></p>
                                                            </div>
                                                            <div class="comment-actions">
                                                                <a href="comment/deleteComment.php?comment_id=<?php echo $reply->getCommentId(); ?>&post_id=<?php echo $post->getPostId(); ?>" 
                                                                   class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette réponse ?')">Supprimer</a>
                                                                <!-- BOUTON SIGNALER LA RÉPONSE -->
                                                                <button type="button" class="btn-report" onclick="showReportModal('comment', <?php echo $reply->getCommentId(); ?>)">
                                                                    Signaler
                                                                </button>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="no-comments">Aucun commentaire pour ce post.</p>
                            <?php endif; ?>
                        </div>

                        <div class="add-comment">
                            <h4>Ajouter un commentaire</h4>
                            <form method="POST" action="comment/addComment.php" onsubmit="return validateAddComment(this)">
                                <input type="hidden" name="post_id" value="<?php echo $post->getPostId(); ?>">
                                <input type="hidden" name="author" value="ghzez">
                                
                                <div class="form-group">
                                    <textarea name="content" placeholder="Votre commentaire... (minimum 2 caractères)" rows="3" 
                                              oninput="validateCommentField(this)" 
                                              onblur="validateCommentField(this)" required></textarea>
                                    <div class="char-counter">0/500 caractères</div>
                                </div>
                                <button type="submit" class="btn-comment">Poster le commentaire</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-posts" style="text-align: center; padding: 40px;">
                    <?php if ($currentPage > 1): ?>
                        <h3 style="color: #FF5E00; margin-bottom: 20px;">Aucun post sur cette page</h3>
                        <p style="opacity: 0.7;">Retournez à la <a href="index.php?page=1" style="color: #FF5E00; text-decoration: underline;">première page</a></p>
                    <?php else: ?>
                        <h3 style="color: #FF5E00; margin-bottom: 20px;">Aucun post disponible</h3>
                        <p style="opacity: 0.7;">Soyez le premier à créer un post !</p>
                        <a href="post/addPost.php" class="cta-button cta-primary" style="margin-top: 20px;">Créer le premier post</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- PAGINATION INFÉRIEURE EN PHP -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination-bottom" style="margin-top: 50px;">
            <div class="front-pagination">
                <div class="front-pagination-nav">
                    <!-- Bouton précédent -->
                    <?php if ($currentPage > 1): ?>
                        <a href="index.php?page=<?php echo $currentPage - 1; ?>" class="front-pagination-prev">
                            « Précédent
                        </a>
                    <?php else: ?>
                        <span class="front-pagination-prev disabled">« Précédent</span>
                    <?php endif; ?>
                    
                    <!-- Pages -->
                    <?php 
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($totalPages, $currentPage + 2);
                    
                    if ($startPage > 1): ?>
                        <div class="front-pagination-page">
                            <a href="index.php?page=1" class="front-pagination-link">1</a>
                        </div>
                        <?php if ($startPage > 2): ?>
                            <span class="front-pagination-ellipsis">...</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                        <?php if ($i == $currentPage): ?>
                            <div class="front-pagination-page">
                                <span class="front-pagination-link active"><?php echo $i; ?></span>
                            </div>
                        <?php else: ?>
                            <div class="front-pagination-page">
                                <a href="index.php?page=<?php echo $i; ?>" class="front-pagination-link">
                                    <?php echo $i; ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($endPage < $totalPages): ?>
                        <?php if ($endPage < $totalPages - 1): ?>
                            <span class="front-pagination-ellipsis">...</span>
                        <?php endif; ?>
                        <div class="front-pagination-page">
                            <a href="index.php?page=<?php echo $totalPages; ?>" class="front-pagination-link"><?php echo $totalPages; ?></a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Bouton suivant -->
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="index.php?page=<?php echo $currentPage + 1; ?>" class="front-pagination-next">
                            Suivant »
                        </a>
                    <?php else: ?>
                        <span class="front-pagination-next disabled">Suivant »</span>
                    <?php endif; ?>
                </div>
                
                <div class="front-pagination-info">
                    Page <span><?php echo $currentPage; ?></span> sur <span><?php echo $totalPages; ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>

    <!-- Modal de signalement -->
    <div class="report-modal-overlay" id="reportOverlay"></div>

    <div class="report-modal" id="reportModal">
        <div class="report-modal-content">
            <div class="report-modal-header">
                <h3 id="reportModalTitle">Signaler</h3>
                <span class="close-modal" onclick="closeReportModal()">&times;</span>
            </div>
            <div class="report-modal-body">
                <form id="reportForm" method="POST" action="report/handle_report.php">
                    <input type="hidden" name="type" id="reportType">
                    <input type="hidden" name="id" id="reportId">
                    
                    <div class="form-group">
                        <label>Raison du signalement:</label>
                        <select name="reason" id="reportReason" required>
                            <option value="">Sélectionnez une raison</option>
                            <option value="spam">Spam ou publicité non sollicitée</option>
                            <option value="inappropriate">Contenu inapproprié</option>
                            <option value="offensive">Contenu offensant ou haineux</option>
                            <option value="other">Autre raison</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Détails supplémentaires (optionnel):</label>
                        <textarea name="details" id="reportDetails" rows="3" placeholder="Précisez la raison de votre signalement..."></textarea>
                    </div>
                    
                    <div id="reportMessage" style="display: none; margin-bottom: 15px; padding: 10px; border-radius: 5px;"></div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn-report">Signaler</button>
                        <button type="button" class="btn-cancel" onclick="closeReportModal()">Annuler</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <div class="footer-links">
                <a href="#privacy">Politique de confidentialité</a>
                <a href="#terms">Conditions d'utilisation</a>
                <a href="#contact">Contact</a>
            </div>
            <p class="copyright">© 2025 FESTIVO FORUM. Tous droits réservés. | Plateforme de discussion communautaire</p>
            <div style="text-align: center; margin-top: 20px;">
                <form method="POST" action="index.php" style="display: inline;">
                    <input type="hidden" name="reset_all_votes" value="1">
                    <!--<button type="submit" onclick="return confirm('Voulez-vous vraiment réinitialiser tous les votes ? Cette action est irréversible.')" 
                            style="padding: 8px 15px; margin: 5px;
                                   background: transparent; 
                                   color: #FF5E00; 
                                   border: 1px solid #FF5E00; 
                                   border-radius: 4px; 
                                   cursor: pointer;
                                   font-family: 'Rajdhani', sans-serif;
                                   font-size: 0.9rem;
                                   transition: all 0.3s ease;">
                        Réinitialiser tous les votes
                    </button>-->
                </form>
                <!--<button onclick="resetAllRatingsToZero()" 
                        style="padding: 8px 15px; margin: 5px;
                               background: transparent; 
                               color: #FF5E00; 
                               border: 1px solid #FF5E00; 
                               border-radius: 4px; 
                               cursor: pointer;
                               font-family: 'Rajdhani', sans-serif;
                               font-size: 0.9rem;
                               transition: all 0.3s ease;">
                    Réinitialiser toutes les notes à 0
                </button>-->
            </div>
        </div>
    </footer>

    <script src="assets/js/script.js"></script>
    <!-- Chatbot Script -->
    <script src="assets/js/chatbot.js"></script>
    
    <script>
        // ============================================
        // SYSTÈME DE RATING SIMPLE
        // ============================================

        const selectedRatings = {};

        // Initialiser le système
        document.addEventListener('DOMContentLoaded', function() {
            initRatingSystem();
            highlightUserVotes();
        });

        function initRatingSystem() {
            // Initialiser les étoiles compactes
            document.querySelectorAll('.stars-compact').forEach(container => {
                const rating = parseInt(container.dataset.rating) || 0;
                renderCompactStars(rating, container);
            });
            
            // Initialiser les popups
            document.querySelectorAll('.stars-popup').forEach(container => {
                const postId = container.id.replace('popup-stars-', '');
                initPopupStars(container, postId);
            });
        }

        function selectSimpleStar(star, postId) {
            const value = parseInt(star.dataset.value);
            selectedRatings[postId] = value;
        }

        function submitSimpleRating(postId) {
            const selectedRating = selectedRatings[postId];
            
            if (!selectedRating || selectedRating < 1 || selectedRating > 5) {
                return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'index.php';
            
            const postIdInput = document.createElement('input');
            postIdInput.type = 'hidden';
            postIdInput.name = 'post_id';
            postIdInput.value = postId;
            
            const ratingInput = document.createElement('input');
            ratingInput.type = 'hidden';
            ratingInput.name = 'rating';
            ratingInput.value = selectedRating;
            
            form.appendChild(postIdInput);
            form.appendChild(ratingInput);
            document.body.appendChild(form);
            
            setTimeout(() => {
                form.submit();
            }, 100);
        }

        function renderCompactStars(rating, container) {
            if (!container) return;
            
            container.innerHTML = '';
            
            for (let i = 1; i <= 5; i++) {
                const star = document.createElement('span');
                star.className = 'star-compact';
                star.innerHTML = '★';
                
                if (i <= rating) {
                    star.classList.add('filled');
                }
                
                container.appendChild(star);
            }
        }

        function initPopupStars(container, postId) {
            container.innerHTML = '';
            
            for (let i = 1; i <= 5; i++) {
                const star = document.createElement('span');
                star.className = 'star-popup';
                star.innerHTML = '★';
                star.dataset.value = i;
                
                star.addEventListener('mouseover', function() {
                    highlightPopupStars(i, container);
                });
                
                star.addEventListener('mouseout', function() {
                    const selected = container.dataset.selected || 0;
                    highlightPopupStars(selected, container);
                });
                
                star.addEventListener('click', function() {
                    const value = parseInt(this.dataset.value);
                    selectPopupStar(value, container, postId);
                });
                
                container.appendChild(star);
            }
            
            container.dataset.selected = 0;
            container.dataset.current = 0;
            highlightPopupStars(0, container);
        }

        function highlightPopupStars(value, container) {
            const stars = container.querySelectorAll('.star-popup');
            stars.forEach((star, index) => {
                star.classList.remove('filled', 'star-selected');
                if (index < value) {
                    star.classList.add('filled');
                }
            });
        }

        function selectPopupStar(value, container, postId) {
            container.dataset.selected = value;
            highlightPopupStars(value, container);
            
            const selectedDisplay = document.getElementById(`selected-display-${postId}`);
            const selectedValue = document.getElementById(`selected-value-${postId}`);
            
            if (selectedDisplay && selectedValue) {
                selectedValue.textContent = value;
                selectedDisplay.style.display = 'block';
            }
            
            const clickedStar = container.querySelectorAll('.star-popup')[value - 1];
            clickedStar.classList.add('star-selected');
            
            setTimeout(() => {
                clickedStar.classList.remove('star-selected');
            }, 400);
            
            const messageDiv = document.getElementById(`popup-message-${postId}`);
            if (messageDiv) {
                messageDiv.style.display = 'none';
            }
        }

        function toggleRatingPopup(postId) {
            const popup = document.getElementById(`popup-${postId}`);
            const overlay = document.getElementById(`overlay-${postId}`);
            const postCard = document.getElementById(`post-${postId}`);
            
            if (popup.classList.contains('active')) {
                closeRatingPopup(postId);
            } else {
                document.querySelectorAll('.rating-popup.active').forEach(p => {
                    const id = p.id.replace('popup-', '');
                    closeRatingPopup(id);
                });
                
                if (postCard) {
                    postCard.classList.add('active-rating');
                }
                
                popup.classList.add('active');
                overlay.classList.add('active');
                
                const starsContainer = document.getElementById(`popup-stars-${postId}`);
                if (starsContainer) {
                    const currentRating = 0;
                    starsContainer.dataset.current = currentRating;
                    starsContainer.dataset.selected = currentRating;
                    highlightPopupStars(currentRating, starsContainer);
                    
                    const selectedDisplay = document.getElementById(`selected-display-${postId}`);
                    if (selectedDisplay) {
                        selectedDisplay.style.display = 'none';
                    }
                }
                
                const messageDiv = document.getElementById(`popup-message-${postId}`);
                if (messageDiv) {
                    messageDiv.style.display = 'none';
                }
            }
        }

        function closeRatingPopup(postId) {
            const popup = document.getElementById(`popup-${postId}`);
            const overlay = document.getElementById(`overlay-${postId}`);
            const postCard = document.getElementById(`post-${postId}`);
            
            popup.classList.remove('active');
            overlay.classList.remove('active');
            
            if (postCard) {
                postCard.classList.remove('active-rating');
            }
            
            const selectedDisplay = document.getElementById(`selected-display-${postId}`);
            if (selectedDisplay) {
                selectedDisplay.style.display = 'none';
            }
            
            const starsContainer = document.getElementById(`popup-stars-${postId}`);
            if (starsContainer) {
                starsContainer.dataset.selected = 0;
                highlightPopupStars(0, starsContainer);
            }
            
            const messageDiv = document.getElementById(`popup-message-${postId}`);
            if (messageDiv) {
                messageDiv.style.display = 'none';
            }
        }

        function submitPopupRating(postId) {
            const starsContainer = document.getElementById(`popup-stars-${postId}`);
            const messageDiv = document.getElementById(`popup-message-${postId}`);
            
            if (!starsContainer) return;
            
            const selectedRating = parseInt(starsContainer.dataset.selected) || 0;
            
            if (selectedRating < 1 || selectedRating > 5) {
                showPopupMessage(messageDiv, 'Veuillez sélectionner une note entre 1 et 5 étoiles', 'error');
                return;
            }
            
            selectedRatings[postId] = selectedRating;
            submitSimpleRating(postId);
            
            closeRatingPopup(postId);
        }

        function showPopupMessage(element, text, type) {
            if (!element) return;
            
            element.textContent = text;
            element.className = `rating-message-popup ${type}`;
            element.style.display = 'block';
            
            if (type === 'error') {
                setTimeout(() => {
                    element.style.display = 'none';
                }, 3000);
            }
        }

        function resetAllRatingsToZero() {
            if (confirm('Voulez-vous vraiment réinitialiser toutes les notes à 0 ?')) {
                Object.keys(selectedRatings).forEach(key => delete selectedRatings[key]);
                alert('Les sélections ont été réinitialisées !');
            }
        }
        
        function highlightUserVotes() {
            // Cette fonction met en évidence les votes de l'utilisateur
            document.querySelectorAll('.like-btn.active, .dislike-btn.active').forEach(button => {
                button.style.transform = 'scale(1.05)';
                button.style.boxShadow = '0 5px 15px rgba(0, 0, 0, 0.3)';
            });
        }

        // ============================================
        // FONCTIONS POUR LE SIGNALEMENT
        // ============================================

        function showReportModal(type, id) {
            // Vérifier si le type est correct
            if (type !== 'post' && type !== 'comment') {
                alert('Type de signalement invalide');
                return;
            }
            
            // Vérifier si l'ID est valide
            if (!id || id <= 0) {
                alert('ID invalide');
                return;
            }
            
            // Mettre à jour le formulaire
            document.getElementById('reportType').value = type;
            document.getElementById('reportId').value = id;
            
            // Mettre à jour le titre
            const title = type === 'post' ? 'Signaler ce post' : 'Signaler ce commentaire';
            document.getElementById('reportModalTitle').textContent = title;
            
            // Réinitialiser le formulaire
            document.getElementById('reportReason').value = '';
            document.getElementById('reportDetails').value = '';
            document.getElementById('reportMessage').style.display = 'none';
            
            // Afficher le modal
            document.getElementById('reportOverlay').style.display = 'block';
            document.getElementById('reportModal').style.display = 'block';
            
            // Empêcher le scroll du body
            document.body.style.overflow = 'hidden';
        }

        function closeReportModal() {
            document.getElementById('reportOverlay').style.display = 'none';
            document.getElementById('reportModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Gérer la soumission du formulaire de signalement
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            const reason = document.getElementById('reportReason').value;
            const messageDiv = document.getElementById('reportMessage');
            
            // Validation simple
            if (!reason) {
                e.preventDefault();
                showReportMessage('Veuillez sélectionner une raison', 'error');
                return;
            }
            
            // Tout est bon, le formulaire sera soumis normalement
        });

        function showReportMessage(text, type) {
            const messageDiv = document.getElementById('reportMessage');
            messageDiv.textContent = text;
            
            if (type === 'error') {
                messageDiv.style.background = 'rgba(255, 0, 0, 0.1)';
                messageDiv.style.color = '#ff6b6b';
                messageDiv.style.border = '1px solid #ff6b6b';
            } else {
                messageDiv.style.background = 'rgba(76, 175, 80, 0.1)';
                messageDiv.style.color = '#4CAF50';
                messageDiv.style.border = '1px solid #4CAF50';
            }
            
            messageDiv.style.display = 'block';
        }

        // Fermer le modal en cliquant sur l'overlay
        document.getElementById('reportOverlay').addEventListener('click', closeReportModal);

        // Fermer avec la touche ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReportModal();
            }
        });

        // ============================================
        // FONCTIONS EXISTANTES POUR LES COMMENTAIRES
        // ============================================

        function toggleComments(postId) {
            const commentsSection = document.getElementById('comments-' + postId);
            const button = document.querySelector('.btn-toggle-comments[data-post-id="' + postId + '"]');
            
            if (commentsSection.style.display === 'none' || getComputedStyle(commentsSection).display === 'none') {
                commentsSection.style.display = 'block';
                commentsSection.classList.add('active');
                button.textContent = 'Masquer les commentaires';
                button.classList.add('active');
            } else {
                commentsSection.style.display = 'none';
                commentsSection.classList.remove('active');
                button.textContent = 'Voir commentaires';
                button.classList.remove('active');
            }
        }

        function toggleReplies(commentId) {
            const repliesSection = document.getElementById('replies-' + commentId);
            const button = document.querySelector('.btn-toggle-replies[data-comment-id="' + commentId + '"]');
            
            if (repliesSection.style.display === 'none' || getComputedStyle(repliesSection).display === 'none') {
                repliesSection.style.display = 'block';
                button.textContent = 'Masquer réponses';
                button.classList.add('active');
            } else {
                repliesSection.style.display = 'none';
                button.textContent = 'Voir réponses';
                button.classList.remove('active');
            }
        }

        function toggleReplyForm(commentId) {
            const replyForm = document.getElementById('reply-form-' + commentId);
            const replyButton = document.querySelector('.btn-reply[onclick="toggleReplyForm(' + commentId + ')"]');
            
            if (replyForm.style.display === 'none' || getComputedStyle(replyForm).display === 'none') {
                replyForm.style.display = 'block';
                if (replyButton) {
                    replyButton.textContent = 'Annuler';
                    replyButton.classList.add('active');
                }
                
                const textarea = replyForm.querySelector('textarea');
                if (textarea) {
                    validateCommentField(textarea);
                    setTimeout(() => {
                        textarea.focus();
                    }, 100);
                }
            } else {
                replyForm.style.display = 'none';
                if (replyButton) {
                    replyButton.textContent = 'Répondre';
                    replyButton.classList.remove('active');
                }
            }
        }

        function validateCommentField(textarea) {
            const value = textarea.value.trim();
            const charCounter = textarea.parentNode.querySelector('.char-counter');
            const minLength = 2;
            const maxLength = 500;
            
            if (charCounter) {
                charCounter.textContent = `${value.length}/${maxLength} caractères`;
                
                if (value.length === 0) {
                    charCounter.className = 'char-counter';
                    charCounter.innerHTML = `${value.length}/${maxLength} caractères - <em>Obligatoire</em>`;
                } else if (value.length < minLength) {
                    charCounter.className = 'char-counter error';
                    charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>Trop court! (min ${minLength})</strong>`;
                } else if (value.length > maxLength) {
                    charCounter.className = 'char-counter error';
                    charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>Trop long! (max ${maxLength})</strong>`;
                } else {
                    charCounter.className = 'char-counter success';
                    charCounter.innerHTML = `${value.length}/${maxLength} caractères - <strong>✓ Valide</strong>`;
                }
            }
            
            if (value.length === 0) {
                textarea.classList.remove('error', 'success');
            } else if (value.length < minLength || value.length > maxLength) {
                textarea.classList.add('error');
                textarea.classList.remove('success');
            } else {
                textarea.classList.add('success');
                textarea.classList.remove('error');
            }
            
            return value.length >= minLength && value.length <= maxLength;
        }

        function validateAddComment(form) {
            const textarea = form.querySelector('textarea[name="content"]');
            const value = textarea.value.trim();
            const minLength = 2;
            const maxLength = 500;
            
            if (value.length < minLength) {
                alert('❌ Le commentaire doit contenir au moins ' + minLength + ' caractères');
                textarea.focus();
                return false;
            }
            
            if (value.length > maxLength) {
                alert('❌ Le commentaire ne peut pas dépasser ' + maxLength + ' caractères');
                textarea.focus();
                return false;
            }
            
            if (value === '') {
                alert('❌ Le commentaire est obligatoire');
                textarea.focus();
                return false;
            }
            
            return true;
        }

        function validateReplyForm(form) {
            const textarea = form.querySelector('textarea[name="content"]');
            const value = textarea.value.trim();
            const minLength = 2;
            const maxLength = 500;
            
            if (value.length < minLength) {
                alert('❌ La réponse doit contenir au moins ' + minLength + ' caractères');
                textarea.focus();
                return false;
            }
            
            if (value.length > maxLength) {
                alert('❌ La réponse ne peut pas dépasser ' + maxLength + ' caractères');
                textarea.focus();
                return false;
            }
            
            if (value === '') {
                alert('❌ La réponse est obligatoire');
                textarea.focus();
                return false;
            }
                
            return true;
        }

        // Initialisation des commentaires
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.comments-section').forEach(section => {
                section.style.display = 'none';
            });
            document.querySelectorAll('.replies-section').forEach(section => {
                section.style.display = 'none';
            });
            document.querySelectorAll('.reply-form').forEach(form => {
                form.style.display = 'none';
            });
            
            document.querySelectorAll('.add-comment textarea, .reply-form textarea').forEach(textarea => {
                validateCommentField(textarea);
            });
        });
    </script>

    <!-- Styles pour le modal de signalement -->
    <style>
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Styles pour le modal de signalement */
        .report-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 10000;
            display: none;
            backdrop-filter: blur(5px);
        }
        
        .report-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(145deg, rgba(20, 20, 30, 0.95), rgba(30, 30, 40, 0.95));
            border: 1px solid rgba(255, 94, 0, 0.3);
            border-radius: 10px;
            padding: 25px;
            z-index: 10001;
            display: none;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.5);
            animation: modalFadeIn 0.3s ease;
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translate(-50%, -60%); }
            to { opacity: 1; transform: translate(-50%, -50%); }
        }
        
        .report-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255, 94, 0, 0.3);
            padding-bottom: 15px;
        }
        
        .report-modal-header h3 {
            color: #FF5E00;
            font-family: 'Orbitron', sans-serif;
            margin: 0;
            font-size: 1.3rem;
        }
        
        .close-modal {
            color: #888;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close-modal:hover {
            color: #FF5E00;
        }
        
        .report-modal-body label {
            display: block;
            margin-bottom: 8px;
            color: #ddd;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 500;
        }
        
        .report-modal-body select,
        .report-modal-body textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            background: rgba(30, 30, 40, 0.95);
            border: 1px solid rgba(255, 94, 0, 0.3);
            border-radius: 5px;
            color: white;
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        /* Styles pour les options du select - Fond sombre pour visibilité */
        .report-modal-body select option {
            background: rgba(30, 30, 40, 0.95) !important;
            color: white !important;
            padding: 10px !important;
            border: none !important;
        }
        
        .report-modal-body select option:hover,
        .report-modal-body select option:focus,
        .report-modal-body select option:checked {
            background: rgba(255, 94, 0, 0.5) !important;
            color: white !important;
        }
        
        /* Style pour le select ouvert - Force le fond sombre */
        .report-modal-body select {
            background-color: rgba(30, 30, 40, 0.95) !important;
            background-image: none !important;
        }
        
        /* Pour les navigateurs qui supportent ::after sur select */
        .report-modal-body select::-ms-expand {
            display: none;
        }
        
        .report-modal-body select:focus,
        .report-modal-body textarea:focus {
            outline: none;
            border-color: #FF5E00;
            box-shadow: 0 0 10px rgba(255, 94, 0, 0.2);
            background: rgba(30, 30, 40, 0.98);
        }
        
        .report-modal-body textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }
        
        .btn-report {
            padding: 12px 25px;
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border: 2px solid #dc3545;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            min-width: 120px;
            position: relative;
        }
        
        .btn-report::before {
            content: '⚠️';
            margin-right: 8px;
            font-size: 1em;
        }
        
        .btn-report:hover {
            background: #dc3545;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
        }
        
        .btn-cancel {
            padding: 12px 25px;
            background: transparent;
            color: #888;
            border: 1px solid #444;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            min-width: 120px;
        }
        
        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            border-color: #666;
        }
    </style>
</body>
</html>