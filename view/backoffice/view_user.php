
<?php
// view_user.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();



// Inclure les fichiers nécessaires
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/User.php');
include_once(__DIR__ . '/../../controller/UserController.php');

$userController = new UserController();

// Récupérer l'admin connecté pour les informations
$adminUser = $userController->getUserById((int)$_SESSION['user_id']);

// Récupérer l'ID de l'utilisateur à afficher
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: /user/view/backoffice/admin.php?msg=ID utilisateur invalide');
    exit();
}

$user_id = (int)$_GET['id'];
$user = $userController->getUserById($user_id);

if (!$user) {
    header('Location: /user/view/backoffice/admin.php?msg=Utilisateur non trouvé');
    exit();
}

// Fonction pour obtenir l'avatar
// Fonction pour obtenir l'avatar - CORRIGÉE
// Fonction pour obtenir l'avatar - VERSION SIMPLIFIÉE
// Fonction getAvatar() simplifiée (comme dans PROJET1)
function getAvatar($user) {
    $avatarPath = $user['avatar'] ?? '';
    $defaultAvatar = '/user/public/uploads/avatars/default-avatar.png';
    
    // Logique simple : si vide, retourner défaut
    if (empty($avatarPath)) {
        return $defaultAvatar;
    }
    
    // Si c'est déjà le chemin par défaut
    if ($avatarPath === 'default-avatar.png' || 
        $avatarPath === '/user/public/uploads/avatars/default-avatar.png') {
        return $defaultAvatar;
    }
    
    // Si le chemin ne commence pas par /, ajouter le chemin
    if (strpos($avatarPath, '/') !== 0) {
        return '/user/public/uploads/avatars/' . $avatarPath;
    }
    
    // Sinon, retourner tel quel
    return $avatarPath;
}

// Fonction pour obtenir l'initiale du nom
function getInitial($name) {
    return strtoupper(substr($name, 0, 1));
}

// Formater la date
function formatDate($date) {
    if (empty($date)) return 'Non disponible';
    return date('d/m/Y à H:i', strtotime($date));
}

// Obtenir le statut textuel
function getStatusText($etat) {
    return $etat == 1 ? 'Actif' : 'Inactif';
}

