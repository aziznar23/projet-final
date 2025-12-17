<?php
// admin_profile.php

// Afficher toutes les erreurs pour debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /user/view/frontoffice/login.php');
    exit();
}

// Inclure les fichiers nécessaires - chemins depuis view/backoffice/
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/user.php');
include_once(__DIR__ . '/../../controller/UserController.php');

// Initialiser le contrôleur
$userController = new UserController();

// Récupérer l'admin connecté
$user = $userController->getUserById((int)$_SESSION['user_id']);

// Récupérer les statistiques pour la sidebar
$allUsers = $userController->getAllUsers();
$totalUsers = count($allUsers);
$adminUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'admin'; 
}));
$standardUsers = count(array_filter($allUsers, function($user) { 
    return $user['role'] === 'user'; 
}));
$newUsers = count(array_filter($allUsers, function($user) { 
    return isset($user['date_creation']) && strtotime($user['date_creation']) >= strtotime('-7 days'); 
}));

$message = '';

// Traitement de l'upload d'image
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
    $uploadDir = __DIR__ . '/../../public/uploads/avatars/';
    
    // Créer le dossier s'il n'existe pas
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $fileType = $_FILES['avatar']['type'];
    
    if (in_array($fileType, $allowedTypes)) {
        $fileName = uniqid() . '_' . $_FILES['avatar']['name'];
        $uploadFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadFile)) {
            $avatarPath = '/user/public/uploads/avatars/' . $fileName;
            if ($userController->updateAvatar((int)$_SESSION['user_id'], $avatarPath)) {
                $message = "Photo de profil mise à jour avec succès !";
                $user = $userController->getUserById((int)$_SESSION['user_id']);
                // Mettre à jour la session
                $_SESSION['user_avatar'] = $avatarPath;
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
            } else {
                $message = "Erreur lors de la mise à jour de la photo.";
            }
        } else {
            $message = "Erreur lors de l'upload du fichier.";
        }
    } else {
        $message = "Type de fichier non autorisé. Formats acceptés : JPG, PNG, GIF.";
    }
}

