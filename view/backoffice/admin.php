<?php
// Afficher toutes les erreurs pour debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Inclure les fichiers nécessaires
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/User.php');
include_once(__DIR__ . '/../../controller/UserController.php');

// Initialiser le contrôleur
$userController = new UserController();

// Paramètres de pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10; // 10 utilisateurs par page
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Paramètres de filtrage
$status = isset($_GET['status']) ? $_GET['status'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';
$dateFilter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

// Construire les filtres
$filters = [];
if (!empty($search)) $filters['search'] = $search;
if (!empty($status)) $filters['status'] = $status;
if (!empty($role)) $filters['role'] = $role;
if (!empty($dateFilter)) $filters['date_filter'] = $dateFilter;
if (!empty($sortBy)) $filters['sort'] = $sortBy;

// Récupérer les utilisateurs avec les filtres
$usersData = $userController->getUsersWithFilters($filters, $page, $perPage);

$users = $usersData['users'];
$totalUsers = $usersData['total'];
$totalPages = $usersData['totalPages'];
$currentPage = $usersData['page'];

// Récupérer tous les utilisateurs pour les statistiques (sans pagination)
$allUsers = $userController->getAllUsers();

// Récupérer l'admin connecté pour l'avatar
$adminUser = $userController->getUserById((int)$_SESSION['user_id']);

$message = '';
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

// Calcul des statistiques (utilisez $allUsers pour les stats)
$totalAllUsers = count($allUsers);
$adminUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'admin'; 
}));
$standardUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'user'; 
}));

// Statistiques supplémentaires
$activeUsers = count(array_filter($allUsers, function($user) { 
    return isset($user['etat']) && $user['etat'] == 1; 
}));
$bannedUsers = count(array_filter($allUsers, function($user) { 
    return isset($user['etat']) && $user['etat'] == 0; 
}));

// Récupérer les vraies inscriptions des 7 derniers jours
$recentRegistrations = $userController->getRegistrationsByDay(7);

// Calculer les nouveaux utilisateurs des 7 derniers jours
$newUsers = 0;
$registrationData = []; // Pour le graphique
$registrationLabels = []; // Pour le graphique

foreach ($recentRegistrations as $registration) {
    $newUsers += $registration['count'];
    $registrationData[] = $registration['count'];
    $registrationLabels[] = $registration['day'];
}

// Récupérer les inscriptions par mois (6 derniers mois)
$monthlyRegistrations = $userController->getRegistrationsByMonth(6);
$monthlyData = [];
$monthlyLabels = [];

