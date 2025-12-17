<?php
// Afficher toutes les erreurs pour debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /user/view/backoffice/login.php');
    exit();
}

// Inclure les fichiers nécessaires
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/User.php');
include_once(__DIR__ . '/../../controller/UserController.php');

// Initialiser le contrôleur
$userController = new UserController();

// Paramètres de pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 8; // 8 utilisateurs par page
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Paramètres de filtrage (optionnels pour futures fonctionnalités)
$status = isset($_GET['status']) ? $_GET['status'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';

// Construire les filtres
$filters = [];
if (!empty($search)) $filters['search'] = $search;
if (!empty($status)) $filters['status'] = $status;
if (!empty($role)) $filters['role'] = $role;

// Récupérer les utilisateurs avec pagination et filtres
$usersData = $userController->getUsersWithFilters($filters, $page, $perPage);
$users = $usersData['users'];
$totalUsers = $usersData['total'];
$totalPages = $usersData['totalPages'];
$currentPage = $usersData['page'];

// Récupérer tous les utilisateurs pour les statistiques
$allUsers = $userController->getAllUsers();

// Récupérer l'admin connecté
$adminUser = $userController->getUserById((int)$_SESSION['user_id']);

// Calcul des statistiques
$totalAllUsers = count($allUsers);
$adminUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'admin'; 
}));
$standardUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'user'; 
}));

// Récupérer les inscriptions des 7 derniers jours
$recentRegistrations = $userController->getRegistrationsByDay(7);
$newUsers = 0;
foreach ($recentRegistrations as $registration) {
    $newUsers += $registration['count'];
}

// Inscriptions d'aujourd'hui
$todayCount = 0;
if (count($recentRegistrations) > 0) {
    $todayCount = end($recentRegistrations)['count'];
}

// Fonction pour obtenir l'avatar
function getAvatar($user) {
    $avatarPath = $user['avatar'] ?? '';
    $defaultAvatar = '/user/public/uploads/avatars/default-avatar.png';
    
    if (!empty($avatarPath) && file_exists($_SERVER['DOCUMENT_ROOT'] . $avatarPath)) {
        return $avatarPath;
    } else {
        return $defaultAvatar;
    }
}

// Fonction pour obtenir l'initiale du nom
function getInitial($name) {
    return strtoupper(substr($name, 0, 1));
}

// Fonction pour obtenir la couleur selon le rôle
function getRoleColor($role) {
    switch($role) {
        case 'admin':
            return '#eb1616'; // Rouge
        case 'user':
            return '#20c997'; // Vert
        default:
            return '#6c7293'; // Gris
    }
}

