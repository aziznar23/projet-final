<?php
session_start();



// Chemins absolus corrigés
$root_path = $_SERVER['DOCUMENT_ROOT'] . '/user';

// Inclure les fichiers avec les bons chemins
include_once($root_path . '/config/database.php');
include_once($root_path . '/model/User.php');
include_once($root_path . '/controller/UserController.php');

$userController = new UserController();

if (isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    
    // Récupérer les infos de l'utilisateur
    $user = $userController->getUserById($user_id);
    
    if ($user) {
        // Débannir l'utilisateur
        if ($userController->unbanUser($user_id)) {
            $message = "✅ L'utilisateur " . htmlspecialchars($user['prenom'] . ' ' . $user['nom']) . " a été débanni avec succès.";
        } else {
            $message = "❌ Erreur lors du débannissement de l'utilisateur.";
        }
    } else {
        $message = "❌ Utilisateur non trouvé.";
    }
    
    // Redirection vers le dashboard avec message
    header('Location: /user/view/backoffice/admin.php?msg=' . urlencode($message));
    exit();
} else {
    header('Location: /user/view/backoffice/admin.php');
    exit();
}
?>