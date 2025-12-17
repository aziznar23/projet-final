<?php
// View/BackOffice/dashboard.php
require_once(__DIR__ . '/../../controller/PostController.php');
require_once(__DIR__ . '/../../controller/StatsController.php');
require_once(__DIR__ . '/../../controller/ReportController.php');

$postController = new PostController();
$statsController = new StatsController();
$reportController = new ReportController();

// Vérifier et créer les colonnes manquantes si nécessaire
$alterations = [];
if (method_exists($reportController, 'checkAndCreateMissingColumns')) {
    $alterations = $reportController->checkAndCreateMissingColumns();
}

// Traiter les actions de bannissement
if (isset($_GET['action']) && $_GET['action'] === 'toggle_ban_post' && isset($_GET['post_id']) && isset($_GET['status'])) {
    $id = (int)$_GET['post_id'];
    $status = (int)$_GET['status']; // 1 for ban (hide), 0 for unban (visible)
    $success = $postController->togglePostHiddenStatus($id, $status);
    
    // Redirection pour éviter la resoumission
    $redirectUrl = 'dashboard.php';
    if (isset($_GET['page'])) {
        $redirectUrl .= '?page=' . $_GET['page'];
    }
    header('Location: ' . $redirectUrl);
    exit();
}

// Récupérer la page courante depuis l'URL
$currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($currentPage < 1) $currentPage = 1;

// Récupérer les posts avec pagination (10 par page) - Utiliser la version admin
$postsData = $postController->getPostsPaginatedAdmin($currentPage, 10);
$posts = $postsData['posts'];
$totalPosts = $postsData['totalPosts'];
$totalPages = $postsData['totalPages'];

// Calculer le début et la fin de l'affichage
if ($totalPosts > 0) {
    $startPost = (($currentPage - 1) * 10) + 1;
    $endPost = min($currentPage * 10, $totalPosts);
} else {
    $startPost = 0;
    $endPost = 0;
}

// Pour la compatibilité avec l'ancien code
$list = $posts;
$postCount = $totalPosts;

// Récupérer les statistiques du dashboard
$dashboardStats = $statsController->getDashboardStats();

// Récupérer les données pour les charts
$monthlyActivity = $statsController->getMonthlyActivity();
$popularPosts = $statsController->getPopularPosts();
$weeklyActivity = $statsController->getWeeklyActivity();
$responseRate = $statsController->getResponseRate();

// Récupérer les statistiques de rating
$topRatedPosts = $statsController->getTopRatedPosts();
$ratingStats = $statsController->getRatingStats();
$ratingDistribution = $statsController->getRatingDistribution();

// Récupérer les statistiques de likes/dislikes
$likeDislikeStats = $statsController->getLikeDislikeStats();
$mostLikedPosts = $statsController->getMostLikedPosts(5);
$mostControversialPosts = $statsController->getMostControversialPosts(5);
$likeDislikeActivity = $statsController->getLikeDislikeActivity();
$mostDislikedPosts = $statsController->getMostDislikedPosts(5);
$bestRatioPosts = $statsController->getBestRatioPosts(5);

// Récupérer les signalements masqués - AVEC GESTION D'ERREUR
try {
    $hiddenPosts = $reportController->getHiddenPosts();
    $hiddenComments = $reportController->getHiddenComments();
    $hiddenPostsCount = count($hiddenPosts);
    $hiddenCommentsCount = count($hiddenComments);
    $totalHidden = $hiddenPostsCount + $hiddenCommentsCount;
} catch (Exception $e) {
    error_log("Erreur lors de la récupération des signalements: " . $e->getMessage());
    $hiddenPosts = [];
    $hiddenComments = [];
    $hiddenPostsCount = 0;
    $hiddenCommentsCount = 0;
    $totalHidden = 0;
}

// Préparer les données pour le Chart d'Activité Mensuelle
$monthlyLabels = [];
$monthlyPostsData = [];
$monthlyCommentsData = [];
$monthlyRepliesData = [];

foreach ($monthlyActivity as $month) {
    $monthlyLabels[] = $month['month_name'];
    $monthlyPostsData[] = $month['post_count'];
    $monthlyCommentsData[] = $month['comment_count'];
    $monthlyRepliesData[] = $month['reply_count'];
}

// Préparer les données pour le Chart des Posts Populaires
$popularLabels = [];
$popularData = [];

foreach ($popularPosts as $post) {
    $popularLabels[] = strlen($post['title']) > 20 ? substr($post['title'], 0, 20) . '...' : $post['title'];
    $popularData[] = $post['total_comments'];
}

// Préparer les données pour le Chart d'Activité Hebdomadaire
$weeklyLabels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$weeklyData = [0, 0, 0, 0, 0, 0, 0];

$daysMap = [
    'Monday' => 0, 'Tuesday' => 1, 'Wednesday' => 2, 'Thursday' => 3,
    'Friday' => 4, 'Saturday' => 5, 'Sunday' => 6
];

foreach ($weeklyActivity as $day) {
    if (isset($daysMap[$day['day_name']])) {
        $weeklyData[$daysMap[$day['day_name']]] = $day['activity_count'];
    }
}

// Préparer les données pour le Chart du Taux de Réponse
$responseLabels = [];
$responseTotalComments = [];
$responseReplies = [];
$responseRates = [];

foreach ($responseRate as $month) {
    $responseLabels[] = $month['month_name'];
    $responseTotalComments[] = $month['total_comments'];
    $responseReplies[] = $month['replies_count'];
    $rate = $month['total_comments'] > 0 ? round(($month['replies_count'] / $month['total_comments']) * 100) : 0;
    $responseRates[] = $rate;
}

// Préparer les données pour le Chart des Ratings
$topRatedLabels = [];
$topRatedData = [];
$topRatedCounts = [];

foreach ($topRatedPosts as $post) {
    $topRatedLabels[] = strlen($post['title']) > 15 ? substr($post['title'], 0, 15) . '...' : $post['title'];
    $topRatedData[] = (float)$post['rating'];
    $topRatedCounts[] = (int)$post['rating_count'];
}

// Préparer les données pour le Chart de Distribution des Notes
$ratingDistLabels = [];
$ratingDistData = [];

foreach ($ratingDistribution as $dist) {
    $ratingDistLabels[] = $dist['rating_range'];
    $ratingDistData[] = $dist['post_count'];
}

// Préparer les données pour le Chart des Likes/Dislikes
$likeDislikeActivityLabels = [];
$likeDislikeLikesData = [];
$likeDislikeDislikesData = [];

foreach ($likeDislikeActivity as $activity) {
    $likeDislikeActivityLabels[] = $activity['month_name'];
    $likeDislikeLikesData[] = $activity['total_likes'] ?? 0;
    $likeDislikeDislikesData[] = $activity['total_dislikes'] ?? 0;
}

// Préparer les données pour le Chart des Posts les Plus Likés
$mostLikedLabels = [];
$mostLikedLikesData = [];
$mostLikedDislikesData = [];