// Fonction pour obtenir la couleur selon le statut
function getStatusColor($status) {
    return $status == 1 ? '#28a745' : '#dc3545';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>user - Galerie des Utilisateurs</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="/user/private/img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="/user/private/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="/user/private/css/style.css" rel="stylesheet">

    <style>
        :root {
            --primary: #eb1616;
            --secondary: #1a1d2d;
            --dark: #0f1015;
            --light: #8b8d9c;
            --card-bg: #1e212e;
            --border-color: #2a2d3e;
        }
        
        /* User Card Styles */
        .user-grid {
            padding: 1rem 0 2rem 0;
        }
        
        .user-card {
            background: var(--card-bg);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            height: 100%;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .user-card:hover {
            transform: translateY(-5px);
            border-color: rgba(235, 22, 22, 0.3);
            box-shadow: 0 10px 25px rgba(235, 22, 22, 0.1);
        }
        
        .avatar-container {
            position: relative;
            padding-top: 2rem;
            margin-bottom: 1rem;
        }
        
        .card-avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            display: block;
            margin: 0 auto;
            background: var(--card-bg);
        }
        
        .avatar-initial {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #eb1616 0%, #ff6b6b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 32px;
            margin: 0 auto;
            border: 3px solid var(--primary);
        }
        
        .user-card:hover .card-avatar,
        .user-card:hover .avatar-initial {
            transform: scale(1.05);
        }
        
        .card-content {
            padding: 0 1.5rem 1.5rem 1.5rem;
            text-align: center;
        }
        
        .user-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #fff;
            line-height: 1.3;
        }
        
        .user-email {
            color: var(--light);
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .user-meta {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 1.5rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.5rem 0.8rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            font-size: 0.85rem;
        }
        
        .meta-label {
            color: var(--light);
        }
        
        .meta-value {
            font-weight: 600;
        }
        
        .btn-view {
            background: var(--primary);
            border: none;
            color: white;
            padding: 0.6rem 1.5rem;
            border-radius: 5px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            width: 100%;
            justify-content: center;
            font-size: 0.9rem;
        }
        
        .btn-view:hover {
            background: #d41414;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(235, 22, 22, 0.3);
        }
        
        /* Pagination Styles */
        .pagination-container {
            padding: 2rem 0;
            margin-top: 1rem;
        }
        
        .page-link {
            background: var(--secondary);
            border-color: #444;
            color: white;
            padding: 0.5rem 1rem;
            margin: 0 3px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .page-link:hover {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            transform: translateY(-2px);
        }
        
        .page-item.active .page-link {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            box-shadow: 0 2px 5px rgba(235, 22, 22, 0.3);
        }
        
        .page-item.disabled .page-link {
            opacity: 0.5;
            cursor: not-allowed;
            background: var(--dark);
            border-color: #444;
            color: #8a8fa3;
        }
        
        /* Stats Cards */
        .stats-grid {
            padding-bottom: 1.5rem;
        }
        
        .stat-card {
            background: var(--secondary);
            border-radius: 10px;
            padding: 1.25rem;
            border-left: 4px solid var(--primary);
            height: 100%;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-icon {
            font-size: 1.8rem;
            color: var(--primary);
            margin-bottom: 0.8rem;
        }
        
        .stat-number {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
            color: #fff;
        }
        
        .stat-label {
            color: var(--light);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Empty State */
        .empty-state {
            padding: 3rem 2rem;
            text-align: center;
            background: var(--secondary);
            border-radius: 15px;
            border: 2px dashed rgba(255, 255, 255, 0.1);
            margin: 2rem 0;
        }
        
        .empty-icon {
            font-size: 3.5rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
        }
        
        /* Header custom */
        .page-header {
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 0.25rem;
        }
        
        .page-subtitle {
            color: #8a8fa3;
            font-size: 0.9rem;
        }
        
        /* Improved spacing */
        .user-card-container {
            padding-top: 1rem;
        }
        
        .user-card-inner {
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .card-top-spacing {
            padding-top: 1.5rem;
        }
        
        .card-bottom-spacing {
            padding-bottom: 1.5rem;
        }
        
        /* Admin avatar fix */
        .admin-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50% !important;
            object-fit: cover;
            border: 2px solid var(--primary);
        }
        
        .sidebar .admin-avatar {
            width: 45px;
            height: 45px;
        }
        
        .navbar-nav .admin-avatar {
            width: 45px;
            height: 45px;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in {
            animation: fadeInUp 0.5s ease-out forwards;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .user-grid .col-xl-3 {
                flex: 0 0 33.333%;
                max-width: 33.333%;
            }
        }
        
        @media (max-width: 992px) {
            .user-grid .col-xl-3 {
                flex: 0 0 50%;
                max-width: 50%;
            }
            
            .card-avatar,
            .avatar-initial {
                width: 80px;
                height: 80px;
                font-size: 28px;
            }
        }
        
        @media (max-width: 768px) {
            .user-grid .col-xl-3 {
                flex: 0 0 100%;
                max-width: 100%;
            }
            
            .card-content {
                padding: 0 1.25rem 1.25rem 1.25rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .user-name {
                font-size: 1.1rem;
            }
        }
        
        @media (max-width: 576px) {
            .user-grid {
                padding: 0.5rem 0 1.5rem 0;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .card-avatar,
            .avatar-initial {
                width: 70px;
                height: 70px;
                font-size: 24px;
            }
            
            .avatar-container {
                padding-top: 1.5rem;
            }
        }
        
        /* Better card spacing */
        .row.g-4 {
            --bs-gutter-y: 1.5rem;
        }
        
        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        
        .status-inactive {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        /* Role badges */
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .role-admin {
            background: rgba(235, 22, 22, 0.1);
            color: #eb1616;
            border: 1px solid rgba(235, 22, 22, 0.3);
        }
        
        .role-user {
            background: rgba(32, 201, 151, 0.1);
            color: #20c997;
            border: 1px solid rgba(32, 201, 151, 0.3);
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
                <a href="/user/view/backoffice/admin.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-user-edit me-2"></i>user</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <?php if (!empty($adminUser['avatar'])): ?>
                            <img src="<?= getAvatar($adminUser) ?>" alt="Admin Avatar" class="admin-avatar">
                        <?php else: ?>
                            <div class="rounded-circle d-flex align-items-center justify-content-center" 
                                 style="width: 45px; height: 45px; background: linear-gradient(135deg, #eb1616 0%, #ff6b6b 100%); color: white; font-weight: bold; font-size: 18px;">
                                <?= getInitial($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0"><?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?></h6>
                        <span>Administrateur</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="/user/view/backoffice/admin.php" class="nav-item nav-link">
                        <i class="fa fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="/user/view/backoffice/utilisateurs.php" class="nav-item nav-link active">
                        <i class="fa fa-users me-2"></i>Utilisateurs
                    </a>
                    <a href="/user/public/index.php" class="nav-item nav-link">
                        <i class="fa fa-home me-2"></i>Retour au Site
                    </a>
                </div>
            </nav>
        </div>
        <!-- Sidebar End -->

        <!-- Content Start -->
        <div class="content">
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="/user/view/backoffice/utilisateurs.php" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-users"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <form class="d-none d-md-flex ms-4" method="GET" action="">
                    <input type="hidden" name="page" value="1">
                    <?php if (!empty($status)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                    <?php if (!empty($role)): ?><input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>"><?php endif; ?>
                    <input class="form-control bg-dark border-0" 
                           type="search" 
                           name="search" 
                           placeholder="Rechercher un utilisateur..."
                           value="<?= htmlspecialchars($search) ?>"
                           aria-label="Rechercher">
                </form>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="fa fa-bell me-lg-2"></i>
                            <span class="d-none d-lg-inline-flex">Notifications</span>
                            <span class="badge bg-danger ms-1"><?= $newUsers ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="#" class="dropdown-item">
                                <h6 class="fw-normal mb-0"><?= $newUsers ?> nouveaux utilisateurs</h6>
                                <small>7 derniers jours</small>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item">
                                <h6 class="fw-normal mb-0">Total: <?= $totalAllUsers ?> utilisateurs</h6>
                                <small>Système</small>
                            </a>
                            <hr class="dropdown-divider">
                            <a href="#" class="dropdown-item">
                                <h6 class="fw-normal mb-0"><?= $todayCount ?> inscriptions aujourd'hui</h6>
                                <small>Date du jour</small>
                            </a>
                        </div>
                    </div>
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <?php if (!empty($adminUser['avatar'])): ?>
                                <img src="<?= getAvatar($adminUser) ?>" alt="Admin Avatar" 
                                     class="admin-avatar me-lg-2">
                            <?php else: ?>
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-lg-2" 
                                     style="width: 45px; height: 45px; background: linear-gradient(135deg, #eb1616 0%, #ff6b6b 100%); color: white; font-weight: bold; font-size: 18px;">
                                    <?= getInitial($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
                                </div>
                            <?php endif; ?>
                            <span class="d-none d-lg-inline-flex"><?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="/user/view/backoffice/admin_profile.php" class="dropdown-item">
                                <i class="fa fa-user me-2"></i>Mon Profil
                            </a>
                            <a href="/user/view/backoffice/utilisateurs.php" class="dropdown-item">
                                <i class="fa fa-users me-2"></i>Voir les Utilisateurs
                            </a>
                            <a href="/user/public/index.php" class="dropdown-item">
                                <i class="fa fa-home me-2"></i>Retour au Site
                            </a>
                            <hr class="dropdown-divider">
                            <a href="/user/view/backoffice/logout.php" class="dropdown-item">
                                <i class="fa fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Header Section -->
            <div class="container-fluid pt-4 px-4">
                <div class="page-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-users fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h1 class="page-title mb-1">Galerie des Utilisateurs</h1>
                                    <p class="page-subtitle mb-0">
                                        Explorez notre communauté de <?= $totalAllUsers ?> membres
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="/user/view/backoffice/admin.php" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-2"></i>Retour au Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="container-fluid px-4 mb-4">
                <div class="row g-4 stats-grid">
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card animate-fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-number" id="totalUsers"><?= $totalAllUsers ?></div>
                            <div class="stat-label">Utilisateurs Totaux</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card animate-fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="stat-number"><?= $adminUsers ?></div>
                            <div class="stat-label">Administrateurs</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card animate-fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="stat-number"><?= $newUsers ?></div>
                            <div class="stat-label">Nouveaux (7j)</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card animate-fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div class="stat-number"><?= $todayCount ?></div>
                            <div class="stat-label">Inscriptions Aujourd'hui</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Grid -->
            <div class="container-fluid px-4">
                <div class="bg-secondary rounded p-4">
                    <?php if (!empty($search)): ?>
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-search me-2"></i>
                        Résultats de recherche pour "<?= htmlspecialchars($search) ?>"
                        <a href="utilisateurs.php" class="btn btn-sm btn-outline-light ms-3">
                            <i class="fas fa-times me-1"></i>Effacer la recherche
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Information sur la pagination -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <span class="text-white-50">
                                Page <?= $currentPage ?> sur <?= $totalPages ?> - 
                                <?= $totalUsers ?> utilisateur(s) trouvé(s)
                            </span>
                        </div>
                        <?php if ($totalUsers > 0): ?>
                        <div class="text-white-50">
                            <i class="fas fa-info-circle me-1"></i>
                            Affichage <?= (($currentPage - 1) * $perPage) + 1 ?>-<?= min($currentPage * $perPage, $totalUsers) ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Grille des utilisateurs -->
                    <div class="user-grid">
                        <?php if (empty($users)): ?>
                            <div class="empty-state animate-fade-in">
                                <div class="empty-icon">
                                    <i class="fas fa-user-slash"></i>
                                </div>
                                <h3 class="text-light mb-3">Aucun utilisateur trouvé</h3>
                                <p class="text-light mb-4">
                                    <?php if (!empty($search)): ?>
                                        Aucun utilisateur ne correspond à votre recherche.
                                    <?php else: ?>
                                        Il n'y a pas encore d'utilisateurs inscrits.
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="row g-4">
                                <?php foreach($users as $index => $user): ?>
                                <div class="col-xl-3 col-lg-4 col-md-6 user-card-container">
                                    <div class="user-card animate-fade-in">
                                        <div class="avatar-container">
                                            <?php if (!empty($user['avatar'])): ?>
                                                <img src="<?= getAvatar($user) ?>" alt="Avatar" class="card-avatar">
                                            <?php else: ?>
                                                <div class="avatar-initial">
                                                    <?= getInitial($user['nom']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="card-content">
                                            <h3 class="user-name">
                                                <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
                                            </h3>
                                            
                                            <div class="user-email" title="<?= htmlspecialchars($user['email']) ?>">
                                                <i class="fas fa-envelope me-1"></i>
                                                <?= htmlspecialchars($user['email']) ?>
                                            </div>
                                            
                                            <div class="user-meta">
                                                <div class="meta-item">
                                                    <span class="meta-label">Rôle:</span>
                                                    <span class="role-badge <?= $user['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                                        <?= htmlspecialchars($user['role']) ?>
                                                    </span>
                                                </div>
                                                
                                                <div class="meta-item">
                                                    <span class="meta-label">Statut:</span>
                                                    <span class="status-badge <?= $user['etat'] == 1 ? 'status-active' : 'status-inactive' ?>">
                                                        <?php if ($user['etat'] == 1): ?>
                                                            <i class="fas fa-check-circle me-1"></i>Actif
                                                        <?php else: ?>
                                                            <i class="fas fa-ban me-1"></i>Inactif
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                                
                                                <?php if (isset($user['date_creation'])): ?>
                                                <div class="meta-item">
                                                    <span class="meta-label">Inscrit:</span>
                                                    <span class="meta-value">
                                                        <?= date('d/m/Y', strtotime($user['date_creation'])) ?>
                                                    </span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <a href="/user/view/backoffice/view_user.php?id=<?= $user['id_user'] ?>" 
                                               class="btn-view">
                                                <i class="fas fa-eye me-2"></i>Voir le profil
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination-container">
                        <nav aria-label="Navigation des pages">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
                                <div class="text-white-50 mb-3 mb-md-0">
                                    Affichage de <?= (($currentPage - 1) * $perPage) + 1 ?> à <?= min($currentPage * $perPage, $totalUsers) ?> 
                                    sur <?= $totalUsers ?> utilisateur(s)
                                </div>
                                
                                <ul class="pagination mb-0">
                                    <!-- Bouton Précédent -->
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $currentPage - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="Précédent">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    
                                    <!-- Pages -->
                                    <?php 
                                    $startPage = max(1, $currentPage - 2);
                                    $endPage = min($totalPages, $currentPage + 2);
                                    
                                    if ($startPage > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=1<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">1</a>
                                        </li>
                                        <?php if ($startPage > 2): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <!-- Dernière page -->
                                    <?php if ($endPage < $totalPages): ?>
                                        <?php if ($endPage < $totalPages - 1): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $totalPages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
                                                <?= $totalPages ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Bouton Suivant -->
                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $currentPage + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="Suivant">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">user</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Galerie des Utilisateurs - <?= $totalAllUsers ?> membres
                        </div>
                    </div>
                </div>
            </div>
            <!-- Footer End -->
        </div>
        <!-- Content End -->

        <!-- Back to Top -->
        <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Template Javascript -->
    <script src="/user/private/js/main.js"></script>

    <script>
        $(document).ready(function() {
            // Supprimer le spinner
            $('#spinner').remove();
            
            // Animation des nombres
            $('.stat-number').each(function() {
                const $this = $(this);
                const target = parseInt($this.text());
                if (!isNaN(target)) {
                    $this.prop('Counter', 0).animate({
                        Counter: target
                    }, {
                        duration: 1500,
                        easing: 'swing',
                        step: function(now) {
                            $this.text(Math.ceil(now));
                        }
                    });
                }
            });
            
            // Recherche en temps réel
            let searchTimeout;
            $('input[name="search"]').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    $(this).closest('form').submit();
                }, 500);
            });
            
            // Animation des cartes au chargement
            $('.animate-fade-in').each(function(index) {
                $(this).css({
                    'opacity': '0',
                    'transform': 'translateY(15px)'
                });
                
                setTimeout(() => {
                    $(this).animate({
                        opacity: 1,
                        transform: 'translateY(0)'
                    }, 300);
                }, index * 100);
            });
            
            // Mettre à jour le titre
            document.title = "user - Galerie Utilisateurs (Page " + <?= $currentPage ?> + ")";
            
            // Effet de survol amélioré
            $('.user-card').hover(
                function() {
                    $(this).css('z-index', 10);
                },
                function() {
                    $(this).css('z-index', 1);
                }
            );
        });
    </script>
</body>
</html>