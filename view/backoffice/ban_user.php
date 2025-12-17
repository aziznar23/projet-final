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
    
    // Récupérer les infos de l'utilisateur avant bannissement
    $user = $userController->getUserById($user_id);
    
    if ($user) {
        // Bannir l'utilisateur
        if ($userController->banUser($user_id)) {
            // Envoyer l'email de notification
            $emailService = new EmailService();
            $emailService->sendBanNotificationEmail($user['email']);
            
            $message = "✅ L'utilisateur " . htmlspecialchars($user['prenom'] . ' ' . $user['nom']) . " a été banni avec succès.";
        } else {
            $message = "❌ Erreur lors du bannissement de l'utilisateur.";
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