<?php
// controller/api/suggestImages.php
// Point d'entrée API pour la suggestion d'images

header('Content-Type: application/json');

// Inclure le contrôleur
// Ajuster le chemin selon l'emplacement de ce fichier
require_once(__DIR__ . '/../ImageSuggestionController.php');

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée. Utilisez GET.']);
    exit;
}

// Récupérer le paramètre 'title'
if (!isset($_GET['title']) || empty(trim($_GET['title']))) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'error' => 'Le paramètre title est requis.']);
    exit;
}

$title = trim($_GET['title']);

try {
    // Instancier le contrôleur et générer les suggestions
    $controller = new ImageSuggestionController();
    $result = $controller->suggestImages($title);
    
    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'success' => false, 
        'error' => 'Erreur interne: ' . $e->getMessage()
    ]);
}
?>