// Obtenir la classe CSS pour le statut
function getStatusClass($etat) {
    return $etat == 1 ? 'badge bg-success' : 'badge bg-danger';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>user - Détails Utilisateur</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="" name="keywords">
    <meta content="" name="description">

    <!-- Favicon -->
    <link href="/user/private/img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@500;700&display=swap" rel="stylesheet"> 
    
    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="/user/private/css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="/user/private/css/style.css" rel="stylesheet">

    <style>
        .admin-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }
        
        .avatar-initial {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }
        
        .profile-container {
            background: var(--secondary);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        /* Styles pour l'avatar de l'utilisateur */
        .user-avatar-section {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--dark);
            border-radius: 10px;
        }
        
        .user-avatar-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            margin: 0 auto 15px;
            background: var(--secondary);
        }
        
        .avatar-initial-large {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 48px;
            margin: 0 auto 15px;
            border: 4px solid var(--primary);
        }
        
        .info-section {
            background: var(--dark);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-label {
            font-weight: 600;
            color: #8a8fa3;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #fff;
            font-size: 16px;
            margin-bottom: 15px;
        }
        
        .user-title {
            margin-bottom: 10px;
            color: #fff;
        }
        
        .user-subtitle {
            color: #8a8fa3;
            margin-bottom: 30px;
        }
        
        .status-badge {
            font-size: 14px;
            padding: 6px 12px;
            border-radius: 20px;
        }
        
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .info-card {
            background: var(--dark);
            border-radius: 8px;
            padding: 15px;
            border-left: 4px solid var(--primary);
        }
        
        .btn-custom {
            min-width: 120px;
        }
        
        .form-row-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
        }
        
        @media (max-width: 768px) {
            .user-avatar-preview, .avatar-initial-large {
                width: 120px;
                height: 120px;
                font-size: 36px;
            }
            
            .profile-container {
                padding: 1rem;
                margin: 10px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-custom {
                width: 100%;
                max-width: 200px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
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
                <a href="/user/view/backoffice/admin.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-user-edit me-2"></i>user</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <?php if (!empty($adminUser['avatar'])): ?>
                            <img src="<?= getAvatar($adminUser) ?>" alt="Admin Avatar" class="admin-avatar">
                        <?php else: ?>
                            <div class="avatar-initial">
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
            <!-- Navbar Start -->
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="/user/view/backoffice/admin.php" class="navbar-brand d-flex d-lg-none me-4">
                    <h2 class="text-primary mb-0"><i class="fa fa-user-edit"></i></h2>
                </a>
                <a href="#" class="sidebar-toggler flex-shrink-0">
                    <i class="fa fa-bars"></i>
                </a>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <?php if (!empty($adminUser['avatar'])): ?>
                                <img src="<?= getAvatar($adminUser) ?>" alt="Admin Avatar" class="admin-avatar me-lg-2">
                            <?php else: ?>
                                <div class="avatar-initial me-lg-2">
                                    <?= getInitial($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
                                </div>
                            <?php endif; ?>
                            <span class="d-none d-lg-inline-flex"><?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="/user/view/backoffice/admin_profile.php" class="dropdown-item">
                                <i class="fa fa-user me-2"></i>Mon Profil
                            </a>
                            <a href="/user/index.php" class="dropdown-item">
                                <i class="fa fa-home me-2"></i>Retour au Site
                            </a>
                            <a href="/user/view/backoffice/logout.php" class="dropdown-item">
                                <i class="fa fa-sign-out-alt me-2"></i>Déconnexion
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Navbar End -->

            <!-- Profile Content Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="profile-container">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h6 class="mb-0">Détails de l'utilisateur</h6>
                        <a href="/user/view/backoffice/admin.php" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-arrow-left me-2"></i>Retour au tableau
                        </a>
                    </div>

                    <!-- Avatar and Name Section -->
                   <!-- Avatar and Name Section -->
<div class="user-avatar-section">
    <h6 class="form-row-title mb-3">
        <i class="fa fa-user-circle me-2"></i>Avatar de l'utilisateur
    </h6>
    
    <?php 
    $avatarUrl = getAvatar($user);
    // TOUJOURS afficher l'image, pas l'initiale
    ?>
    
    <img src="<?= $avatarUrl ?>" alt="Avatar" class="user-avatar-preview" 
         onerror="this.onerror=null; this.src='/user/public/uploads/avatars/default-avatar.png';">
    
    <h3 class="user-title text-center"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h3>
    
    <div class="user-subtitle text-center">
        <span class="status-badge <?= getStatusClass($user['etat']) ?> me-2">
            <i class="fa fa-circle me-1"></i><?= getStatusText($user['etat']) ?>
        </span>
        <span class="status-badge badge bg-<?= $user['role'] === 'admin' ? 'primary' : 'secondary' ?>">
            <i class="fa fa-user-tag me-1"></i><?= htmlspecialchars(ucfirst($user['role'])) ?>
        </span>
    </div>
</div>

                    <!-- User Information Grid -->
                    <h6 class="form-row-title">
                        <i class="fa fa-info-circle me-2"></i>Informations personnelles
                    </h6>
                    
                    <div class="info-grid">
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-user me-2"></i>Nom
                            </div>
                            <div class="info-value"><?= htmlspecialchars($user['nom']) ?></div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-user me-2"></i>Prénom
                            </div>
                            <div class="info-value"><?= htmlspecialchars($user['prenom']) ?></div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-envelope me-2"></i>Email
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user['email']) ?>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-phone me-2"></i>Téléphone
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars($user['telephone'] ?? 'Non renseigné') ?>
                            </div>
                        </div>
                        
                        <?php if (isset($user['statut']) && !empty($user['statut'])): ?>
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-briefcase me-2"></i>Statut Professionnel
                            </div>
                            <div class="info-value">
                                <?= htmlspecialchars(ucfirst($user['statut'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-calendar-plus me-2"></i>Date de Création
                            </div>
                            <div class="info-value">
                                <?= formatDate($user['date_creation'] ?? '') ?>
                            </div>
                        </div>
                        
                        <?php if (isset($user['last_login']) && !empty($user['last_login'])): ?>
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-sign-in-alt me-2"></i>Dernière Connexion
                            </div>
                            <div class="info-value">
                                <?= formatDate($user['last_login']) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($user['date_modification']) && !empty($user['date_modification'])): ?>
                        <div class="info-card">
                            <div class="info-label">
                                <i class="fa fa-edit me-2"></i>Dernière Modification
                            </div>
                            <div class="info-value">
                                <?= formatDate($user['date_modification']) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <h6 class="form-row-title mt-4">
                        <i class="fa fa-cog me-2"></i>Actions
                    </h6>
                    
                    <div class="action-buttons">
                        <a href="/user/view/backoffice/edit_user.php?id=<?= $user['id_user'] ?>" 
                           class="btn btn-primary btn-custom">
                            <i class="fa fa-edit me-2"></i>Modifier
                        </a>
                        
                        <?php if ($user['etat'] == 1): ?>
                            <a href="/user/view/backoffice/ban_user.php?id=<?= $user['id_user'] ?>" 
                               class="btn btn-warning btn-custom"
                               onclick="return confirm('Voulez-vous vraiment bannir <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ?')">
                                <i class="fa fa-ban me-2"></i>Bannir
                            </a>
                        <?php else: ?>
                            <a href="/user/view/backoffice/unban_user.php?id=<?= $user['id_user'] ?>" 
                               class="btn btn-success btn-custom"
                               onclick="return confirm('Voulez-vous vraiment débannir <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ?')">
                                <i class="fa fa-check-circle me-2"></i>Débannir
                            </a>
                        <?php endif; ?>
                        
                        <a href="/user/view/backoffice/delete_user.php?id=<?= $user['id_user'] ?>" 
                           class="btn btn-danger btn-custom"
                           onclick="return confirm('Voulez-vous vraiment supprimer <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> ? Cette action est irréversible.')">
                            <i class="fa fa-trash me-2"></i>Supprimer
                        </a>
                    </div>
                </div>
            </div>
            <!-- Profile Content End -->

            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">user</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Visualisation utilisateur - Connecté en tant que <?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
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
            // Remove spinner
            $('#spinner').remove();
            
            // Add fade-in effect
            $('.profile-container').hide().fadeIn(500);
        });
    </script>
</body>
</html>

