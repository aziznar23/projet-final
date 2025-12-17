<?php
// Afficher toutes les erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /PROJET1/view/frontoffice/login.php');
    exit();
}

// Inclure les fichiers nécessaires
include_once(__DIR__ . '/../../config/database.php');
include_once(__DIR__ . '/../../controller/UserController.php');

$userController = new UserController();

// Récupérer l'ID à supprimer
$id_user = $_GET['id'] ?? null;

if ($id_user) {
    // Empêcher la suppression de soi-même
    if ($id_user == $_SESSION['user_id']) {
        header('Location: admin.php?msg=Vous ne pouvez pas supprimer votre propre compte');
        exit();
    }
    
    $userController->deleteUser($id_user);
}

// Rediriger vers admin.php
header('Location: admin.php?msg=Utilisateur supprimé avec succès');
exit;