foreach ($mostLikedPosts as $post) {
    $mostLikedLabels[] = strlen($post['title']) > 20 ? substr($post['title'], 0, 20) . '...' : $post['title'];
    $mostLikedLikesData[] = $post['likes_count'] ?? 0;
    $mostLikedDislikesData[] = $post['dislikes_count'] ?? 0;
}

// Préparer les données pour le Chart des Posts Controversés
$controversialLabels = [];
$controversialLikesData = [];
$controversialDislikesData = [];

foreach ($mostControversialPosts as $post) {
    $controversialLabels[] = strlen($post['title']) > 20 ? substr($post['title'], 0, 20) . '...' : $post['title'];
    $controversialLikesData[] = $post['likes_count'] ?? 0;
    $controversialDislikesData[] = $post['dislikes_count'] ?? 0;
}

// Vérifier si on doit afficher les charts (paramètre GET)
$showCharts = isset($_GET['charts']) && $_GET['charts'] === '1';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Dashboard - FESTIVO FORUM</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="assets/img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="assets/css/styledash.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* STYLE DE PAGINATION POUR LE DASHBOARD - COULEUR ROUGE */
        .dashboard-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 2rem 0;
            padding: 1.5rem;
            background: #2D3748;
            border-radius: 10px;
            border: 1px solid #4A5568;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .pagination-container {
            display: flex;
            gap: 0.5rem;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .pagination-page {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pagination-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.6rem 0.9rem;
            min-width: 42px;
            background: #4A5568;
            border: 1px solid #4A5568;
            color: #CBD5E0;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .pagination-link:hover {
            background: #E53E3E; /* ROUGE au lieu de bleu */
            border-color: #E53E3E;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(229, 62, 62, 0.2); /* Ombre rouge */
        }

        .pagination-link.active {
            background: #E53E3E; /* ROUGE au lieu de bleu */
            border-color: #E53E3E;
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(229, 62, 62, 0.3); /* Ombre rouge */
        }

        .pagination-link.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: #2D3748;
            border-color: #4A5568;
            color: #718096;
        }

        .pagination-link.disabled:hover {
            transform: none;
            background: #2D3748;
            border-color: #4A5568;
            box-shadow: none;
        }

        .pagination-ellipsis {
            padding: 0.6rem;
            color: #A0AEC0;
            font-weight: bold;
            font-size: 1rem;
        }

        .pagination-info {
            padding: 0.8rem 1.2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            color: #A0AEC0;
            font-size: 0.9rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .pagination-info i {
            color: #E53E3E; /* ROUGE au lieu de bleu */
        }

        .pagination-info span {
            color: #E53E3E; /* ROUGE au lieu de bleu */
            font-weight: 600;
            margin: 0 2px;
        }

        .pagination-info .text-info {
            color: #F56565; /* Rouge plus clair pour le contraste */
        }

        /* Style pour la navigation */
        .pagination-prev,
        .pagination-next {
            display: inline-flex;
            align-items: center;
            padding: 0.6rem 1.2rem;
            background: #4A5568;
            border: 1px solid #4A5568;
            color: #CBD5E0;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .pagination-prev:hover:not(.disabled),
        .pagination-next:hover:not(.disabled) {
            background: #E53E3E; /* ROUGE au lieu de bleu */
            border-color: #E53E3E;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(229, 62, 62, 0.2); /* Ombre rouge */
        }

        .pagination-prev.disabled,
        .pagination-next.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: #2D3748;
            border-color: #4A5568;
            color: #718096;
        }

        .pagination-prev i,
        .pagination-next i {
            font-size: 0.8rem;
        }

        /* Style pour les étoiles de rating */
        .rating-stars {
            color: #FFD700;
            font-size: 0.9rem;
        }
        
        .rating-value {
            font-weight: bold;
            color: #FFD700;
        }
        
        .rating-count {
            color: #A0AEC0;
            font-size: 0.8rem;
        }

        /* Styles pour les likes/dislikes */
        .like-badge {
            background: #198754;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .dislike-badge {
            background: #dc3545;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .ld-ratio-bar {
            width: 100%;
            height: 4px;
            background: #dc3545;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 3px;
        }
        
        .ld-ratio-fill {
            height: 100%;
            background: #198754;
        }

        /* Nouveaux styles pour les statistiques de rating */
        .stats-card-rating {
            border-left: 4px solid #FFD700 !important;
        }
        
        .stats-card-likes {
            border-left: 4px solid #198754 !important;
        }
        
        .stats-card-dislikes {
            border-left: 4px solid #dc3545 !important;
        }
        
        .rating-badge {
            background: linear-gradient(45deg, #FFD700, #FFA500);
            color: #1a202c;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
        }

        /* Badge pour posts masqués */
        .hidden-badge {
            background: linear-gradient(45deg, #dc3545, #c82333);
            color: white;
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 8px;
            margin-left: 5px;
        }

        /* Style pour les lignes masquées */
        .hidden-row {
            opacity: 0.7;
            background: rgba(220, 53, 69, 0.1) !important;
        }

        .hidden-row td {
            color: #A0AEC0 !important;
        }

        /* Alert pour modifications de base de données */
        .db-alert {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }

        /* Styles pour les charts */
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        /* Style pour les icônes like/dislike */
        .like-icon {
            color: #198754;
        }
        
        .dislike-icon {
            color: #dc3545;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .dashboard-pagination {
                flex-direction: column;
                gap: 1.5rem;
                padding: 1.2rem;
            }
            
            .pagination-container {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .pagination-info {
                text-align: center;
                width: 100%;
            }
            
            .pagination-prev,
            .pagination-next {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
            }
            
            .pagination-link {
                padding: 0.5rem 0.8rem;
                min-width: 38px;
                font-size: 0.85rem;
            }
            
            .chart-container {
                height: 250px;
            }
        }

        @media (max-width: 576px) {
            .pagination-container {
                gap: 0.3rem;
            }
            
            .pagination-prev,
            .pagination-next {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
            
            .pagination-link {
                padding: 0.4rem 0.6rem;
                min-width: 35px;
                font-size: 0.8rem;
            }
            
            .pagination-info {
                font-size: 0.8rem;
                padding: 0.6rem 1rem;
            }
            
            .chart-container {
                height: 200px;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid position-relative d-flex p-0">
        <!-- Spinner Start -->
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
        <!-- Spinner End -->

        <!-- Sidebar Start -->
        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="dashboard.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-chart-line me-2"></i>FESTIVO DASH</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fa fa-user text-white"></i>
                        </div>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0">Admin</h6>
                        <span class="text-light">Administrateur</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="dashboard.php" class="nav-item nav-link <?= !$showCharts ? 'active' : '' ?>">
                        <i class="fa fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="dashboard.php?charts=1" class="nav-item nav-link <?= $showCharts ? 'active' : '' ?>">
                        <i class="fa fa-chart-bar me-2"></i>Charts
                    </a>
                    <!-- AJOUT: Lien vers les Signalements -->
                    <a href="dashboard_reports.php" class="nav-item nav-link">
                        <i class="fa fa-flag me-2"></i>Signalements
                        <?php if ($totalHidden > 0): ?>
                            <span class="badge bg-danger rounded-pill ms-1"><?= $totalHidden ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="dashboard_comments.php" class="nav-item nav-link">
                        <i class="fa fa-comments me-2"></i>Commentaires
                    </a>
                    <a href="../FrontOffice/index.php" class="nav-item nav-link">
                        <i class="fa fa-globe me-2"></i>Front Office
                    </a>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->

        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="dashboard.php" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-chart-line"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa fa-bell me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Notifications</span>
                            <span class="badge bg-danger rounded-pill notification-badge"><?= $totalHidden ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="dashboard_reports.php" class="dropdown-item">
                                <div class="d-flex align-items-center">
                                    <i class="fa fa-flag text-danger me-2"></i>
                                    <div class="ms-2">
                                        <h6 class="fw-normal mb-0"><?= $hiddenPostsCount ?> posts masqués</h6>
                                        <h6 class="fw-normal mb-0"><?= $hiddenCommentsCount ?> commentaires masqués</h6>
                                        <small>Cliquez pour gérer</small>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-lg-2" style="width: 40px; height: 40px;">
                                <i class="fa fa-user text-white"></i>
                            </div>
                            <span class="d-none d-lg-inline-flex">Administrateur</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-user me-2"></i>Mon Profil
                            </a>
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-cog me-2"></i>Paramètres
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item">
                                <i class="fa fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Alertes de modifications de base de données -->
            <?php if (!empty($alterations) && count($alterations) > 0): ?>
            <div class="container-fluid pt-4 px-4">
                <div class="alert alert-info alert-dismissible fade show db-alert" role="alert">
                    <h5 class="alert-heading"><i class="fa fa-database me-2"></i>Mise à jour de la base de données</h5>
                    <p>Les colonnes suivantes ont été ajoutées :</p>
                    <ul>
                        <?php foreach ($alterations as $alteration): ?>
                            <li><?= htmlspecialchars($alteration) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="mb-0"><small>Ces modifications sont nécessaires pour le système de signalement.</small></p>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$showCharts): ?>
            <!-- Dashboard Normal (Statistics + Posts) -->
            
            <!-- Statistics Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-file-alt fa-3x text-primary"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Posts</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['total_posts'] ?></h4>
                                <?php if ($hiddenPostsCount > 0): ?>
                                    <small class="text-danger">
                                        <i class="fa fa-eye-slash"></i> <?= $hiddenPostsCount ?> masqué(s)
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-check-circle fa-3x text-success"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Posts Aujourd'hui</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['today_posts'] ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-users fa-3x text-info"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Auteurs Uniques</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['unique_authors'] ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-comments fa-3x text-warning"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Commentaires</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['total_comments'] + $dashboardStats['total_replies'] ?></h4>
                                <?php if ($hiddenCommentsCount > 0): ?>
                                    <small class="text-danger">
                                        <i class="fa fa-eye-slash"></i> <?= $hiddenCommentsCount ?> masqué(s)
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- STATISTIQUES DE RATING -->
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card stats-card-rating">
                            <i class="fa fa-star fa-3x text-warning"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Note Moyenne</p>
                                <h4 class="mb-0 text-white">
                                    <?= number_format($ratingStats['average_rating'], 1) ?>
                                    <span class="rating-stars">★</span>
                                </h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-star-half-alt fa-3x text-info"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Votes</p>
                                <h4 class="mb-0 text-white"><?= $ratingStats['total_votes'] ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-fire fa-3x text-danger"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Posts Notés</p>
                                <h4 class="mb-0 text-white"><?= $ratingStats['rated_posts'] ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-trophy fa-3x text-success"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Meilleure Note</p>
                                <h4 class="mb-0 text-white">
                                    <?= number_format($ratingStats['max_rating'], 1) ?>
                                    <span class="rating-stars">★</span>
                                </h4>
                            </div>
                        </div>
                    </div>
                    
                    <!-- STATISTIQUES DE LIKES/DISLIKES -->
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card stats-card-likes">
                            <i class="fa fa-thumbs-up fa-3x text-success"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Likes</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['total_likes'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card stats-card-dislikes">
                            <i class="fa fa-thumbs-down fa-3x text-danger"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Total Dislikes</p>
                                <h4 class="mb-0 text-white"><?= $dashboardStats['total_dislikes'] ?? 0 ?></h4>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-balance-scale fa-3x text-info"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Ratio L/D</p>
                                <h4 class="mb-0 text-white">
                                    <?php 
                                    $totalVotes = ($dashboardStats['total_likes'] ?? 0) + ($dashboardStats['total_dislikes'] ?? 0);
                                    if ($totalVotes > 0) {
                                        $ratio = round((($dashboardStats['total_likes'] ?? 0) / $totalVotes) * 100, 1);
                                        echo $ratio . '%';
                                    } else {
                                        echo '0%';
                                    }
                                    ?>
                                </h4>
                                <small class="text-light">
                                    <?= $likeDislikeStats['positive_posts'] ?> posts positifs
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-sm-6 col-xl-3">
                        <div class="bg-secondary rounded d-flex align-items-center justify-content-between p-4 hover-lift stats-card">
                            <i class="fa fa-trophy fa-3x text-warning"></i>
                            <div class="ms-3 text-end">
                                <p class="mb-2 text-light">Post le plus Liké</p>
                                <h6 class="mb-0 text-white" style="font-size: 0.9rem;">
                                    <?= htmlspecialchars($likeDislikeStats['most_liked_post_title']) ?>
                                </h6>
                                <small class="text-success">
                                    <?= $likeDislikeStats['most_liked_post_count'] ?> likes
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Statistics End -->

            <!-- Posts Table Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h5 class="mb-1 text-white">
                                <i class="fa fa-list me-2 text-primary"></i>Gestion des Posts
                            </h5>
                            <p class="mb-0 text-light">
                                Total: <span class="text-primary fw-bold"><?= $totalPosts ?></span> post(s) | 
                                Affichage: <span class="text-warning fw-bold"><?= $startPost ?>-<?= $endPost ?></span> | 
                                Page: <span class="text-info fw-bold"><?= $currentPage ?>/<?= $totalPages ?></span>
                                <?php if ($hiddenPostsCount > 0): ?>
                                    | <span class="text-danger fw-bold"><i class="fa fa-eye-slash"></i> <?= $hiddenPostsCount ?> masqué(s)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div>
                            <a href="dashboard_reports.php" class="btn btn-danger btn-lg me-2">
                                <i class="fa fa-flag me-2"></i>Signalements (<?= $totalHidden ?>)
                            </a>
                            <a href="dashboard.php?charts=1" class="btn btn-primary btn-lg">
                                <i class="fa fa-chart-bar me-2"></i>Voir les Charts
                            </a>
                        </div>
                    </div>

                    <!-- Filtres et Recherche -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" class="form-control bg-dark border-0 text-light" placeholder="Rechercher..." id="tableSearch">
                                <button class="btn btn-primary" type="button">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div> 
                        </div>
                        <div class="col-md-6 text-end">
                            <div class="btn-group">
                                <button class="btn btn-outline-light active" data-filter="all">Tous</button>
                                <button class="btn btn-outline-light" data-filter="recent">Récents</button>
                                <button class="btn btn-outline-light" data-filter="popular">Populaires</button>
                                <button class="btn btn-outline-warning" data-filter="rated">Notés</button>
                                <button class="btn btn-outline-success" data-filter="liked">Les + Likés</button>
                                <button class="btn btn-outline-danger" data-filter="disliked">Les + Dislikés</button>
                                <button class="btn btn-outline-info" data-filter="controversial">Controversés</button>
                                <button class="btn btn-outline-danger" data-filter="hidden">Masqués</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <?php if (!empty($posts)): ?>
                            <table class="table table-hover align-middle mb-0" id="postsTable">
                                <thead class="bg-dark">
                                    <tr>
                                        <th class="text-primary">ID</th>
                                        <th class="text-primary">Titre</th>
                                        <th class="text-primary">Image</th>
                                        <th class="text-primary">Contenu</th>
                                        <th class="text-primary">Date</th>
                                        <th class="text-primary text-center">Rating</th>
                                        <th class="text-primary text-center">Likes</th>
                                        <th class="text-primary text-center">Dislikes</th>
                                        <th class="text-primary text-center">Ratio</th>
                                        <th class="text-primary text-center">Statut</th>
                                        <th class="text-primary text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Créer un tableau d'IDs de posts masqués
                                    $hiddenPostIds = [];
                                    foreach ($hiddenPosts as $hiddenPost) {
                                        if (isset($hiddenPost['post_id'])) {
                                            $hiddenPostIds[] = $hiddenPost['post_id'];
                                        }
                                    }
                                    
                                    foreach ($posts as $post): 
                                        $isHidden = in_array($post->getPostId(), $hiddenPostIds);
                                        $likes = $post->getLikesCount();
                                        $dislikes = $post->getDislikesCount();
                                        $totalLD = $likes + $dislikes;
                                        $likePercentage = $totalLD > 0 ? round(($likes / $totalLD) * 100) : 0;
                                    ?>
                                        <tr class="post-row <?= $isHidden ? 'hidden-row' : '' ?>" 
                                            data-rating="<?= $post->getRating() ?>" 
                                            data-rating-count="<?= $post->getRatingCount() ?>"
                                            data-likes="<?= $likes ?>"
                                            data-dislikes="<?= $dislikes ?>"
                                            data-date="<?= strtotime($post->getCreatedAt()) ?>"
                                            data-hidden="<?= $isHidden ? 'true' : 'false' ?>">
                                            <td class="text-light fw-bold">#<?= htmlspecialchars($post->getPostId()) ?></td>
                                            <td class="text-light">
                                                <div class="d-flex align-items-center">
                                                    <i class="fa fa-file-text text-primary me-2"></i>
                                                    <?= htmlspecialchars($post->getTitle()) ?>
                                                    <?php if ($isHidden): ?>
                                                        <span class="hidden-badge">MASQUÉ</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="text-light">
                                                <?php 
                                                    $img = $post->getImageUrl();
                                                    if ($img):
                                                ?>
                                                    <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($post->getTitle()) ?>" style="max-width:90px; max-height:70px; border-radius:6px; object-fit:cover; border:1px solid rgba(255,255,255,0.1);">
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Aucune</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-light">
                                                <?= strlen($post->getContent()) > 80 ? 
                                                    htmlspecialchars(substr($post->getContent(), 0, 80)) . '...' : 
                                                    htmlspecialchars($post->getContent()) ?>
                                            </td>
                                            <td class="text-light">
                                                <small><?= htmlspecialchars($post->getCreatedAt()) ?></small>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($post->getRatingCount() > 0): ?>
                                                    <div class="d-flex flex-column align-items-center">
                                                        <div class="rating-stars">
                                                            <?php 
                                                            $rating = round($post->getRating());
                                                            for ($i = 1; $i <= 5; $i++): 
                                                                if ($i <= $rating): ?>
                                                                    <span class="text-warning">★</span>
                                                                <?php else: ?>
                                                                    <span class="text-secondary">★</span>
                                                                <?php endif;
                                                            endfor; 
                                                            ?>
                                                        </div>
                                                        <div>
                                                            <span class="rating-value"><?= number_format($post->getRating(), 1) ?></span>
                                                            <span class="rating-count">(<?= $post->getRatingCount() ?>)</span>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Non noté</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="like-badge">
                                                    <i class="fa fa-thumbs-up me-1"></i><?= $likes ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="dislike-badge">
                                                    <i class="fa fa-thumbs-down me-1"></i><?= $dislikes ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($totalLD > 0): ?>
                                                    <div class="d-flex flex-column align-items-center">
                                                        <small class="text-light"><?= $likePercentage ?>%</small>
                                                        <div class="ld-ratio-bar">
                                                            <div class="ld-ratio-fill" style="width: <?= $likePercentage ?>%"></div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($isHidden): ?>
                                                    <span class="badge bg-danger">
                                                        <i class="fa fa-eye-slash me-1"></i>Masqué
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <i class="fa fa-eye me-1"></i>Visible
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <!-- Bouton Voir les commentaires -->
                                                    <a href="dashboard_comments.php?post_id=<?= htmlspecialchars($post->getPostId()) ?>" 
                                                       class="btn btn-sm btn-outline-info me-1" 
                                                       title="Voir les commentaires"
                                                       data-bs-toggle="tooltip">
                                                        <i class="fa fa-comments"></i>
                                                    </a>
                                                    
                                                    <!-- Bouton Voir les détails -->
                                                    <button class="btn btn-sm btn-outline-info me-1" 
                                                onclick="viewPost(<?= htmlspecialchars($post->getPostId()) ?>, '<?= htmlspecialchars(addslashes($post->getTitle())) ?>', '<?= htmlspecialchars(addslashes($post->getContent())) ?>', '<?= htmlspecialchars($post->getCreatedAt()) ?>', <?= $post->getRating() ?>, <?= $post->getRatingCount() ?>, <?= $isHidden ? 'true' : 'false' ?>, <?= $likes ?>, <?= $dislikes ?>, '<?= htmlspecialchars($post->getImageUrl()) ?>')"
                                                            title="Voir les détails"
                                                            data-bs-toggle="tooltip">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    
                                                    <!-- Bouton Modifier -->
                                                    <a href="../FrontOffice/post/updatePost.php?post_id=<?= htmlspecialchars($post->getPostId()) ?>&from=dashboard" 
                                                       class="btn btn-sm btn-outline-warning me-1" 
                                                       title="Modifier le post"
                                                       data-bs-toggle="tooltip">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    
                                                    <!-- Bouton Restaurer/Bannir -->
                                                    <?php if ($isHidden): ?>
                                                        <a href="dashboard.php?action=toggle_ban_post&post_id=<?= htmlspecialchars($post->getPostId()) ?>&status=0&page=<?= $currentPage ?>" 
                                                           class="btn btn-sm btn-success me-1" 
                                                           title="Restaurer (Débannir) le post"
                                                           data-bs-toggle="tooltip"
                                                           onclick="return confirm('Restaurer ce post ? Il sera visible à nouveau.')">
                                                            <i class="fa fa-undo"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="dashboard.php?action=toggle_ban_post&post_id=<?= htmlspecialchars($post->getPostId()) ?>&status=1&page=<?= $currentPage ?>" 
                                                           class="btn btn-sm btn-outline-danger me-1" 
                                                           title="Bannir (Masquer) le post"
                                                           data-bs-toggle="tooltip"
                                                           onclick="return confirm('Bannir ce post ? Il ne sera plus visible publiquement.')">
                                                            <i class="fa fa-ban"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Bouton Supprimer -->
                                                    <a href="../FrontOffice/post/deletePost.php?post_id=<?= htmlspecialchars($post->getPostId()) ?>&from=dashboard"  
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Supprimer le post"
                                                       data-bs-toggle="tooltip"
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce post ?')">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <?php if ($currentPage > 1): ?>
                                    <i class="fa fa-exclamation-triangle fa-5x text-warning mb-4"></i>
                                    <h4 class="text-white mb-3">Aucun post sur cette page</h4>
                                    <p class="text-light mb-4">Retournez à la <a href="dashboard.php?page=1" class="text-info">première page</a></p>
                                    <a href="dashboard.php?page=1" class="btn btn-primary btn-lg">
                                        <i class="fa fa-arrow-left me-2"></i>Page 1
                                    </a>
                                <?php else: ?>
                                    <i class="fa fa-file-alt fa-5x text-primary mb-4"></i>
                                    <h4 class="text-white mb-3">Aucun post trouvé</h4>
                                    <p class="text-light mb-4">Commencez par créer votre premier post pour enrichir votre forum !</p>
                                    <a href="../FrontOffice/post/addPost.php" class="btn btn-primary btn-lg">
                                        <i class="fa fa-plus me-2"></i>Créer le premier post
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- PAGINATION INFÉRIEURE SEULEMENT - STYLE DASHBOARD EN ROUGE -->
                    <?php if ($totalPages > 1): ?>
                    <div class="dashboard-pagination mt-4">
                        <div class="pagination-container">
                            <!-- Bouton précédent -->
                            <?php if ($currentPage > 1): ?>
                                <a href="dashboard.php?page=<?php echo $currentPage - 1; ?>" class="pagination-prev">
                                    <i class="fa fa-chevron-left me-2"></i>Précédent
                                </a>
                            <?php else: ?>
                                <span class="pagination-prev disabled">
                                    <i class="fa fa-chevron-left me-2"></i>Précédent
                                </span>
                            <?php endif; ?>
                            
                            <!-- Pages -->
                            <?php 
                            $startPage = max(1, $currentPage - 2);
                            $endPage = min($totalPages, $currentPage + 2);
                            
                            if ($startPage > 1): ?>
                                <div class="pagination-page">
                                    <a href="dashboard.php?page=1" class="pagination-link">
                                        1
                                    </a>
                                </div>
                                <?php if ($startPage > 2): ?>
                                    <span class="pagination-ellipsis">...</span>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <?php if ($i == $currentPage): ?>
                                    <div class="pagination-page">
                                        <span class="pagination-link active">
                                            <i class="fa fa-circle me-1" style="font-size: 0.6rem;"></i><?php echo $i; ?>
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <div class="pagination-page">
                                        <a href="dashboard.php?page=<?php echo $i; ?>" class="pagination-link">
                                            <?php echo $i; ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <span class="pagination-ellipsis">...</span>
                                <?php endif; ?>
                                <div class="pagination-page">
                                    <a href="dashboard.php?page=<?php echo $totalPages; ?>" class="pagination-link">
                                        <?php echo $totalPages; ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Bouton suivant -->
                            <?php if ($currentPage < $totalPages): ?>
                                <a href="dashboard.php?page=<?php echo $currentPage + 1; ?>" class="pagination-next">
                                    Suivant<i class="fa fa-chevron-right ms-2"></i>
                                </a>
                            <?php else: ?>
                                <span class="pagination-next disabled">
                                    Suivant<i class="fa fa-chevron-right ms-2"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="pagination-info">
                            <i class="fa fa-chart-bar me-2" style="color: #E53E3E;"></i>
                            Page <span style="color: #E53E3E;"><?php echo $currentPage; ?></span> sur 
                            <span style="color: #E53E3E;"><?php echo $totalPages; ?></span> | 
                            Posts <span style="color: #F56565;"><?php echo $startPost; ?>-<?php echo $endPost; ?></span> sur 
                            <span style="color: #F56565;"><?php echo $totalPosts; ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Posts Table End -->

            <?php else: ?>
            <!-- Charts Section (quand on clique sur le bouton Charts) -->
            
            <!-- Charts Header -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <h5 class="mb-1 text-white">
                                <i class="fa fa-chart-bar me-2 text-primary"></i>Statistiques du Forum
                            </h5>
                            <p class="mb-0 text-light">Visualisation des données d'activité</p>
                        </div>
                        <div>
                            <a href="dashboard_reports.php" class="btn btn-danger btn-lg me-2">
                                <i class="fa fa-flag me-2"></i>Signalements (<?= $totalHidden ?>)
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-light btn-lg">
                                <i class="fa fa-arrow-left me-2"></i>Retour au Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Section Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <!-- Chart 1: Monthly Activity -->
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-chart-line me-2 text-primary"></i>Activité Mensuelle
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="monthlyActivityChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Chart 2: Popular Posts -->
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-fire me-2 text-primary"></i>Posts les Plus Populaires
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="popularPostsChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Chart 3: Weekly Activity -->
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-calendar me-2 text-primary"></i>Activité par Jour
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="weeklyActivityChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Chart 4: Response Rate -->
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-reply me-2 text-primary"></i>Taux de Réponse
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="responseRateChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Chart 5: Top Rated Posts -->
                    <?php if (!empty($topRatedPosts)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-star me-2 text-warning"></i>Posts les Mieux Notés
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="topRatedChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chart 6: Rating Distribution -->
                    <?php if (!empty($ratingDistribution)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-chart-pie me-2 text-info"></i>Distribution des Notes
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="ratingDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chart 7: Like/Dislike Activity -->
                    <?php if (!empty($likeDislikeActivity)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-chart-line me-2 text-success"></i>Activité Likes/Dislikes
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="likeDislikeActivityChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chart 8: Most Liked Posts -->
                    <?php if (!empty($mostLikedPosts)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-thumbs-up me-2 text-success"></i>Posts les Plus Likés
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="mostLikedPostsChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chart 9: Most Controversial Posts -->
                    <?php if (!empty($mostControversialPosts)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-balance-scale me-2 text-warning"></i>Posts Controversés
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="controversialPostsChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Chart 10: Best Ratio Posts -->
                    <?php if (!empty($bestRatioPosts)): ?>
                    <div class="col-sm-12 col-xl-6">
                        <div class="bg-secondary rounded h-100 p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="mb-0 text-white">
                                    <i class="fa fa-percentage me-2 text-info"></i>Meilleur Ratio L/D
                                </h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="bestRatioChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Charts Section End -->

            <?php endif; ?>
        </div>
        <!-- Content End -->
    </div>

    <!-- Modal pour voir les détails du post -->
    <div id="postModal" class="modal fade" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-secondary text-white">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title">
                        <i class="fa fa-file-text text-primary me-2"></i>Détails du Post
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <!-- Le contenu sera inséré ici par JavaScript -->
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa fa-times me-2"></i>Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Template Javascript -->
    <script src="assets/js/scriptdash.js"></script>
    
    <!-- Script pour les charts -->
    <script>
    // Données des charts
    const monthlyChartData = {
        labels: <?= json_encode($monthlyLabels) ?>,
        posts: <?= json_encode($monthlyPostsData) ?>,
        comments: <?= json_encode($monthlyCommentsData) ?>,
        replies: <?= json_encode($monthlyRepliesData) ?>
    };
    
    const popularChartData = {
        labels: <?= json_encode($popularLabels) ?>,
        data: <?= json_encode($popularData) ?>
    };
    
    const weeklyChartData = {
        labels: <?= json_encode($weeklyLabels) ?>,
        data: <?= json_encode($weeklyData) ?>
    };
    
    const responseRateChartData = {
        labels: <?= json_encode($responseLabels) ?>,
        totalComments: <?= json_encode($responseTotalComments) ?>,
        replies: <?= json_encode($responseReplies) ?>,
        rates: <?= json_encode($responseRates) ?>
    };
    
    const topRatedChartData = {
        labels: <?= json_encode($topRatedLabels) ?>,
        ratings: <?= json_encode($topRatedData) ?>,
        counts: <?= json_encode($topRatedCounts) ?>
    };
    
    const ratingDistributionChartData = {
        labels: <?= json_encode($ratingDistLabels) ?>,
        data: <?= json_encode($ratingDistData) ?>
    };
    
    const likeDislikeActivityData = {
        labels: <?= json_encode($likeDislikeActivityLabels) ?>,
        likes: <?= json_encode($likeDislikeLikesData) ?>,
        dislikes: <?= json_encode($likeDislikeDislikesData) ?>
    };
    
    const mostLikedPostsData = {
        labels: <?= json_encode($mostLikedLabels) ?>,
        likes: <?= json_encode($mostLikedLikesData) ?>,
        dislikes: <?= json_encode($mostLikedDislikesData) ?>
    };
    
    const controversialPostsData = {
        labels: <?= json_encode($controversialLabels) ?>,
        likes: <?= json_encode($controversialLikesData) ?>,
        dislikes: <?= json_encode($controversialDislikesData) ?>
    };

    function viewPost(id, title, content, createdAt, rating, ratingCount, isHidden, likesCount, dislikesCount, imageUrl) {
        const modalContent = document.getElementById('modalContent');
        
        // Générer les étoiles
        let starsHtml = '';
        const roundedRating = Math.round(rating);
        for (let i = 1; i <= 5; i++) {
            if (i <= roundedRating) {
                starsHtml += '<span class="text-warning">★</span>';
            } else {
                starsHtml += '<span class="text-secondary">★</span>';
            }
        }
        
        const statusBadge = isHidden ? 
            '<span class="badge bg-danger ms-2"><i class="fa fa-eye-slash me-1"></i>MASQUÉ</span>' : 
            '<span class="badge bg-success ms-2"><i class="fa fa-eye me-1"></i>VISIBLE</span>';
        
        // Calculer le ratio like/dislike
        const totalLD = likesCount + dislikesCount;
        const likePercentage = totalLD > 0 ? Math.round((likesCount / totalLD) * 100) : 0;
        const dislikePercentage = totalLD > 0 ? 100 - likePercentage : 0;
        
        // Déterminer la tendance
        let trend = '';
        let trendClass = '';
        if (totalLD > 0) {
            if (likePercentage > 60) {
                trend = '<span class="text-success"><i class="fa fa-thumbs-up"></i> Majorité positive</span>';
                trendClass = 'text-success';
            } else if (dislikePercentage > 60) {
                trend = '<span class="text-danger"><i class="fa fa-thumbs-down"></i> Majorité négative</span>';
                trendClass = 'text-danger';
            } else {
                trend = '<span class="text-warning"><i class="fa fa-balance-scale"></i> Équilibré</span>';
                trendClass = 'text-warning';
            }
        }
        
        const imageBlock = imageUrl ? `
            <div class="text-center mb-3">
                <img src="${imageUrl}" alt="${title}" style="max-width:60%;max-height:320px;border-radius:12px;object-fit:contain;">
            </div>
        ` : '';

        modalContent.innerHTML = `
            <div class="post-details">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong class="text-primary">ID:</strong> 
                        <span class="text-light badge bg-dark">#${id}</span>
                        ${statusBadge}
                    </div>
                    <div class="col-md-6">
                        <strong class="text-primary">Date:</strong> 
                        <span class="text-light">${createdAt}</span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong class="text-primary">Titre:</strong> 
                        <h6 class="text-light mt-1">${title}</h6>
                    </div>
                    <div class="col-md-6">
                        <strong class="text-primary">Rating:</strong> 
                        <div class="mt-1">
                            <div class="rating-stars" style="font-size: 1.2rem;">
                                ${starsHtml}
                            </div>
                            <div class="mt-1">
                                <span class="text-warning fw-bold">${rating.toFixed(1)}</span>
                                <span class="text-light">/5.0 (${ratingCount} vote${ratingCount > 1 ? 's' : ''})</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong class="text-primary">Likes:</strong> 
                        <div class="mt-2">
                            <span class="like-badge" style="font-size: 1.1rem;">
                                <i class="fa fa-thumbs-up me-1"></i>${likesCount}
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <strong class="text-primary">Dislikes:</strong> 
                        <div class="mt-2">
                            <span class="dislike-badge" style="font-size: 1.1rem;">
                                <i class="fa fa-thumbs-down me-1"></i>${dislikesCount}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <strong class="text-primary">Ratio Likes/Dislikes:</strong> 
                        <div class="mt-2">
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar bg-success" style="width: ${likePercentage}%">
                                    ${likePercentage}% Likes
                                </div>
                                <div class="progress-bar bg-danger" style="width: ${dislikePercentage}%">
                                    ${dislikePercentage}% Dislikes
                                </div>
                            </div>
                            <div class="mt-2 ${trendClass}">
                                ${trend}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <strong class="text-primary">Contenu:</strong> 
                    ${imageBlock}
                    <div class="mt-2 p-3 bg-dark rounded text-light" style="min-height: 100px;">${content}</div>
                </div>
                <div class="text-center mt-4">
                    <a href="dashboard_comments.php?post_id=${id}" class="btn btn-info me-2">
                        <i class="fa fa-comments me-2"></i>Voir les commentaires
                    </a>
                    <a href="../FrontOffice/post/updatePost.php?post_id=${id}&from=dashboard" class="btn btn-warning me-2">
                        <i class="fa fa-edit me-2"></i>Modifier
                    </a>
                    ${isHidden ? 
                        `<a href="dashboard_reports.php?action=restore_post&post_id=${id}" class="btn btn-success me-2">
                            <i class="fa fa-undo me-2"></i>Restaurer
                        </a>` : ''
                    }
                </div>
            </div>
        `;
        
        const modal = new bootstrap.Modal(document.getElementById('postModal'));
        modal.show();
    }

    // Initialisation des charts
    function initCharts() {
        console.log('Initializing charts...');
        
        // Chart 1: Monthly Activity
        const monthlyCtx = document.getElementById('monthlyActivityChart');
        if (monthlyCtx) {
            new Chart(monthlyCtx, {
                type: 'bar',
                data: {
                    labels: monthlyChartData.labels,
                    datasets: [
                        {
                            label: 'Posts',
                            data: monthlyChartData.posts,
                            backgroundColor: 'rgba(13, 110, 253, 0.8)',
                            borderColor: '#0d6efd',
                            borderWidth: 2,
                            borderRadius: 6,
                            borderSkipped: false,
                        },
                        {
                            label: 'Commentaires',
                            data: monthlyChartData.comments,
                            backgroundColor: 'rgba(32, 201, 151, 0.8)',
                            borderColor: '#20c997',
                            borderWidth: 2,
                            borderRadius: 6,
                            borderSkipped: false,
                        },
                        {
                            label: 'Réponses',
                            data: monthlyChartData.replies,
                            backgroundColor: 'rgba(255, 193, 7, 0.8)',
                            borderColor: '#ffc107',
                            borderWidth: 2,
                            borderRadius: 6,
                            borderSkipped: false,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12,
                                    family: "'Open Sans', sans-serif",
                                    weight: '500'
                                },
                                padding: 15,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#0d6efd',
                            borderWidth: 2,
                            cornerRadius: 8,
                            padding: 12,
                            displayColors: true,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            boxPadding: 6
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        },
                        x: {
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        }
                    },
                    animation: {
                        duration: 1200,
                        easing: 'easeOutQuart',
                        delay: (context) => {
                            let delay = 0;
                            if (context.type === 'data' && context.mode === 'default') {
                                delay = context.dataIndex * 50;
                            }
                            return delay;
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        }

        // Chart 2: Popular Posts
        const popularCtx = document.getElementById('popularPostsChart');
        if (popularCtx) {
            new Chart(popularCtx, {
                type: 'pie',
                data: {
                    labels: popularChartData.labels,
                    datasets: [{
                        data: popularChartData.data,
                        backgroundColor: [
                            'rgba(13, 110, 253, 0.8)',
                            'rgba(32, 201, 151, 0.8)',
                            'rgba(255, 193, 7, 0.8)',
                            'rgba(13, 202, 240, 0.8)',
                            'rgba(108, 117, 125, 0.8)'
                        ],
                        borderColor: '#2a3038',
                        borderWidth: 3,
                        hoverOffset: 20,
                        hoverBorderWidth: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif",
                                    weight: '500'
                                },
                                padding: 15,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#0d6efd',
                            borderWidth: 2,
                            cornerRadius: 8,
                            padding: 12,
                            displayColors: true,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 1500,
                        easing: 'easeOutQuart',
                        animateRotate: true,
                        animateScale: true
                    },
                    interaction: {
                        intersect: false
                    }
                }
            });
        }

        // Chart 3: Weekly Activity
        const weeklyCtx = document.getElementById('weeklyActivityChart');
        if (weeklyCtx) {
            new Chart(weeklyCtx, {
                type: 'bar',
                data: {
                    labels: weeklyChartData.labels,
                    datasets: [{
                        label: 'Activité',
                        data: weeklyChartData.data,
                        backgroundColor: 'rgba(13, 110, 253, 0.8)',
                        borderColor: '#0d6efd',
                        borderWidth: 2,
                        borderRadius: 6,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#0d6efd',
                            borderWidth: 2,
                            cornerRadius: 8,
                            padding: 12,
                            displayColors: true,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            boxPadding: 6
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        },
                        x: {
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        }
                    },
                    animation: {
                        duration: 1200,
                        easing: 'easeOutQuart',
                        delay: (context) => {
                            let delay = 0;
                            if (context.type === 'data' && context.mode === 'default') {
                                delay = context.dataIndex * 50;
                            }
                            return delay;
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    }
                }
            });
        }

        // Chart 4: Response Rate
        const responseCtx = document.getElementById('responseRateChart');
        if (responseCtx) {
            new Chart(responseCtx, {
                type: 'line',
                data: {
                    labels: responseRateChartData.labels,
                    datasets: [
                        {
                            label: 'Commentaires',
                            data: responseRateChartData.totalComments,
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 3,
                            pointBackgroundColor: '#0d6efd',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        },
                        {
                            label: 'Réponses',
                            data: responseRateChartData.replies,
                            borderColor: '#20c997',
                            backgroundColor: 'rgba(32, 201, 151, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 3,
                            pointBackgroundColor: '#20c997',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        },
                        {
                            label: 'Taux (%)',
                            data: responseRateChartData.rates,
                            borderColor: '#ffc107',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 3,
                            borderDash: [5, 5],
                            pointBackgroundColor: '#ffc107',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12,
                                    family: "'Open Sans', sans-serif",
                                    weight: '500'
                                },
                                padding: 15,
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(42, 48, 56, 0.95)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#0d6efd',
                            borderWidth: 2,
                            cornerRadius: 8,
                            padding: 12,
                            displayColors: true,
                            titleFont: {
                                size: 14,
                                weight: 'bold'
                            },
                            bodyFont: {
                                size: 13
                            },
                            boxPadding: 6,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label.includes('Taux')) {
                                        return `${label}: ${context.raw}%`;
                                    }
                                    return `${label}: ${context.raw}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        },
                        x: {
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11,
                                    family: "'Open Sans', sans-serif"
                                },
                                padding: 8
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false,
                                lineWidth: 1
                            }
                        }
                    },
                    animation: {
                        duration: 1500,
                        easing: 'easeOutQuart'
                    },
                    interaction: {
                        intersect: false,
                        mode: 'nearest'
                    }
                }
            });
        }

        // Chart 5: Top Rated Posts
        const topRatedCtx = document.getElementById('topRatedChart');
        if (topRatedCtx) {
            new Chart(topRatedCtx, {
                type: 'bar',
                data: {
                    labels: topRatedChartData.labels,
                    datasets: [
                        {
                            label: 'Note moyenne',
                            data: topRatedChartData.ratings,
                            backgroundColor: 'rgba(255, 215, 0, 0.7)',
                            borderColor: 'rgba(255, 215, 0, 1)',
                            borderWidth: 2,
                            borderRadius: 4,
                        },
                        {
                            label: 'Nombre de votes',
                            data: topRatedChartData.counts,
                            backgroundColor: 'rgba(255, 140, 0, 0.5)',
                            borderColor: 'rgba(255, 140, 0, 1)',
                            borderWidth: 1,
                            type: 'line',
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 5,
                            title: {
                                display: true,
                                text: 'Note (0-5)',
                                color: '#fff'
                            },
                            ticks: {
                                color: '#fff'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        },
                        y1: {
                            position: 'right',
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Nombre de votes',
                                color: '#fff'
                            },
                            ticks: {
                                color: '#fff'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        },
                        x: {
                            ticks: {
                                color: '#fff'
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#fff'
                            }
                        }
                    }
                }
            });
        }

        // Chart 6: Rating Distribution
        const ratingDistCtx = document.getElementById('ratingDistributionChart');
        if (ratingDistCtx) {
            new Chart(ratingDistCtx, {
                type: 'pie',
                data: {
                    labels: ratingDistributionChartData.labels,
                    datasets: [{
                        data: ratingDistributionChartData.data,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(255, 159, 64, 0.8)',
                            'rgba(255, 205, 86, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(153, 102, 255, 0.8)'
                        ],
                        borderColor: [
                            'rgb(255, 99, 132)',
                            'rgb(255, 159, 64)',
                            'rgb(255, 205, 86)',
                            'rgb(75, 192, 192)',
                            'rgb(54, 162, 235)',
                            'rgb(153, 102, 255)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
        }

        // Chart 7: Like/Dislike Activity
        const likeDislikeCtx = document.getElementById('likeDislikeActivityChart');
        if (likeDislikeCtx) {
            new Chart(likeDislikeCtx, {
                type: 'line',
                data: {
                    labels: likeDislikeActivityData.labels,
                    datasets: [
                        {
                            label: 'Likes',
                            data: likeDislikeActivityData.likes,
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2,
                        },
                        {
                            label: 'Dislikes',
                            data: likeDislikeActivityData.dislikes,
                            borderColor: '#dc3545',
                            backgroundColor: 'rgba(220, 53, 69, 0.1)',
                            fill: true,
                            tension: 0.4,
                            borderWidth: 2,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    }
                }
            });
        }

        // Chart 8: Most Liked Posts
        const mostLikedCtx = document.getElementById('mostLikedPostsChart');
        if (mostLikedCtx) {
            new Chart(mostLikedCtx, {
                type: 'bar',
                data: {
                    labels: mostLikedPostsData.labels,
                    datasets: [
                        {
                            label: 'Likes',
                            data: mostLikedPostsData.likes,
                            backgroundColor: '#198754',
                            borderColor: '#198754',
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Dislikes',
                            data: mostLikedPostsData.dislikes,
                            backgroundColor: '#dc3545',
                            borderColor: '#dc3545',
                            borderWidth: 1,
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            stacked: false,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            stacked: false,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                },
                                maxRotation: 45,
                                minRotation: 45
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12
                                }
                            }
                        }
                    }
                }
            });
        }

        // Chart 9: Most Controversial Posts
        const controversialCtx = document.getElementById('controversialPostsChart');
        if (controversialCtx && controversialPostsData.labels.length > 0) {
            new Chart(controversialCtx, {
                type: 'bar',
                data: {
                    labels: controversialPostsData.labels,
                    datasets: [
                        {
                            label: 'Likes',
                            data: controversialPostsData.likes,
                            backgroundColor: '#198754',
                            borderColor: '#198754',
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Dislikes',
                            data: controversialPostsData.dislikes,
                            backgroundColor: '#dc3545',
                            borderColor: '#dc3545',
                            borderWidth: 1,
                            borderRadius: 4,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            stacked: false,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        },
                        x: {
                            stacked: false,
                            ticks: {
                                color: '#fff',
                                font: {
                                    size: 11
                                },
                                maxRotation: 45,
                                minRotation: 45
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)',
                                drawBorder: false
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12
                                }
                            }
                        }
                    }
                }
            });
        }
        
        console.log('All charts initialized');
    }

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        // Spinner
        setTimeout(function() {
            document.getElementById('spinner').classList.remove('show');
        }, 100);

        // Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Recherche en temps réel
        const tableSearch = document.getElementById('tableSearch');
        if (tableSearch) {
            tableSearch.addEventListener('input', function() {
                const searchText = this.value.toLowerCase();
                const rows = document.querySelectorAll('.post-row');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchText) ? '' : 'none';
                });
            });
        }

        // Filtrage des posts
        const filterButtons = document.querySelectorAll('[data-filter]');
        filterButtons.forEach(button => {
            button.addEventListener('click', function() {
                // Retirer la classe active de tous les boutons
                filterButtons.forEach(btn => btn.classList.remove('active'));
                // Ajouter la classe active au bouton cliqué
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const rows = document.querySelectorAll('.post-row');
                const now = Math.floor(Date.now() / 1000);
                const weekAgo = now - (7 * 24 * 60 * 60); // 7 jours en secondes
                
                rows.forEach(row => {
                    let show = true;
                    const rating = parseFloat(row.getAttribute('data-rating'));
                    const ratingCount = parseInt(row.getAttribute('data-rating-count'));
                    const likes = parseInt(row.getAttribute('data-likes'));
                    const dislikes = parseInt(row.getAttribute('data-dislikes'));
                    const postDate = parseInt(row.getAttribute('data-date'));
                    const isHidden = row.getAttribute('data-hidden') === 'true';
                    
                    switch(filter) {
                        case 'all':
                            show = true;
                            break;
                        case 'recent':
                            show = postDate >= weekAgo;
                            break;
                        case 'popular':
                            show = ratingCount >= 3;
                            break;
                        case 'rated':
                            show = ratingCount > 0;
                            break;
                        case 'liked':
                            show = likes >= 3;
                            break;
                        case 'disliked':
                            show = dislikes >= 2;
                            break;
                        case 'controversial':
                            show = likes > 0 && dislikes > 0 && Math.abs(likes - dislikes) <= 2;
                            break;
                        case 'hidden':
                            show = isHidden;
                            break;
                    }
                    
                    row.style.display = show ? '' : 'none';
                });
            });
        });

        // Initialiser les charts si on est dans la section charts
        if (window.location.search.includes('charts=1')) {
            // Attendre un peu pour que le DOM soit complètement chargé
            setTimeout(initCharts, 300);
        }
    });
    </script>
</body>
</html>