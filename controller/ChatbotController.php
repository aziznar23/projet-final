<?php
// controller/ChatbotController.php

require_once(__DIR__ . '/../model/Chatbot.php');

class ChatbotController {
    
    /**
     * Gère les requêtes AJAX du chatbot
     */
    public function handleRequest() {
        // Démarrer la session si elle n'est pas déjà démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Note: La vérification de session est optionnelle pour le chatbot
        // Vous pouvez la réactiver en décommentant les lignes ci-dessous
        /*
        if (!$this->checkSession()) {
            $this->sendJsonResponse(401, ['error' => 'Non autorisé. Veuillez vous connecter.']);
            return;
        }
        */
        
        // Vérifier la méthode
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendJsonResponse(405, ['error' => 'Méthode non autorisée']);
            return;
        }
        
        // Vérifier si le chatbot est activé
        if (!Chatbot::isEnabled()) {
            $this->sendJsonResponse(503, ['error' => 'Chatbot désactivé.']);
            return;
        }
        
        // Récupérer les données
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? 'chat';
        $message = trim($input['message'] ?? '');
        
        if (empty($message)) {
            $this->sendJsonResponse(400, ['error' => 'Message requis']);
            return;
        }
        
        // Nettoyer le message
        $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        
        // Traiter selon l'action
        $chatbot = new Chatbot();
        $response = [];
        
        switch ($action) {
            case 'generate_title':
                $response = $chatbot->generateTitle($message);
                break;
                
            case 'generate_content':
                $response = $chatbot->generateContent($message);
                break;
                
            case 'chat':
            default:
                $response = $chatbot->answerQuestion($message);
                break;
        }
        
        if ($response['success']) {
            $this->sendJsonResponse(200, [
                'success' => true,
                'response' => $response['response'],
                'action' => $action
            ]);
        } else {
            // Si l'API échoue, utiliser le fallback
            $fallbackResponse = $this->handleFallback($message);
            $this->sendJsonResponse(200, [
                'success' => true,
                'response' => $fallbackResponse,
                'action' => $action,
                'fallback' => true,
                'api_error' => $response['error'] ?? 'Erreur inconnue'
            ]);
        }
    }
    
    /**
     * Fallback simple basé sur des règles
     */
    public function handleFallback($message) {
        $message = strtolower(trim($message));
        
        $responses = [
            'bonjour' => "Bonjour ! 👋 Je suis l'assistant AI de Festivo Forum. Comment puis-je vous aider ?",
            'salut' => "Salut ! 👋 Je suis là pour vous aider avec votre forum. Que souhaitez-vous faire ?",
            'aide' => "Je peux vous aider à :\n\n🎯 **Générer des titres** pour vos posts\n📝 **Rédiger du contenu** de qualité\n💡 **Donner des suggestions** de rédaction\n❓ **Répondre à vos questions** sur le forum\n\nUtilisez les boutons rapides ou tapez simplement votre demande !",
            'titre' => "Pour générer un titre, dites-moi le sujet de votre post ou cliquez sur '🎯 Générer un titre' dans l'interface.\n\nExemple: \"J'ai besoin d'un titre pour un post sur les technologies web\"",
            'contenu' => "Pour générer du contenu, décrivez le sujet de votre post ou cliquez sur '📝 Générer du contenu'.\n\nExemple: \"J'ai besoin de contenu pour un post sur les meilleures pratiques de développement\"",
            'forum' => "Festivo Forum est une plateforme communautaire pour partager vos idées, discussions et projets.\n\nVous pouvez:\n- Créer des posts\n- Commenter et répondre\n- Noter les posts\n- Signaler du contenu inapproprié",
            'post' => "Pour créer un post:\n1. Allez sur la page 'Créer Post'\n2. Remplissez le titre et le contenu\n3. Je peux vous aider à générer le titre et le contenu !\n\nUtilisez les boutons rapides pour commencer.",
            'commentaire' => "Pour ajouter un commentaire:\n1. Cliquez sur 'Voir commentaires' sous un post\n2. Remplissez le formulaire\n3. Vous pouvez aussi répondre aux commentaires existants",
            'merci' => "De rien ! 😊 N'hésitez pas si vous avez d'autres questions !",
            'au revoir' => "Au revoir ! 👋 À bientôt sur Festivo Forum !"
        ];
        
        // Chercher une correspondance
        foreach ($responses as $keyword => $response) {
            if (strpos($message, $keyword) !== false) {
                return $response;
            }
        }
        
        // Réponses génériques selon le contexte
        if (strpos($message, 'comment') !== false || strpos($message, 'faire') !== false) {
            return "Je peux vous aider avec:\n\n🎯 Générer des titres accrocheurs\n📝 Rédiger du contenu structuré\n💡 Donner des idées de sujets\n❓ Répondre aux questions sur le forum\n\nDites-moi ce dont vous avez besoin !";
        }
        
        if (strpos($message, 'créer') !== false || strpos($message, 'ajouter') !== false) {
            return "Pour créer un post:\n1. Allez sur 'Créer Post' dans le menu\n2. Remplissez le formulaire\n3. Je peux vous aider avec le titre et le contenu !\n\nUtilisez les boutons rapides ci-dessus pour commencer.";
        }
        
        return "Je suis l'assistant AI de Festivo Forum. 🤖\n\nJe peux vous aider avec:\n🎯 La génération de titres\n📝 La rédaction de contenu\n💡 Les suggestions de sujets\n❓ Les questions sur le forum\n\nDites-moi comment je peux vous aider ou utilisez les boutons rapides !";
    }
    
    /**
     * Vérifie la session utilisateur
     */
    private function checkSession() {
        // Vérifier les sessions (comme dans votre projet)
        return isset($_SESSION['userID']) || isset($_SESSION['sessionID']);
    }
    
    /**
     * Envoie une réponse JSON
     */
    private function sendJsonResponse($code, $data) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }
}

// Note: Ce fichier est maintenant appelé via chatbot.php
// Le code ci-dessous n'est plus nécessaire mais conservé pour compatibilité
?>