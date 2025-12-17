<?php
include(__DIR__ . '/../../../controller/PostController.php');

$postController = new PostController();
$searchTerm = $_GET['search'] ?? '';
$results = [];

if($searchTerm) {
    $searchResult = $postController->searchPosts($searchTerm);
    // searchPosts() retourne directement un tableau de Post objects
    $results = is_array($searchResult) ? $searchResult : [];
    $totalPosts = count($results);
    $totalPages = isset($searchResult['totalPages']) ? $searchResult['totalPages'] : 1;
    $currentPage = isset($searchResult['currentPage']) ? $searchResult['currentPage'] : 1;
} else {
    // Si pas de recherche, ne rien afficher (ou utiliser pagination)
    $results = [];
    $totalPosts = 0;
    $totalPages = 1;
    $currentPage = 1;
}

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
    $patternImageMd = '/!\[[^\]]*\]\s*\(\s*[^)]+\s*\)/s';
    $content = preg_replace($patternImageMd, '', $content);
    $content = preg_replace('/!\[[^\]]*\]\s*/', '', $content);
    $content = preg_replace('/\(\s*https?:\/\/[^\s)]+\s*\)/i', '', $content);
    $content = preg_replace('/https?:\/\/\S+/i', '', $content);
    $content = preg_replace('/\n{3,}/', "\n\n", $content);
    $content = trim($content);
    return nl2br(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechercher - Festivo Forum</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* Styles spécifiques pour la page de recherche */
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
        
        .search-form-container {
            margin-bottom: 40px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group input {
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
        
        .form-group input:focus {
            outline: none;
            border-color: #FF5E00;
            box-shadow: 0 0 20px rgba(255, 94, 0, 0.3);
            background: rgba(255,255,255,0.08);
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
        
        .cta-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255, 94, 0, 0.4);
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
        
        .search-results h3 {
            color: #FF5E00;
            margin-bottom: 20px;
        }
        
        .post-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,94,0,0.2);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .post-card:hover {
            background: rgba(255,255,255,0.05);
            border-color: rgba(255,94,0,0.4);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 94, 0, 0.2);
        }
        
        .post-title {
            color: #FF5E00;
            margin-bottom: 10px;
        }
        
        .post-meta {
            color: #888;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .post-content {
            color: #ddd;
            line-height: 1.6;
            margin-bottom: 15px;
        }
        
        .post-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        .no-results {
            text-align: center;
            padding: 40px;
        }
        
        .no-results h3 {
            color: #FF5E00;
            margin-bottom: 20px;
        }
        
        .no-results p {
            opacity: 0.7;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .feature-content {
                width: 95%;
                min-width: unset;
                padding: 40px;
                left: 0;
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
                <li><a href="addPost.php" class="nav-link">Créer Post</a></li>
                <li><a href="searchPosts.php" class="nav-link active">Rechercher</a></li>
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
                <h2 class="section-title">Rechercher des Posts</h2>
                
                <!-- Search Form -->
                <div class="search-form-container">
                    <form method="GET" class="search-form">
                        <div class="form-group">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($searchTerm); ?>" 
                                   placeholder="Rechercher un post, un utilisateur ou un sujet...">
                        </div>
                        <button type="submit" class="cta-button cta-primary">
                            Rechercher
                        </button>
                    </form>
                </div>

                <!-- Results -->
                <div class="search-results">
                    <?php if($searchTerm): ?>
                        <h3>
                            Résultats pour "<?php echo htmlspecialchars($searchTerm); ?>"
                            <?php if(isset($totalPosts)): ?>
                                <span style="color: #888; font-size: 0.9em;">(<?php echo $totalPosts; ?> résultat<?php echo $totalPosts > 1 ? 's' : ''; ?>)</span>
                            <?php endif; ?>
                        </h3>
                    <?php endif; ?>

                    <?php if(!empty($results)): ?>
                        <?php foreach($results as $post): 
                            // Vérifier si c'est un objet Post ou un tableau
                            if (is_object($post)) {
                                // C'est déjà un objet Post
                                $postObj = $post;
                            } else {
                                // C'est un tableau, créer un objet Post
                                $postObj = new Post(
                                    $post['post_id'] ?? null,
                                    $post['title'] ?? '',
                                    $post['content'] ?? '',
                                    $post['created_at'] ?? '',
                                    $post['rating'] ?? 0.0,
                                    $post['rating_count'] ?? 0
                                );
                            }
                        ?>
                        <div class="post-card">
                            <div class="post-header">
                                <h3 class="post-title"><?php echo htmlspecialchars($postObj->getTitle()); ?></h3>
                                <div class="post-meta">
                                    <span class="post-date">Posté le <?php echo date('Y-m-d H:i:s', strtotime($postObj->getCreatedAt())); ?></span>
                                    <?php if($postObj->getRating() > 0): ?>
                                        <span class="post-rating" style="margin-left: 15px; color: #FF5E00;">
                                            ★ <?php echo number_format($postObj->getRating(), 1); ?> (<?php echo $postObj->getRatingCount(); ?> votes)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="post-content">
                                <?php
                                    $extracted = extractImageFromContent($postObj->getContent());
                                    $imageUrl = $postObj->getImageUrl() ?: $extracted['url'];
                                    $imageAlt = $extracted['alt'] ?: $postObj->getTitle();
                                ?>
                                <?php if ($imageUrl): ?>
                                    <div class="post-image-wrapper" style="margin:10px 0 15px;">
                                        <img style="max-width:55%;max-height:320px;height:auto;display:block;margin:0 auto;border-radius:12px;object-fit:contain;" src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8'); ?>">
                                    </div>
                                <?php endif; ?>
                                <div class="post-body"><?php echo renderTextOnlyContent($postObj->getContent()); ?></div>
                            </div>

                            <div class="post-actions">
                                <!--<a href="updatePost.php?post_id=<?php echo $postObj->getPostId(); ?>" class="btn btn-secondary">Modifier</a>-->
                                <a href="deletePost.php?post_id=<?php echo $postObj->getPostId(); ?>" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce post ?')">Supprimer</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php elseif($searchTerm): ?>
                        <div class="no-results">
                            <h3>Aucun résultat trouvé</h3>
                            <p>Aucun post ne correspond à votre recherche.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <script src="../assets/js/script.js"></script>
</body>
</html>