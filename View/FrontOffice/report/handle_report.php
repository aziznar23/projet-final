<?php
session_start();

// Gestion des chemins pour inclure les contrôleurs
$base_path = __DIR__ . '/../../../controller/ReportController.php';
if (!file_exists($base_path)) {
    $base_path = __DIR__ . '/../../controller/ReportController.php';
}

include($base_path);
include(__DIR__ . '/../../../controller/PostController.php');
include(__DIR__ . '/../../../controller/CommentController.php');

// Vérifier si la classe existe
if (!class_exists('ReportController')) {
    die('Erreur: La classe ReportController n\'est pas disponible.');
}

$reportController = new ReportController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $reason = $_POST['reason'] ?? '';
    $details = $_POST['details'] ?? null;
    
    if (empty($type) || empty($reason) || $id <= 0) {
        $_SESSION['report_message'] = ['type' => 'error', 'text' => 'Données invalides.'];
        header('Location: ../index.php');
        exit();
    }
    
    if ($type === 'post') {
        $result = $reportController->reportPost($id, $reason, $details);
    } elseif ($type === 'comment') {
        $result = $reportController->reportComment($id, $reason, $details);
    } else {
        $_SESSION['report_message'] = ['type' => 'error', 'text' => 'Type de signalement invalide.'];
        header('Location: ../index.php');
        exit();
    }
    
    $_SESSION['report_message'] = [
        'type' => $result['success'] ? 'success' : 'error',
        'text' => $result['message']
    ];
    
    // Rediriger vers la page d'origine
    $page = $_GET['page'] ?? 1;
    header("Location: ../index.php?page=" . $page);
    exit();
}

// Si quelqu'un accède directement à ce fichier sans POST
header('Location: ../index.php');
exit();
?>