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

// Inclure correctement les fichiers
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../controller/UserController.php');
include_once(__DIR__ . '/../../model/User.php');

// Initialiser le contrôleur
$userController = new UserController();
$message = '';

// Récupérer l'admin connecté pour les informations
$adminUser = $userController->getUserById((int)$_SESSION['user_id']);

// Gestion du formulaire d'ajout
if (isset($_POST['submit'])) {
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $email = $_POST['email'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    // Créer l'utilisateur avec tous les paramètres requis
    $user = new User($nom, $email, $password, $role, $prenom, $telephone, $statut);

    if ($userController->addUser($user)) {
        header('Location: admin.php?msg=Utilisateur ajouté avec succès !');
        exit();
    } else {
        $message = "Erreur lors de l'ajout. L'email existe peut-être déjà.";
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
    <title>user - Ajouter Utilisateur</title>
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
        
        .message-success {
            background: rgba(25, 135, 84, 0.1);
            border: 1px solid #198754;
            color: #198754;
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
        
        .avatar-note {
            font-size: 14px;
            color: #6c757d;
            margin-top: 10px;
            text-align: center;
            font-style: italic;
        }
        
        .avatar-section {
            text-align: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--dark);
            border-radius: 10px;
        }
        
        .default-avatar-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
            margin: 0 auto 15px;
            background: var(--secondary);
        }
        
        .form-row-title {
            color: var(--primary);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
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

            <!-- Form Start -->
            <div class="container-fluid pt-4 px-4">
                <div class="form-container">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h6 class="mb-0">Ajouter un nouvel utilisateur</h6>
                        <a href="/user/view/backoffice/admin.php" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-arrow-left me-2"></i>Retour au tableau
                        </a>
                    </div>

                    <?php if($message): ?>
                        <div class="message-alert">
                            <i class="fa fa-exclamation-circle me-2"></i><?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="needs-validation" novalidate>
                        <!-- Section Avatar (par défaut seulement) -->
                        <div class="avatar-section">
                            <h6 class="form-row-title mb-3">
                                <i class="fa fa-user-circle me-2"></i>Avatar de l'utilisateur
                            </h6>
                            <img src="/user/public/uploads/avatars/default-avatar.png" 
                                 alt="Avatar par défaut" 
                                 class="default-avatar-preview">
                            <div class="avatar-note">
                                <i class="fa fa-info-circle me-1"></i>
                                L'avatar par défaut sera automatiquement attribué à l'utilisateur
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
                                       placeholder="Nom" value="<?= isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : '' ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un nom.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="prenom" class="form-label">Prénom *</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" 
                                       placeholder="Prénom" value="<?= isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : '' ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un prénom.
                                </div>
                            </div>

                            <!-- Email et Téléphone -->
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un email valide.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone *</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" 
                                       placeholder="Téléphone" value="<?= isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : '' ?>" required>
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
                                    <option value="prof" <?= (isset($_POST['statut']) && $_POST['statut'] == 'prof') ? 'selected' : '' ?>>Prof</option>
                                    <option value="etudiant" <?= (isset($_POST['statut']) && $_POST['statut'] == 'etudiant') ? 'selected' : '' ?>>Étudiant</option>
                                    <option value="developpeur" <?= (isset($_POST['statut']) && $_POST['statut'] == 'developpeur') ? 'selected' : '' ?>>Développeur</option>
                                    <option value="autres" <?= (isset($_POST['statut']) && $_POST['statut'] == 'autres') ? 'selected' : '' ?>>Autres</option>
                                </select>
                                <div class="invalid-feedback">
                                    Veuillez sélectionner un statut.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="role" class="form-label">Rôle *</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="user" <?= (isset($_POST['role']) && $_POST['role'] == 'user') ? 'selected' : '' ?>>Utilisateur</option>
                                    <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : '' ?>>Administrateur</option>
                                </select>
                            </div>

                            <h6 class="form-row-title mt-4">
                                <i class="fa fa-lock me-2"></i>Sécurité
                            </h6>
                            
                            <!-- Mot de passe -->
                            <div class="col-md-6">
                                <label for="password" class="form-label">Mot de passe *</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Mot de passe" required minlength="6">
                                <div class="invalid-feedback">
                                    Le mot de passe doit contenir au moins 6 caractères.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirmer le mot de passe *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirmer le mot de passe" required minlength="6">
                                <div class="invalid-feedback">
                                    La confirmation du mot de passe est requise.
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                    <a href="/user/view/backoffice/admin.php" class="btn btn-outline-secondary me-md-2">
                                        <i class="fa fa-times me-2"></i>Annuler
                                    </a>
                                    <button type="submit" name="submit" class="btn btn-primary">
                                        <i class="fa fa-user-plus me-2"></i>Ajouter l'utilisateur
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
                            Ajout d'utilisateur - Connecté en tant que <?= htmlspecialchars($adminUser['prenom'] . ' ' . $adminUser['nom']) ?>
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
                        // Validation personnalisée pour la confirmation du mot de passe
                        var password = document.getElementById('password').value;
                        var confirmPassword = document.getElementById('confirm_password').value;
                        
                        if (password !== confirmPassword) {
                            event.preventDefault();
                            event.stopPropagation();
                            alert('Les mots de passe ne correspondent pas.');
                            document.getElementById('confirm_password').focus();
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

        // Validation en temps réel pour la confirmation du mot de passe
        document.getElementById('confirm_password').addEventListener('input', function() {
            var password = document.getElementById('password').value;
            var confirmPassword = this.value;
            
            if (confirmPassword !== '' && password !== confirmPassword) {
                this.classList.add('is-invalid');
                this.classList.remove('is-valid');
            } else if (confirmPassword !== '') {
                this.classList.add('is-valid');
                this.classList.remove('is-invalid');
            } else {
                this.classList.remove('is-valid', 'is-invalid');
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
    </script>
</body>
</html>