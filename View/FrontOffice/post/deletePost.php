<?php
//include(__DIR__ . '/../../../config.php');
include(__DIR__ . '/../../../controller/PostController.php');

$postController = new PostController();
$id = $_GET['post_id'] ?? 0;

// Vérifier si on vient du dashboard
$fromDashboard = isset($_GET['from']) && $_GET['from'] === 'dashboard';

if($id) {
    $postController->deletePost($id);
}

// Rediriger vers le dashboard si on vient du dashboard
if($fromDashboard) {
    header("Location: ../../BackOffice/dashboard.php");
} else {
    header("Location: ../index.php");
}
exit;
?>