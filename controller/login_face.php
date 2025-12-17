<?php
// controller/login_face.php
session_start();
header('Content-Type: application/json');

include_once(__DIR__ . '/UserController.php');
include_once(__DIR__ . '/../model/User.php');

try {
    // Récupérer le corps de la requête (JSON)
    $input = json_decode(file_get_contents('php://input'), true);
    $faceDescriptor = $input['descriptor'] ?? null;

    if (!$faceDescriptor) {
        throw new Exception("Aucun descripteur facial reçu.");
    }

    $userController = new UserController();
    $user = $userController->loginWithFace(json_encode($faceDescriptor));

    if ($user) {
        // Authentification réussie - Créer la session
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_avatar'] = $user['avatar'] ?? '/user/public/uploads/avatars/default-avatar.png';

        echo json_encode(['success' => true, 'redirect' => ($user['role'] === 'admin' ? '/user/view/backoffice/admin.php' : '/user/public/index.php')]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Visage non reconnu.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
