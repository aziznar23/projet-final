<?php
// chatbot.php - Endpoint dédié pour le chatbot
require_once(__DIR__ . '/controller/ChatbotController.php');

$controller = new ChatbotController();
$controller->handleRequest();
?>