foreach ($monthlyRegistrations as $monthly) {
    $monthlyData[] = $monthly['count'];
    $monthlyLabels[] = $monthly['month'];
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

// Fonction pour générer les options de date
function getDateFilterOptions($selected) {
    $options = [
        '' => 'Toutes les dates',
        'today' => 'Aujourd\'hui',
        'yesterday' => 'Hier',
        'this_week' => 'Cette semaine',
        'last_week' => 'Semaine précédente',
        'this_month' => 'Ce mois',
        'last_month' => 'Mois précédent',
        'last_3_months' => '3 derniers mois',
        'last_6_months' => '6 derniers mois',
        'this_year' => 'Cette année',
        'last_year' => 'Année précédente'
    ];
    
    $html = '';
    foreach ($options as $value => $label) {
        $selectedAttr = ($value == $selected) ? 'selected' : '';
        $html .= "<option value=\"$value\" $selectedAttr>$label</option>";
    }
    return $html;
}

// Fonction pour générer les options de statut
function getStatusFilterOptions($selected) {
    $options = [
        '' => 'Tous les statuts',
        'active' => 'Actifs',
        'banned' => 'Bannis'
    ];
    
    $html = '';
    foreach ($options as $value => $label) {
        $selectedAttr = ($value == $selected) ? 'selected' : '';
        $html .= "<option value=\"$value\" $selectedAttr>$label</option>";
    }
    return $html;
}

// Fonction pour générer les options de rôle
function getRoleFilterOptions($selected) {
    $options = [
        '' => 'Tous les rôles',
        'admin' => 'Administrateur',
        'user' => 'Utilisateur standard'
    ];
    
    $html = '';
    foreach ($options as $value => $label) {
        $selectedAttr = ($value == $selected) ? 'selected' : '';
        $html .= "<option value=\"$value\" $selectedAttr>$label</option>";
    }
    return $html;
}

// Fonction pour générer les options de tri
function getSortOptions($selected) {
    $options = [
        'date_desc' => 'Date (plus récent)',
        'date_asc' => 'Date (plus ancien)',
        'name_asc' => 'Nom (A-Z)',
        'name_desc' => 'Nom (Z-A)',
        'email_asc' => 'Email (A-Z)',
        'email_desc' => 'Email (Z-A)'
    ];
    
    $html = '';
    foreach ($options as $value => $label) {
        $selectedAttr = ($value == $selected) ? 'selected' : '';
        $html .= "<option value=\"$value\" $selectedAttr>$label</option>";
    }
    return $html;
}

// Construire l'URL avec les paramètres actuels (sans page)
function buildFilterUrl($exclude = []) {
    $params = [];
    if (isset($_GET['search']) && !empty($_GET['search']) && !in_array('search', $exclude)) {
        $params['search'] = $_GET['search'];
    }
    if (isset($_GET['status']) && !empty($_GET['status']) && !in_array('status', $exclude)) {
        $params['status'] = $_GET['status'];
    }
    if (isset($_GET['role']) && !empty($_GET['role']) && !in_array('role', $exclude)) {
        $params['role'] = $_GET['role'];
    }
    if (isset($_GET['date_filter']) && !empty($_GET['date_filter']) && !in_array('date_filter', $exclude)) {
        $params['date_filter'] = $_GET['date_filter'];
    }
    if (isset($_GET['sort']) && !empty($_GET['sort']) && !in_array('sort', $exclude)) {
        $params['sort'] = $_GET['sort'];
    }
    
    return empty($params) ? '' : '?' . http_build_query($params);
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
    <title>user - Dashboard Administrateur</title>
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
        
        /* Table Styles - Compatible avec utilisateurs.php */
        .table-actions .btn-info {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }

        .table-actions .btn-info:hover {
            background-color: #138496;
            border-color: #117a8b;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
            margin-right: 10px;
        }
        
        .avatar-initial {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, #ff6b6b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
            margin-right: 10px;
        }
        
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
        
        .table-actions {
            white-space: nowrap;
        }
        
        .badge-admin {
            background: var(--primary);
        }
        
        .badge-user {
            background: var(--light);
        }
        
        .message-alert {
            background: rgba(25, 135, 84, 0.1);
            border: 1px solid #198754;
            color: #198754;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .stat-icon {
            font-size: 2rem;
        }
        
        .user-row {
            transition: all 0.3s ease;
        }
        
        .user-row:hover {
            background: rgba(235, 22, 22, 0.05) !important;
            transform: translateX(5px);
        }
        
        /* Styles pour la pagination - Compatible */
        .pagination .page-link {
            border-radius: 5px;
            margin: 0 3px;
            transition: all 0.3s ease;
            background: var(--secondary);
            border-color: #444;
            color: white;
        }
        
        .pagination .page-link:hover {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            transform: translateY(-2px);
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
            color: white !important;
            box-shadow: 0 2px 5px rgba(235, 22, 22, 0.3);
        }
        
        .pagination .page-item.disabled .page-link {
            opacity: 0.5;
            cursor: not-allowed;
            background: var(--dark);
            border-color: #444;
            color: #8a8fa3;
        }
        
        .search-info {
            font-size: 0.9rem;
            color: #8a8fa3;
        }
        
        .pagination-container {
            padding: 2rem 0;
            margin-top: 1rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
        }
        
        /* Styles pour les filtres - Compatible */
        .filter-container {
            background: var(--dark);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #444;
        }
        
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            color: #8a8fa3;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
            display: block;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .active-filters {
            background: var(--secondary);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary);
        }
        
        .filter-badge {
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-right: 10px;
            margin-bottom: 5px;
        }
        
        .filter-badge .remove-filter {
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        
        .filter-badge .remove-filter:hover {
            opacity: 1;
        }
        
        .quick-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        
        .quick-stat-item {
            background: var(--dark);
            border-radius: 5px;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border: 1px solid transparent;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .quick-stat-item:hover {
            border-color: var(--primary);
            background: rgba(235, 22, 22, 0.1);
        }
        
        .quick-stat-item.active {
            background: var(--primary);
            color: white;
        }
        
        .filter-section-title {
            color: var(--primary);
            font-size: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #444;
        }
        
        /* Stats Cards - Compatible avec utilisateurs.php */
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
        
        /* Header custom - Compatible */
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
        
        /* Status badges - Compatible */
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
        
        /* Role badges - Compatible */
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
        
        @media (max-width: 768px) {
            .pagination .page-link {
                padding: 0.25rem 0.5rem;
                font-size: 0.875rem;
            }
            
            .pagination-container {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .table-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }
            
            .table-actions .btn {
                padding: 0.25rem 0.5rem;
                font-size: 0.875rem;
            }
            
            .chart-container {
                height: 250px;
            }
            
            .filter-row {
                flex-direction: column;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .filter-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }
        
        .export-btn {
            background: #20c997;
            border-color: #20c997;
            color: white;
        }
        
        .export-btn:hover {
            background: #199d76;
            border-color: #199d76;
            color: white;
        }
        
        /* Animations - Compatible */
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
        
        /* Chart Cards */
        .chart-card {
            background: var(--secondary);
            border-radius: 15px;
            padding: 1.5rem;
            height: 100%;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .chart-title {
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            margin-bottom: 1rem;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .stats-grid .col-xl-3 {
                flex: 0 0 50%;
                max-width: 50%;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid .col-xl-3 {
                flex: 0 0 100%;
                max-width: 100%;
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

        <!-- Sidebar Start - Compatible avec utilisateurs.php -->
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
                    <a href="/user/view/backoffice/admin.php" class="nav-item nav-link active">
                        <i class="fa fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="/user/view/backoffice/utilisateurs.php" class="nav-item nav-link">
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
            <!-- Navbar Start - Compatible avec utilisateurs.php -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="/user/view/backoffice/admin.php" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-user-edit"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <form class="d-none d-md-flex ms-4" method="GET" action="">
                    <input type="hidden" name="page" value="1">
                    <?php if (!empty($status)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                    <?php if (!empty($role)): ?><input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>"><?php endif; ?>
                    <?php if (!empty($dateFilter)): ?><input type="hidden" name="date_filter" value="<?= htmlspecialchars($dateFilter) ?>"><?php endif; ?>
                    <?php if (!empty($sortBy)): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sortBy) ?>"><?php endif; ?>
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

            <!-- Header Section - Compatible avec utilisateurs.php -->
            <div class="container-fluid pt-4 px-4">
                <div class="page-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center">
                                <div class="me-3">
                                    <i class="fas fa-tachometer-alt fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h1 class="page-title mb-1">Dashboard Administrateur</h1>
                                    <p class="page-subtitle mb-0">
                                        Gestion complète de <?= $totalAllUsers ?> utilisateurs
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="/user/view/backoffice/add_user.php" class="btn btn-primary me-2">
                                <i class="fas fa-user-plus me-2"></i>Ajouter un utilisateur
                            </a>
                            <a href="/user/public/index.php" class="btn btn-outline-primary">
                                <i class="fa fa-home me-2"></i>Retour au Site
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics - Compatible avec utilisateurs.php -->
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

            <!-- User Management Start -->
            <div class="container-fluid px-4">
                <div class="bg-secondary rounded p-4">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h6 class="mb-0" style="color: #fff; font-size: 1.1rem; font-weight: 600;">
                            <i class="fas fa-users-cog me-2"></i>Gestion des Utilisateurs
                        </h6>
                       
                    </div>

                    <?php if($message): ?>
                        <div class="message-alert text-start">
                            <i class="fa fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Filtres actifs -->
                    <?php if (!empty($search) || !empty($status) || !empty($role) || !empty($dateFilter) || !empty($sortBy)): ?>
                    <div class="active-filters text-start">
                        <div class="filter-section-title">Filtres actifs :</div>
                        <div>
                            <?php if (!empty($search)): ?>
                                <span class="filter-badge">
                                    Recherche : "<?= htmlspecialchars($search) ?>"
                                    <a href="<?= buildFilterUrl(['search']) ?>" class="remove-filter text-white ms-2">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($status)): ?>
                                <span class="filter-badge">
                                    Statut : <?= htmlspecialchars($status) ?>
                                    <a href="<?= buildFilterUrl(['status']) ?>" class="remove-filter text-white ms-2">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($role)): ?>
                                <span class="filter-badge">
                                    Rôle : <?= htmlspecialchars($role) ?>
                                    <a href="<?= buildFilterUrl(['role']) ?>" class="remove-filter text-white ms-2">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($dateFilter)): ?>
                                <span class="filter-badge">
                                    Date : <?= htmlspecialchars($dateFilter) ?>
                                    <a href="<?= buildFilterUrl(['date_filter']) ?>" class="remove-filter text-white ms-2">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            
                            <?php if (!empty($sortBy) && $sortBy != 'date_desc'): ?>
                                <span class="filter-badge">
                                    Tri : <?= htmlspecialchars($sortBy) ?>
                                    <a href="<?= buildFilterUrl(['sort']) ?>" class="remove-filter text-white ms-2">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </span>
                            <?php endif; ?>
                            
                            <a href="admin.php" class="btn btn-outline-danger btn-sm">
                                <i class="fa fa-times me-2"></i>Effacer tous les filtres
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Formulaire de filtrage -->
                    <div class="filter-container">
                        <form method="GET" action="" id="filterForm">
                            <input type="hidden" name="page" value="1">
                            
                            <div class="filter-row">
                                <div class="filter-group">
                                    <label for="date_filter"><i class="fa fa-calendar me-1"></i> Date de création</label>
                                    <select class="form-select bg-dark text-white border-0" id="date_filter" name="date_filter">
                                        <?= getDateFilterOptions($dateFilter) ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="status"><i class="fa fa-user-check me-1"></i> Statut</label>
                                    <select class="form-select bg-dark text-white border-0" id="status" name="status">
                                        <?= getStatusFilterOptions($status) ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="role"><i class="fa fa-user-tag me-1"></i> Rôle</label>
                                    <select class="form-select bg-dark text-white border-0" id="role" name="role">
                                        <?= getRoleFilterOptions($role) ?>
                                    </select>
                                </div>
                                
                                <div class="filter-group">
                                    <label for="sort"><i class="fa fa-sort me-1"></i> Trier par</label>
                                    <select class="form-select bg-dark text-white border-0" id="sort" name="sort">
                                        <?= getSortOptions($sortBy) ?>
                                    </select>
                                </div>
                                
                                <div class="filter-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-filter me-2"></i>Filtrer
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                                        <i class="fa fa-redo me-2"></i>Réinitialiser
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Information sur la pagination -->
                    <div class="text-start mb-3 search-info">
                        <?php if (!empty($search)): ?>
                            <i class="fa fa-search me-1"></i> 
                            Recherche : "<?= htmlspecialchars($search) ?>" - 
                        <?php endif; ?>
                        Page <?= $currentPage ?> sur <?= $totalPages ?> - 
                        <?= $totalUsers ?> utilisateur(s) trouvé(s)
                        
                        <?php if ($totalUsers > 0): ?>
                            <span class="ms-2">
                                <i class="fa fa-info-circle me-1"></i>
                                Affichage <?= (($currentPage - 1) * $perPage) + 1 ?>-<?= min($currentPage * $perPage, $totalUsers) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="table-responsive">
                        <table class="table text-start align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-white">
                                    <th scope="col">Avatar</th>
                                    <th scope="col">Utilisateur</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Rôle</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col">Date Création</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="fa fa-users fa-3x text-muted mb-3"></i>
                                            <h6 class="text-white-50">Aucun utilisateur trouvé</h6>
                                            <?php if (!empty($search) || !empty($status) || !empty($role) || !empty($dateFilter)): ?>
                                                <p class="text-white-50 mb-0">Essayez avec d'autres critères de recherche</p>
                                                <a href="admin.php" class="btn btn-outline-primary btn-sm mt-2">
                                                    <i class="fa fa-times me-2"></i>Effacer tous les filtres
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($users as $user): ?>
                                    <tr class="user-row">
                                        <td>
                                            <?php if (!empty($user['avatar'])): ?>
                                                <img src="<?= getAvatar($user) ?>" alt="Avatar" class="user-avatar">
                                            <?php else: ?>
                                                <div class="avatar-initial">
                                                    <?= getInitial($user['nom']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="text-start">
                                                <div class="fw-bold"><?= htmlspecialchars($user['nom']) ?></div>
                                                <?php if (!empty($user['prenom'])): ?>
                                                    <small class="text-white-50"><?= htmlspecialchars($user['prenom']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <span class="role-badge <?= $user['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                                <?= htmlspecialchars($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['etat'] == 1): ?>
                                                <span class="status-badge status-active">
                                                    <i class="fa fa-check-circle me-1"></i>Actif
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">
                                                    <i class="fa fa-ban me-1"></i>Inactif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= isset($user['date_creation']) ? date('d/m/Y H:i', strtotime($user['date_creation'])) : 'N/A' ?></td>
                                        <td class="table-actions">
                                            <!-- Bouton Voir -->
                                            <a href="/user/view/backoffice/view_user.php?id=<?= $user['id_user'] ?>" 
                                            class="btn btn-sm btn-info me-1"
                                            title="Voir les détails">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            
                                            <a href="/user/view/backoffice/edit_user.php?id=<?= $user['id_user'] ?>" 
                                            class="btn btn-sm btn-primary me-1"
                                            title="Modifier">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            
                                            <!-- Bouton Ban/Unban -->
                                            <?php if ($user['etat'] == 1): ?>
                                                <!-- Utilisateur actif - Bouton Ban -->
                                                <a href="/user/view/backoffice/ban_user.php?id=<?= $user['id_user'] ?>" 
                                                class="btn btn-sm btn-warning me-1"
                                                title="Bannir cet utilisateur"
                                                onclick="return confirm('Voulez-vous vraiment bannir <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ?')">
                                                    <i class="fa fa-ban"></i>
                                                </a>
                                            <?php else: ?>
                                                <!-- Utilisateur banni - Bouton Unban -->
                                                <a href="/user/view/backoffice/unban_user.php?id=<?= $user['id_user'] ?>" 
                                                class="btn btn-sm btn-success me-1"
                                                title="Débannir cet utilisateur"
                                                onclick="return confirm('Voulez-vous vraiment débannir <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ?')">
                                                    <i class="fa fa-check-circle"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="/user/view/backoffice/delete_user.php?id=<?= $user['id_user'] ?>" 
                                            class="btn btn-sm btn-danger"
                                            title="Supprimer"
                                            onclick="return confirm('Voulez-vous vraiment supprimer <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ? Cette action est irréversible.')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                                        <a class="page-link" 
                                           href="?page=<?= $currentPage - 1 ?><?= buildFilterUrl(['page']) ? str_replace('?', '&', buildFilterUrl(['page'])) : '' ?>"
                                           aria-label="Précédent">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    
                                    <!-- Pages -->
                                    <?php 
                                    $startPage = max(1, $currentPage - 2);
                                    $endPage = min($totalPages, $currentPage + 2);
                                    
                                    if ($startPage > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" 
                                               href="?page=1<?= buildFilterUrl(['page']) ? str_replace('?', '&', buildFilterUrl(['page'])) : '' ?>">1</a>
                                        </li>
                                        <?php if ($startPage > 2): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                                            <a class="page-link" 
                                               href="?page=<?= $i ?><?= buildFilterUrl(['page']) ? str_replace('?', '&', buildFilterUrl(['page'])) : '' ?>">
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
                                            <a class="page-link" 
                                               href="?page=<?= $totalPages ?><?= buildFilterUrl(['page']) ? str_replace('?', '&', buildFilterUrl(['page'])) : '' ?>">
                                                <?= $totalPages ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <!-- Bouton Suivant -->
                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" 
                                           href="?page=<?= $currentPage + 1 ?><?= buildFilterUrl(['page']) ? str_replace('?', '&', buildFilterUrl(['page'])) : '' ?>"
                                           aria-label="Suivant">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                                
                                <!-- Bouton pour effacer la recherche -->
                                <?php if (!empty($search) || !empty($status) || !empty($role) || !empty($dateFilter) || !empty($sortBy)): ?>
                                    <a href="admin.php" class="btn btn-outline-primary btn-sm mt-3 mt-md-0">
                                        <i class="fa fa-times me-2"></i>Effacer tous les filtres
                                    </a>
                                <?php endif; ?>
                            </div>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- User Management End -->

            <!-- Charts Section Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <!-- Répartition des rôles -->
                    <div class="col-sm-12 col-xl-4">
                        <div class="chart-card animate-fade-in">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="chart-title mb-0">Répartition des Rôles</h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="role-distribution"></canvas>
                            </div>
                            <div class="mt-3">
                                <small class="text-white-50">
                                    <?= $adminUsers ?> admin(s) - <?= $standardUsers ?> utilisateur(s)
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Inscriptions quotidiennes -->
                    <div class="col-sm-12 col-xl-4">
                        <div class="chart-card animate-fade-in">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="chart-title mb-0">Inscriptions des 7 derniers jours</h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="daily-registrations"></canvas>
                            </div>
                            <div class="mt-3">
                                <small class="text-white-50">
                                    Total : <?= $newUsers ?> nouvelle(s) inscription(s)
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Inscriptions mensuelles -->
                    <div class="col-sm-12 col-xl-4">
                        <div class="chart-card animate-fade-in">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <h6 class="chart-title mb-0">Inscriptions par mois (6 mois)</h6>
                            </div>
                            <div class="chart-container">
                                <canvas id="monthly-registrations"></canvas>
                            </div>
                            <div class="mt-3">
                                <small class="text-white-50">
                                    Évolution mensuelle des inscriptions
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Charts Section End -->

            <!-- Footer Start - Compatible avec utilisateurs.php -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">user</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Dashboard Administrateur - Connecté en tant que <?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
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
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Template Javascript -->
    <script src="/user/private/js/main.js"></script>

    <script>
        $(document).ready(function() {
            // Supprimer le spinner
            $('#spinner').remove();
            
            // Animation des nombres - Compatible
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
            
            // Chart for Role Distribution
            const roleCtx = document.getElementById('role-distribution').getContext('2d');
            const roleChart = new Chart(roleCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Administrateurs', 'Utilisateurs Standards'],
                    datasets: [{
                        data: [<?= $adminUsers ?>, <?= $standardUsers ?>],
                        backgroundColor: [
                            'rgba(235, 22, 22, 0.8)',
                            'rgba(108, 114, 147, 0.8)'
                        ],
                        borderColor: [
                            'rgba(235, 22, 22, 1)',
                            'rgba(108, 114, 147, 1)'
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#fff',
                                font: {
                                    size: 12
                                },
                                padding: 20
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    const value = context.parsed;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    label += value + ' utilisateur(s) (' + percentage + '%)';
                                    return label;
                                }
                            }
                        }
                    },
                    cutout: '60%'
                }
            });

            // Chart for Daily Registrations (7 derniers jours réels)
            const dailyCtx = document.getElementById('daily-registrations').getContext('2d');
            const dailyChart = new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($registrationLabels) ?>,
                    datasets: [{
                        label: 'Inscriptions',
                        data: <?= json_encode($registrationData) ?>,
                        backgroundColor: 'rgba(235, 22, 22, 0.6)',
                        borderColor: 'rgba(235, 22, 22, 1)',
                        borderWidth: 1,
                        borderRadius: 5,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                stepSize: 1,
                                callback: function(value) {
                                    if (value % 1 === 0) {
                                        return value;
                                    }
                                }
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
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
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const count = context.parsed.y;
                                    return count + ' inscription(s)';
                                }
                            }
                        }
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart'
                    }
                }
            });

            // Chart for Monthly Registrations
            const monthlyCtx = document.getElementById('monthly-registrations').getContext('2d');
            const monthlyChart = new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($monthlyLabels) ?>,
                    datasets: [{
                        label: 'Inscriptions mensuelles',
                        data: <?= json_encode($monthlyData) ?>,
                        backgroundColor: 'rgba(235, 22, 22, 0.1)',
                        borderColor: 'rgba(235, 22, 22, 1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(235, 22, 22, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: '#fff',
                                stepSize: 1
                            },
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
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
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.y + ' inscription(s)';
                                }
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    animation: {
                        duration: 2000,
                        easing: 'easeOutQuart'
                    }
                }
            });

            // Recherche en temps réel avec soumission automatique - Compatible
            let searchTimeout;
            $('input[name="search"]').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    $(this).closest('form').submit();
                }, 500);
            });
            
            // Soumettre le formulaire avec Entrée
            $('input[name="search"]').on('keypress', function(e) {
                if (e.which === 13) { // Touche Entrée
                    e.preventDefault();
                    $(this).closest('form').submit();
                }
            });
            
            // Animation pour les cartes de statistiques
            $('.stat-card').hover(
                function() {
                    $(this).css({
                        'transform': 'translateY(-5px)'
                    });
                },
                function() {
                    $(this).css({
                        'transform': 'translateY(0)'
                    });
                }
            );
            
            // Auto-submit des filtres quand ils changent
            $('#date_filter, #status, #role, #sort').change(function() {
                $('#filterForm').submit();
            });
            
            // Animation des éléments au chargement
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
        });
        
        // Fonction pour réinitialiser les filtres
        function resetFilters() {
            window.location.href = 'admin.php';
        }
    </script>
</body>
</html>