// Traitement de la mise à jour des informations
if (isset($_POST['update_info'])) {
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $email = $_POST['email'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    
    // DEBUG: Afficher les données reçues
    error_log("Données reçues - Nom: $nom, Prénom: $prenom, Email: $email, Téléphone: $telephone");
    
    // Créer un objet User avec les nouvelles données (mot de passe vide pour ne pas le changer)
    $updatedUser = new User($nom, $email, '', $user['role'], $prenom, $telephone, $user['statut'] ?? '');
    
    if ($userController->updateUser((int)$_SESSION['user_id'], $updatedUser)) {
        $message = "Profil mis à jour avec succès !";
        // Recharger les données utilisateur
        $user = $userController->getUserById((int)$_SESSION['user_id']);
        // Mettre à jour la session
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_email'] = $user['email'];
    } else {
        $message = "Erreur lors de la mise à jour du profil.";
        
        // DEBUG: Vérifier si l'email existe déjà
        if ($userController->emailExists($email, $_SESSION['user_id'])) {
            $message .= " Cet email est déjà utilisé par un autre utilisateur.";
        }
    }
}

// Traitement de la mise à jour du mot de passe
if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($new_password !== $confirm_password) {
        $message = "Les nouveaux mots de passe ne correspondent pas.";
    } else {
        // Vérifier l'ancien mot de passe
        if (password_verify($current_password, $user['password'])) {
            // Créer un objet User avec le nouveau mot de passe
            $updatedUser = new User($user['nom'], $user['email'], $new_password, $user['role'], $user['prenom'], $user['telephone'], $user['statut'] ?? '');
            
            if ($userController->updateUser((int)$_SESSION['user_id'], $updatedUser)) {
                $message = "Mot de passe mis à jour avec succès !";
            } else {
                $message = "Erreur lors de la mise à jour du mot de passe.";
            }
        } else {
            $message = "Mot de passe actuel incorrect.";
        }
    }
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
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>user - Mon Profil</title>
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

        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            box-shadow: 0 0 20px rgba(235, 22, 22, 0.5);
        }

        .image-upload-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 40px;
            height: 40px;
            background: var(--primary);
            border: none;
            border-radius: 50%;
            color: white;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .image-upload-btn:hover {
            transform: scale(1.1);
            background: #bc1212;
        }

        .profile-card {
            background: var(--secondary);
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--primary);
        }

        .section-title {
            color: white;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 0.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }

        .info-item-with-icon {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .info-item-with-icon:hover {
            background: rgba(235, 22, 22, 0.1);
            transform: translateX(5px);
        }

        .info-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(235, 22, 22, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: var(--primary);
            font-size: 1.2rem;
        }

        .info-content {
            flex: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .info-label {
            color: var(--light);
            font-weight: 600;
            display: block;
            margin-bottom: 0.25rem;
        }

        .info-value {
            color: white;
            font-size: 1.1rem;
        }

        .edit-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.875rem;
        }

        .edit-btn:hover {
            background: #bc1212;
            transform: translateY(-2px);
        }

        .form-row {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .form-group {
            flex: 1;
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            color: white;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border-radius: 5px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.1);
            color: white;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(235, 22, 22, 0.25);
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .submit-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .submit-btn:hover {
            background: #bc1212;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(235, 22, 22, 0.3);
        }

        .cancel-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .cancel-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .hidden {
            display: none;
        }

        .error-message {
            color: #dc3545;
            margin-top: 1rem;
            padding: 0.75rem;
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid #dc3545;
            border-radius: 5px;
        }

        .success-message {
            color: #28a745;
            margin-top: 1rem;
            padding: 0.75rem;
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid #28a745;
            border-radius: 5px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem;
            background: var(--secondary);
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .profile-image-section {
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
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
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= getAvatar($user) ?>" alt="Admin Avatar" class="admin-avatar">
                        <?php else: ?>
                            <div class="avatar-initial">
                                <?= getInitial($user['prenom'] . ' ' . $user['nom']) ?>
                            </div>
                        <?php endif; ?>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h6>
                        <span>Administrateur</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="/user/view/backoffice/admin.php" class="nav-item nav-link"><i class="fa fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="/user/view/backoffice/admin.php" class="nav-item nav-link"><i class="fa fa-users me-2"></i>Utilisateurs</a>
                    <a href="/user/view/backoffice/admin_profile.php" class="nav-item nav-link active"><i class="fa fa-user me-2"></i>Mon Profil</a>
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
                <form class="d-none d-md-flex ms-4">
                    <input class="form-control bg-dark border-0" type="search" placeholder="Rechercher...">
                </form>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <?php if (!empty($user['avatar'])): ?>
                                <img src="<?= getAvatar($user) ?>" alt="Admin Avatar" class="admin-avatar me-lg-2">
                            <?php else: ?>
                                <div class="avatar-initial me-lg-2">
                                    <?= getInitial($user['prenom'] . ' ' . $user['nom']) ?>
                                </div>
                            <?php endif; ?>
                            <span class="d-none d-lg-inline-flex"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="/user/view/backoffice/admin_profile.php" class="dropdown-item">
                                <i class="fa fa-user me-2"></i>Mon Profil
                            </a>
                            <a href="/user/view/backoffice/admin.php" class="dropdown-item">
                                <i class="fa fa-users me-2"></i>Gestion Utilisateurs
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

            <!-- Profile Content Start -->
            <div class="container-fluid pt-4 px-4">
                <!-- Messages -->
                <?php if(!empty($message)): ?>
                    <div class="alert alert-<?= strpos($message, 'succès') !== false ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                        <i class="fa <?= strpos($message, 'succès') !== false ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                        <?= htmlspecialchars($message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Header Section -->
                <div class="profile-header">
                    <h1 class="text-white mb-3"><i class="fa fa-user-cog me-2"></i>Mon Profil Administrateur</h1>
                    <p class="text-white-50 mb-4">Gérez vos informations personnelles et paramètres de sécurité</p>
                </div>

                <div class="row">
                    <!-- Photo de profil -->
                    <div class="col-12">
                        <div class="profile-card text-center">
                            <h2 class="section-title"><i class="fa fa-camera me-2"></i>Photo de Profil</h2>
                            <div class="profile-image-section">
                                <img src="<?= getAvatar($user) ?>" alt="Photo de profil" class="profile-image" id="profileImage">
                                <form id="avatarForm" method="POST" enctype="multipart/form-data">
                                    <button type="button" class="image-upload-btn" onclick="document.getElementById('avatarInput').click()">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                    <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;" onchange="document.getElementById('avatarForm').submit()">
                                </form>
                            </div>
                            <p class="text-white-50 mt-3">Cliquez sur l'icône appareil photo pour changer votre photo de profil</p>
                            <small class="text-white-50">Formats acceptés : JPG, PNG, GIF - Taille max : 2MB</small>
                        </div>
                    </div>
                </div>

                <!-- Informations personnelles -->
                <div class="row">
                    <div class="col-12">
                        <div class="profile-card">
                            <h2 class="section-title"><i class="fa fa-info-circle me-2"></i>Informations Personnelles</h2>
                            <div class="info-grid">
                                <div class="info-item-with-icon">
                                    <div class="info-icon">
                                        <i class="fa fa-user"></i>
                                    </div>
                                    <div class="info-content">
                                        <div>
                                            <span class="info-label">Nom</span>
                                            <span class="info-value" id="displayNom"><?= htmlspecialchars($user['nom'] ?? 'Non renseigné') ?></span>
                                        </div>
                                        <button class="edit-btn" onclick="toggleEdit()">
                                            <i class="fa fa-edit me-1"></i>Modifier
                                        </button>
                                    </div>
                                </div>
                                <div class="info-item-with-icon">
                                    <div class="info-icon">
                                        <i class="fa fa-user"></i>
                                    </div>
                                    <div class="info-content">
                                        <div>
                                            <span class="info-label">Prénom</span>
                                            <span class="info-value" id="displayPrenom"><?= htmlspecialchars($user['prenom'] ?? 'Non renseigné') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="info-item-with-icon">
                                    <div class="info-icon">
                                        <i class="fa fa-envelope"></i>
                                    </div>
                                    <div class="info-content">
                                        <div>
                                            <span class="info-label">Email</span>
                                            <span class="info-value" id="displayEmail"><?= htmlspecialchars($user['email'] ?? 'Non renseigné') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="info-item-with-icon">
                                    <div class="info-icon">
                                        <i class="fa fa-phone"></i>
                                    </div>
                                    <div class="info-content">
                                        <div>
                                            <span class="info-label">Téléphone</span>
                                            <span class="info-value" id="displayTelephone"><?= htmlspecialchars($user['telephone'] ?? 'Non renseigné') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="info-item-with-icon">
                                    <div class="info-icon">
                                        <i class="fa fa-user-tag"></i>
                                    </div>
                                    <div class="info-content">
                                        <div>
                                            <span class="info-label">Rôle</span>
                                            <span class="info-value badge bg-primary"><?= htmlspecialchars($user['role'] ?? 'Administrateur') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Formulaire d'édition -->
                            <form id="editForm" method="POST" class="hidden mt-4">
                                <input type="hidden" name="update_info" value="1">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="editNom"><i class="fa fa-user me-2"></i>Nom</label>
                                        <input type="text" id="editNom" name="nom" value="<?= htmlspecialchars($user['nom'] ?? '') ?>" class="form-control" >
                                    </div>
                                    <div class="form-group">
                                        <label for="editPrenom"><i class="fa fa-user me-2"></i>Prénom</label>
                                        <input type="text" id="editPrenom" name="prenom" value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" class="form-control" >
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="editEmail"><i class="fa fa-envelope me-2"></i>Email</label>
                                    <input type="email" id="editEmail" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" class="form-control" >
                                </div>
                                <div class="form-group">
                                    <label for="editTelephone"><i class="fa fa-phone me-2"></i>Téléphone</label>
                                    <input type="text" id="editTelephone" name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" class="form-control" >
                                </div>
                                <div class="btn-group">
                                    <button type="submit" class="submit-btn">
                                        <i class="fa fa-save me-2"></i>Enregistrer les modifications
                                    </button>
                                    <button type="button" class="cancel-btn" onclick="cancelEdit()">
                                        <i class="fa fa-times me-2"></i>Annuler
                                    </button>
                                </div>
                                <div id="editFormError" class="error-message" style="display: none;"></div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Sécurité -->
                <div class="row">
                    <div class="col-12">
                        <div class="profile-card">
                            <h2 class="section-title"><i class="fa fa-shield-alt me-2"></i>Sécurité</h2>
                            <form id="passwordForm" method="POST">
                                <input type="hidden" name="update_password" value="1">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="current_password"><i class="fa fa-lock me-2"></i>Mot de passe actuel</label>
                                        <input type="password" id="current_password" name="current_password" placeholder="Entrez votre mot de passe actuel" class="form-control" >
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="new_password"><i class="fa fa-key me-2"></i>Nouveau mot de passe</label>
                                        <input type="password" id="new_password" name="new_password" placeholder="Nouveau mot de passe (min. 6 caractères)" class="form-control" >
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password"><i class="fa fa-key me-2"></i>Confirmer le mot de passe</label>
                                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmer le nouveau mot de passe" class="form-control" >
                                    </div>
                                </div>
                                <div class="btn-group">
                                    <button type="submit" class="submit-btn">
                                        <i class="fa fa-save me-2"></i>Changer le mot de passe
                                    </button>
                                </div>
                                <div id="passwordFormError" class="error-message" style="display: none;"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Profile Content End -->

            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#" class="text-white">user</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Connecté en tant que <strong><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></strong>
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
        // Gestion de l'édition des informations
        function toggleEdit() {
            // Masquer tous les éléments d'affichage
            document.querySelectorAll('.info-item-with-icon').forEach(item => {
                item.style.display = 'none';
            });
            
            // Afficher le formulaire d'édition
            document.getElementById('editForm').classList.remove('hidden');
            
            // Scroll to form
            document.getElementById('editForm').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
        }

        function cancelEdit() {
            // Afficher à nouveau les éléments d'affichage
            document.querySelectorAll('.info-item-with-icon').forEach(item => {
                item.style.display = 'flex';
            });
            
            // Masquer le formulaire d'édition
            document.getElementById('editForm').classList.add('hidden');
            
            // Réinitialiser les messages d'erreur
            document.getElementById('editFormError').style.display = 'none';
        }

        // Validation du formulaire d'édition des informations
        document.getElementById('editForm').addEventListener('submit', function(e) {
            let nom = document.getElementById('editNom').value.trim();
            let prenom = document.getElementById('editPrenom').value.trim();
            let email = document.getElementById('editEmail').value.trim();
            let telephone = document.getElementById('editTelephone').value.trim();
            let errorMsg = '';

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
                errorMsg = "Format de téléphone invalide.";
            }

            if (errorMsg !== '') {
                e.preventDefault();
                document.getElementById('editFormError').textContent = errorMsg;
                document.getElementById('editFormError').style.display = 'block';
                
                // Scroll to error
                document.getElementById('editFormError').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            } else {
                document.getElementById('editFormError').style.display = 'none';
            }
        });

        // Validation du formulaire de changement de mot de passe
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            let current_password = document.getElementById('current_password').value.trim();
            let new_password = document.getElementById('new_password').value.trim();
            let confirm_password = document.getElementById('confirm_password').value.trim();
            let errorMsg = '';

            if (current_password === '') {
                errorMsg = "Le mot de passe actuel est requis.";
            } else if (new_password === '') {
                errorMsg = "Le nouveau mot de passe est requis.";
            } else if (confirm_password === '') {
                errorMsg = "La confirmation du mot de passe est requise.";
            } else if (new_password !== confirm_password) {
                errorMsg = "Les nouveaux mots de passe ne correspondent pas.";
            } else if (new_password.length < 6) {
                errorMsg = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
            }

            if (errorMsg !== '') {
                e.preventDefault();
                document.getElementById('passwordFormError').textContent = errorMsg;
                document.getElementById('passwordFormError').style.display = 'block';
                
                // Scroll to error
                document.getElementById('passwordFormError').scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
            } else {
                document.getElementById('passwordFormError').style.display = 'none';
            }
        });

        // Animation des statistiques
        $(document).ready(function() {
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert').fadeTo(500, 0).slideUp(500, function(){
                    $(this).remove(); 
                });
            }, 5000);
        });

        // Preview image before upload
        document.getElementById('avatarInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (2MB max)
                if (file.size > 2 * 1024 * 1024) {
                    alert('La taille du fichier ne doit pas dépasser 2MB.');
                    e.target.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profileImage').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        // Add loading state to forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-2"></i>Chargement...';
                    submitBtn.disabled = true;
                }
            });
        });
    </script>
</body>
</html>