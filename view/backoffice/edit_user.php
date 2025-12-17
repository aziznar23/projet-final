<?php
// Afficher toutes les erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /user/index.php');
    exit();
}

// Inclure les fichiers nécessaires
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../controller/UserController.php');
include_once(__DIR__ . '/../../model/User.php');

$userController = new UserController();
$message = '';

// Récupérer l'admin connecté pour les informations
$adminUser = $userController->getUserById((int)$_SESSION['user_id']);

// Récupérer l'ID de l'utilisateur à modifier
$id_user = $_GET['id'] ?? null;
if (!$id_user) {
    header('Location: admin.php?msg=Utilisateur non spécifié !');
    exit();
}

// Récupérer les données existantes de l'utilisateur
$userData = $userController->getUserById($id_user);
if (!$userData) {
    header('Location: admin.php?msg=Utilisateur introuvable !');
    exit();
}

// Fonction pour obtenir l'avatar - CORRIGÉE (comme dans view_user.php)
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

// Traitement du formulaire
if (isset($_POST['submit'])) {
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $email = $_POST['email'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    
    // Créer l'utilisateur avec tous les paramètres
    $user = new User($nom, $email, $password, $role, $prenom, $telephone, $statut);
    
    // Gestion de l'upload de l'avatar
    $avatarUpdated = false;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $avatarFile = $_FILES['avatar'];
        
        // Vérifications de sécurité
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        
        // Vérifier le type de fichier
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $avatarFile['tmp_name']);
        finfo_close($fileInfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $message = "Type de fichier non autorisé. Formats acceptés : JPEG, PNG, GIF, WEBP";
        } 
        // Vérifier la taille
        elseif ($avatarFile['size'] > $maxSize) {
            $message = "L'image est trop volumineuse. Maximum 2MB";
        } 
        // Vérifier les erreurs d'upload
        elseif ($avatarFile['error'] !== UPLOAD_ERR_OK) {
            $message = "Erreur lors du téléchargement de l'image";
        } 
        else {
            // Créer le dossier de destination s'il n'existe pas
            $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/user/public/uploads/avatars/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Générer un nom de fichier unique
            $extension = strtolower(pathinfo($avatarFile['name'], PATHINFO_EXTENSION));
            $fileName = 'avatar_' . $id_user . '_' . time() . '.' . $extension;
            $destination = $uploadDir . $fileName;
            
            // Déplacer le fichier
            if (move_uploaded_file($avatarFile['tmp_name'], $destination)) {
                // Supprimer l'ancien avatar si ce n'est pas l'avatar par défaut
                $oldAvatar = $userData['avatar'] ?? '';
                $defaultAvatar = '/user/public/uploads/avatars/default-avatar.png';
                
                if ($oldAvatar && $oldAvatar !== $defaultAvatar && file_exists($_SERVER['DOCUMENT_ROOT'] . $oldAvatar)) {
                    unlink($_SERVER['DOCUMENT_ROOT'] . $oldAvatar);
                }
                
                // Mettre à jour l'avatar dans la base de données
                if ($userController->updateAvatar($id_user, '/user/public/uploads/avatars/' . $fileName)) {
                    $avatarUpdated = true;
                    // Rafraîchir les données utilisateur
                    $userData = $userController->getUserById($id_user);
                }
            } else {
                $message = "Erreur lors de l'enregistrement de l'image";
            }
        }
    }
    
    // Mettre à jour les autres informations utilisateur
    if (empty($message)) {
        if ($userController->updateUser($id_user, $user)) {
            $successMsg = "Utilisateur mis à jour avec succès";
            if ($avatarUpdated) {
                $successMsg .= " et avatar modifié";
            }
            header('Location: admin.php?msg=' . urlencode($successMsg));
            exit();
        } else {
            $message = "Erreur lors de la mise à jour. L'email existe peut-être déjà.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>user - Modifier Utilisateur</title>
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
        
        .form-container {
            background: var(--secondary);
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        .message-alert {
            background: rgba(220, 53, 69, 0.1);
            border: 1px solid #dc3545;
            color: #dc3545;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .form-control, .form-select {
            background: var(--dark) !important;
            border: 1px solid #444 !important;
            color: white !important;
        }
        
        .form-control:focus, .form-select:focus {
            background: var(--dark) !important;
            border-color: var(--primary) !important;
            color: white !important;
            box-shadow: 0 0 0 0.2rem rgba(235, 22, 22, 0.25);
        }
        
        .form-label {
            color: #fff;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        /* Styles pour l'avatar */
        .avatar-section {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--dark);
            border-radius: 10px;
        }
        
        .avatar-preview-container {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 15px;
            overflow: hidden;
            border: 3px solid var(--primary);
        }
        
        .avatar-preview-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .avatar-initial-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 36px;
            margin: 0 auto 15px;
            border: 3px solid var(--primary);
        }
        
        .avatar-upload-label {
            display: inline-block;
            padding: 8px 20px;
            background: var(--primary);
            color: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .avatar-upload-label:hover {
            background: #c41212;
            transform: translateY(-2px);
        }
        
        .avatar-upload-input {
            display: none;
        }
        
        .avatar-note {
            font-size: 12px;
            color: #8a8fa3;
            margin-top: 8px;
        }
        
        .current-avatar-info {
            font-size: 14px;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .input-group-text.toggle-password {
            cursor: pointer;
            background: var(--dark);
            border-color: #444;
            color: #8a8fa3;
        }
        
        .input-group-text.toggle-password:hover {
            background: var(--primary);
            color: white;
        }
        
        .form-row-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
        }
        
        .password-note {
            font-size: 0.875rem;
            color: #6c757d;
            margin-top: -0.5rem;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .avatar-preview-container,
            .avatar-initial-large {
                width: 100px;
                height: 100px;
                font-size: 28px;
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
                        <?php 
                        // Utiliser la même fonction getAvatar pour l'admin
                        $adminAvatar = getAvatar($adminUser);
                        ?>
                        <img src="<?= $adminAvatar ?>" alt="Admin Avatar" class="admin-avatar">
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
                            <?php 
                            $adminAvatar = getAvatar($adminUser);
                            ?>
                            <img src="<?= $adminAvatar ?>" alt="Admin Avatar" class="admin-avatar me-lg-2">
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

            <!-- Form Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="form-container">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h6 class="mb-0">Modifier l'utilisateur</h6>
                        <a href="/user/view/backoffice/admin.php" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-arrow-left me-2"></i>Retour au tableau
                        </a>
                    </div>

                    <?php if($message): ?>
                        <div class="message-alert">
                            <i class="fa fa-exclamation-circle me-2"></i><?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="needs-validation" novalidate enctype="multipart/form-data">
                        <!-- Section Avatar CORRIGÉE -->
                        <div class="avatar-section">
                            <h6 class="form-row-title mb-3">
                                <i class="fa fa-user-circle me-2"></i>Avatar de l'utilisateur
                            </h6>
                            
                            <?php 
                            $currentAvatarUrl = getAvatar($userData);
                            ?>
                            
                            <!-- TOUJOURS afficher une image -->
                            <div class="avatar-preview-container" id="avatarPreviewContainer">
                                <img src="<?= $currentAvatarUrl ?>" 
                                     alt="Avatar" 
                                     class="avatar-preview-img"
                                     id="avatarPreviewImg"
                                     onerror="this.onerror=null; this.src='/user/public/uploads/avatars/default-avatar.png';">
                            </div>
                            
                            <label for="avatar" class="avatar-upload-label">
                                <i class="fa fa-upload me-2"></i>Changer l'avatar
                            </label>
                            <input type="file" class="avatar-upload-input" id="avatar" name="avatar" accept="image/*">
                            
                            <div class="avatar-note">
                                <i class="fa fa-info-circle me-1"></i>
                                Laissez vide pour conserver l'avatar actuel. Format recommandé : JPG, PNG (max 2MB)
                            </div>
                            
                            <?php 
                            // Déterminer si l'avatar actuel est personnalisé ou par défaut
                            $isDefaultAvatar = (
                                empty($userData['avatar']) || 
                                $userData['avatar'] === 'default-avatar.png' || 
                                $userData['avatar'] === '/user/public/uploads/avatars/default-avatar.png'
                            );
                            ?>
                            
                            <div class="current-avatar-info">
                                <?php if (!$isDefaultAvatar): ?>
                                    <i class="fa fa-check text-success me-1"></i>Avatar personnalisé actuel
                                <?php else: ?>
                                    <i class="fa fa-user-circle me-1"></i>Avatar par défaut actuel
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row g-3">
                            <h6 class="form-row-title mt-4">
                                <i class="fa fa-info-circle me-2"></i>Informations personnelles
                            </h6>
                            
                            <!-- Nom et Prénom -->
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="nom" name="nom" 
                                       placeholder="Nom" value="<?= htmlspecialchars($userData['nom']) ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un nom.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="prenom" class="form-label">Prénom *</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" 
                                       placeholder="Prénom" value="<?= htmlspecialchars($userData['prenom'] ?? '') ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un prénom.
                                </div>
                            </div>

                            <!-- Email et Téléphone -->
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Email" value="<?= htmlspecialchars($userData['email']) ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un email valide.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone *</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" 
                                       placeholder="Téléphone" value="<?= htmlspecialchars($userData['telephone'] ?? '') ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un numéro de téléphone.
                                </div>
                            </div>

                            <h6 class="form-row-title mt-4">
                                <i class="fa fa-cog me-2"></i>Informations du compte
                            </h6>
                            
                            <!-- Statut et Rôle -->
                            <div class="col-md-6">
                                <label for="statut" class="form-label">Statut *</label>
                                <select class="form-select" id="statut" name="statut" required>
                                    <option value="">Choisissez un statut...</option>
                                    <option value="prof" <?= ($userData['statut'] ?? '') === 'prof' ? 'selected' : '' ?>>Prof</option>
                                    <option value="etudiant" <?= ($userData['statut'] ?? '') === 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                                    <option value="developpeur" <?= ($userData['statut'] ?? '') === 'developpeur' ? 'selected' : '' ?>>Développeur</option>
                                    <option value="autres" <?= ($userData['statut'] ?? '') === 'autres' ? 'selected' : '' ?>>Autres</option>
                                </select>
                                <div class="invalid-feedback">
                                    Veuillez sélectionner un statut.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="role" class="form-label">Rôle *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="user" <?= $userData['role'] === 'user' ? 'selected' : '' ?>>Utilisateur</option>
                                    <option value="admin" <?= $userData['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                </select>
                            </div>

                            <h6 class="form-row-title mt-4">
                                <i class="fa fa-lock me-2"></i>Sécurité
                            </h6>
                            
                            <!-- Mot de passe -->
                            <div class="col-12">
                                <label for="password" class="form-label">Nouveau mot de passe</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Laisser vide pour ne pas changer" minlength="6">
                                    <span class="input-group-text toggle-password" style="cursor: pointer;">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                                <div class="password-note">
                                    <i class="fa fa-info-circle me-2"></i>
                                    Laissez ce champ vide si vous ne souhaitez pas modifier le mot de passe.
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                    <a href="/user/view/backoffice/admin.php" class="btn btn-outline-secondary me-md-2">
                                        <i class="fa fa-times me-2"></i>Annuler
                                    </a>
                                    <button type="submit" name="submit" class="btn btn-primary">
                                        <i class="fa fa-save me-2"></i>Mettre à jour
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <!-- Form End -->

            <!-- Footer Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#">user</a>, Tous droits réservés.
                        </div>
                        <div class="col-12 col-sm-6 text-center text-sm-end">
                            Modification d'utilisateur - Connecté en tant que <?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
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
        // Validation du formulaire
        (function() {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function(form) {
                    form.addEventListener('submit', function(event) {
                        // Validation des mots de passe si remplis
                        var password = document.getElementById('password').value;
                        if (password !== '' && password.length < 6) {
                            event.preventDefault();
                            event.stopPropagation();
                            alert('Le mot de passe doit contenir au moins 6 caractères.');
                            document.getElementById('password').focus();
                            return;
                        }

                        if (!form.checkValidity()) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
        })();

        // Toggle pour afficher/masquer les mots de passe
        document.querySelectorAll('.toggle-password').forEach(function(toggle) {
            toggle.addEventListener('click', function() {
                var input = this.parentElement.querySelector('input');
                var icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });

        // Prévisualisation de l'avatar
        document.getElementById('avatar').addEventListener('change', function(e) {
            var file = e.target.files[0];
            var previewImg = document.getElementById('avatarPreviewImg');
            
            // Vérifier la taille du fichier (max 2MB)
            if (file && file.size > 2 * 1024 * 1024) {
                alert('Le fichier est trop volumineux. Taille maximum : 2MB');
                this.value = '';
                return;
            }
            
            var reader = new FileReader();
            
            reader.onloadend = function() {
                previewImg.src = reader.result;
            }
            
            if (file) {
                reader.readAsDataURL(file);
            }
        });

        // Validation pour le téléphone
        document.getElementById('telephone').addEventListener('input', function() {
            var telephone = this.value;
            var telephoneRegex = /^[0-9+\-\s()]{10,}$/;
            
            if (telephone !== '' && !telephoneRegex.test(telephone)) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            } else if (telephone !== '') {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
            } else {
                this.classList.remove('is-valid', 'is-invalid');
            }
        });

        // Validation pour l'email
        document.getElementById('email').addEventListener('input', function() {
            var email = this.value;
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email !== '' && !emailRegex.test(email)) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            } else if (email !== '') {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
            } else {
                this.classList.remove('is-valid', 'is-invalid');
            }
        });

        // Supprimer le spinner au chargement
        document.addEventListener('DOMContentLoaded', function() {
            const spinner = document.getElementById('spinner');
            if (spinner) {
                spinner.style.display = 'none';
            }
        });
    </script>
</body>
</html>