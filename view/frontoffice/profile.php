
<?php
session_start();
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../model/User.php');
include_once(__DIR__ . '/../../controller/UserController.php');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$userController = new UserController();
$message = '';

// Récupérer les informations de l'utilisateur
$user = $userController->getUserById((int)$_SESSION['user_id']);

// Traitement de l'upload d'image
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
    $uploadDir = __DIR__ . '/../../public/uploads/avatars/';
    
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
    $statut = $_POST['statut'] ?? '';
    
    // Créer un objet User avec les nouvelles données
    $updatedUser = new User($nom, $email, '', 'user', $prenom, $telephone, $statut);
    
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
            $updatedUser = new User($user['nom'], $user['email'], $new_password, 'user', $user['prenom'], $user['telephone'], $user['statut']);
            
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil - Electric Xtra</title>
    
    <!-- POLICES GOOGLE FONTS -->
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@300;400;500;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/user/public/css/templatemo-electric-xtra.css">
    <style>
        .nav-avatar {
            width: 40px !important;
            height: 40px !important;
            border-radius: 50% !important;
            object-fit: cover !important;
            border: 2px solid #00B2FF !important;
            margin-right: 10px;
            flex-shrink: 0;
        }
        .user-info-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: inherit;
            transition: opacity 0.3s ease;
            padding: 5px 10px;
        }
        .user-info-link:hover {
            opacity: 0.8;
            background: rgba(0, 178, 255, 0.1);
            border-radius: 5px;
        }
        .user-info {
            display: flex;
            align-items: center;
            white-space: nowrap;
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hidden {
            display: none;
        }
        .profile-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
            gap: 10px;
        }
        .edit-all-btn {
            background: linear-gradient(45deg, #FF5E00, #00B2FF);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-family: 'Rajdhani', sans-serif;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .edit-all-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 178, 255, 0.3);
        }
    </style>
</head>

<body class="tm-bg-dark">
    <!-- Background Elements -->
    <div class="grid-bg"></div>
    <div class="gradient-overlay"></div>
    <div class="scanlines"></div>
    
    <!-- Shapes -->
    <div class="shapes-container">
        <div class="shape shape-circle"></div>
        <div class="shape shape-triangle"></div>
        <div class="shape shape-square"></div>
    </div>
    
    <!-- Particles -->
    <div id="particles"></div>

    <!-- Navigation -->
    <nav id="navbar">
        <div class="nav-container">
            <a href="/user/public/index.php" class="logo-link">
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
                <span class="logo-text">ELECTRIC XTRA</span>
            </a>
            <ul class="nav-links" id="navLinks">
                <li><a href="/user/public/index.php" class="nav-link">Home</a></li>
                <li><a href="/user/public/index.php#features" class="nav-link">Features</a></li>
                <li><a href="/user/public/index.php#about" class="nav-link">About</a></li>
                <li><a href="/user/public/index.php#contact" class="nav-link">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="user-menu">
                        <a href="/user/view/frontoffice/profile.php" class="user-info-link">
                            <div class="user-info">
                                <?php
                                $navAvatar = $_SESSION['user_avatar'] ?? '';
                                $navDefaultAvatar = '/user/public/uploads/avatars/default-avatar.png';
                                
                                if (!empty($navAvatar)) {
                                    $displayNavAvatar = $navAvatar;
                                } else {
                                    $displayNavAvatar = $navDefaultAvatar;
                                }
                                ?>
                                <img src="<?= htmlspecialchars($displayNavAvatar) ?>" alt="Avatar" class="nav-avatar">
                                <span><?= htmlspecialchars(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')) ?></span>
                            </div>
                        </a>
                        <a href="/user/view/frontoffice/logout.php" class="logout-btn">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="/user/view/frontoffice/login.php" class="nav-link">Login</a></li>
                    <li><a href="/user/view/frontoffice/signup.php" class="nav-link">Sign Up</a></li>
                <?php endif; ?>
            </ul>
            <div class="menu-toggle" id="menuToggle">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Profile Section -->
    <section class="profile-container">
        <div class="profile-header">
            <h1 class="profile-title">Mon Profil</h1>
            <p class="profile-subtitle">Gérez vos informations personnelles</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?= strpos($message, 'succès') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Photo de profil -->
        <div class="profile-card">
            <div class="profile-image-section" style="text-align: center;">
                <div class="profile-image-container" style="position: relative; display: inline-block; margin-bottom: 20px;">
                    <?php
                    $avatarPath = $user['avatar'] ?? '';
                    $defaultAvatar = '/user/public/uploads/avatars/default-avatar.png';
                    
                    if (!empty($avatarPath)) {
                        $displayAvatar = $avatarPath;
                    } else {
                        $displayAvatar = $defaultAvatar;
                    }
                    ?>
                    <img src="<?= htmlspecialchars($displayAvatar) ?>" alt="Photo de profil" class="profile-image" id="profileImage" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #00B2FF; box-shadow: 0 0 20px rgba(0, 178, 255, 0.5);">
                    <form id="avatarForm" method="POST" enctype="multipart/form-data">
                        <button type="button" class="image-upload-btn" onclick="document.getElementById('avatarInput').click()" style="position: absolute; bottom: 10px; right: 10px; width: 40px; height: 40px; background: linear-gradient(45deg, #FF5E00, #00B2FF); border: none; border-radius: 50%; color: white; font-size: 20px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;">
                            <i>+</i>
                        </button>
                        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;" onchange="document.getElementById('avatarForm').submit()">
                    </form>
                </div>
                <p style="text-align: center; margin-top: 10px; color: #888; font-size: 0.9rem;">Cliquez sur le bouton + pour changer votre photo de profil</p>
            </div>
        </div>

        <!-- Informations personnelles -->
        <div class="profile-card">
            <div class="profile-actions">
                <button type="button" class="edit-all-btn" onclick="toggleEditForm()" id="editAllBtn">Modifier mes informations</button>
            </div>
            
            <h2 class="section-title">Informations Personnelles</h2>
            
            <!-- Affichage des informations (mode lecture) -->
            <div class="info-grid" id="infoDisplay">
                <div class="info-item">
                    <span class="info-label">Nom</span>
                    <span class="info-value"><?= htmlspecialchars($user['nom'] ?? '') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Prénom</span>
                    <span class="info-value"><?= htmlspecialchars($user['prenom'] ?? '') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?= htmlspecialchars($user['email'] ?? '') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Téléphone</span>
                    <span class="info-value"><?= htmlspecialchars($user['telephone'] ?? '') ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Statut</span>
                    <span class="info-value"><?= htmlspecialchars($user['statut'] ?? '') ?></span>
                </div>
            </div>

            <!-- Formulaire d'édition (caché par défaut) -->
            <form id="editForm" method="POST" class="hidden">
                <div class="form-row">
                    <div class="form-group">
                        <label for="editNom">Nom</label>
                        <input type="text" id="editNom" name="nom" value="<?= htmlspecialchars($user['nom'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="editPrenom">Prénom</label>
                        <input type="text" id="editPrenom" name="prenom" value="<?= htmlspecialchars($user['prenom'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="editEmail">Email</label>
                    <input type="text" id="editEmail" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="editTelephone">Téléphone</label>
                        <input type="text" id="editTelephone" name="telephone" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="editStatut">Statut</label>
                        <select id="editStatut" name="statut">
                            <option value="">Sélectionnez votre statut</option>
                            <option value="prof" <?= ($user['statut'] ?? '') == 'prof' ? 'selected' : '' ?>>Prof</option>
                            <option value="etudiant" <?= ($user['statut'] ?? '') == 'etudiant' ? 'selected' : '' ?>>Étudiant</option>
                            <option value="developpeur" <?= ($user['statut'] ?? '') == 'developpeur' ? 'selected' : '' ?>>Développeur</option>
                            <option value="autres" <?= ($user['statut'] ?? '') == 'autres' ? 'selected' : '' ?>>Autres</option>
                        </select>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="submit" name="update_info" class="submit-btn">Enregistrer</button>
                    <button type="button" class="cancel-btn" onclick="toggleEditForm()">Annuler</button>
                </div>
                <div id="editFormError" class="error-message" style="display: none;"></div>
            </form>
        </div>

        <!-- Sécurité -->
        <div class="profile-card">
            <h2 class="section-title">Sécurité</h2>
            <form id="passwordForm" method="POST">
                <div class="form-group">
                    <label for="current_password">Mot de passe actuel</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Entrez votre mot de passe actuel">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Nouveau mot de passe">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirmer le nouveau mot de passe">
                    </div>
                </div>
                <div class="btn-group">
                    <button type="submit" name="update_password" class="submit-btn">Changer le mot de passe</button>
                </div>
                <div id="passwordFormError" class="error-message" style="display: none;"></div>
            </form>
        </div>
    </section>

    <script>
        // Gestion de l'édition des informations
        function toggleEditForm() {
            const infoDisplay = document.getElementById('infoDisplay');
            const editForm = document.getElementById('editForm');
            const editAllBtn = document.getElementById('editAllBtn');
            
            if (editForm.classList.contains('hidden')) {
                // Passer en mode édition
                infoDisplay.style.display = 'none';
                editForm.classList.remove('hidden');
                editAllBtn.style.display = 'none';
            } else {
                // Passer en mode lecture
                infoDisplay.style.display = 'grid';
                editForm.classList.add('hidden');
                editAllBtn.style.display = 'block';
                // Réinitialiser les messages d'erreur
                document.getElementById('editFormError').style.display = 'none';
            }
        }

        // Validation du formulaire d'édition des informations
        document.getElementById('editForm').addEventListener('submit', function(e) {
            let nom = document.getElementById('editNom').value.trim();
            let prenom = document.getElementById('editPrenom').value.trim();
            let email = document.getElementById('editEmail').value.trim();
            let telephone = document.getElementById('editTelephone').value.trim();
            let statut = document.getElementById('editStatut').value;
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
            } else if (statut === '') {
                errorMsg = "Veuillez sélectionner votre statut.";
            }

            if (errorMsg !== '') {
                e.preventDefault();
                document.getElementById('editFormError').textContent = errorMsg;
                document.getElementById('editFormError').style.display = 'block';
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
            } else {
                document.getElementById('passwordFormError').style.display = 'none';
            }
        });

        // Animation au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.profile-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
