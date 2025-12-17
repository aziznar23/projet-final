<?php
// model/Chatbot.php

class Chatbot {
    private $apiKey;
    private $model;
    private $timeout;
    private $maxTokens;
    private $temperature;
    
    public function __construct() {
        // Charger la configuration
        require_once(__DIR__ . '/../config/env_loader.php');
        
        $this->apiKey = EnvLoader::get('HUGGINGFACE_API_KEY', '');
        $this->model = EnvLoader::get('CHATBOT_MODEL', 'meta-llama/Llama-3.2-1B-Instruct');
        $this->timeout = (int)EnvLoader::get('CHATBOT_TIMEOUT', 60);
        $this->maxTokens = (int)EnvLoader::get('CHATBOT_MAX_TOKENS', 150);
        $this->temperature = (float)EnvLoader::get('CHATBOT_TEMPERATURE', 0.7);
    }
    
    /**
     * Génère une réponse pour un post
     */
    public function generatePostSuggestion($userPrompt, $type = 'title') {
        $systemPrompt = $this->getSystemPrompt($type);
        
        $response = $this->callHuggingFaceAPI($systemPrompt, $userPrompt);
        
        return $response;
    }
    
    /**
     * Répond à une question de l'utilisateur
     */
    public function answerQuestion($userMessage) {
        $systemPrompt = $this->getSystemPrompt('chat');
        
        $response = $this->callHuggingFaceAPI($systemPrompt, $userMessage);
        
        return $response;
    }
    
    /**
     * Génère un titre pour un post
     */
    public function generateTitle($topic) {
        $systemPrompt = "Tu es un assistant créatif spécialisé dans la rédaction de titres accrocheurs pour un forum. 
        Génère un titre intéressant, court et pertinent pour un post sur le sujet suivant. 
        Le titre doit être en français, compter entre 5 et 10 mots maximum.";
        
        $userPrompt = "Sujet: $topic";
        
        return $this->callHuggingFaceAPI($systemPrompt, $userPrompt);
    }
    
    /**
     * Génère du contenu pour un post
     */
    public function generateContent($topic, $length = 'medium') {
        $wordCounts = [
            'short' => '50-100 mots',
            'medium' => '150-200 mots',
            'long' => '300-400 mots'
        ];
        
        $systemPrompt = "Tu es un assistant de rédaction pour un forum. 
        Rédige un contenu structuré et intéressant sur le sujet donné.
        Utilise des paragraphes clairs, des listes si nécessaire et un ton engageant.
        Longueur: " . ($wordCounts[$length] ?? $wordCounts['medium']);
        
        $userPrompt = "Sujet: $topic";
        
        return $this->callHuggingFaceAPI($systemPrompt, $userPrompt);
    }
    
    /**
     * Appelle l'API Hugging Face
     */
    private function callHuggingFaceAPI($systemPrompt, $userMessage) {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'error' => 'Clé API Hugging Face non configurée.'
            ];
        }
        
        $apiUrl = 'https://router.huggingface.co/v1/chat/completions';
        
        $apiData = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $systemPrompt
                ],
                [
                    'role' => 'user',
                    'content' => $userMessage
                ]
            ],
            'max_tokens' => $this->maxTokens,
            'temperature' => $this->temperature
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($apiData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($response === false || !empty($curlError)) {
            return [
                'success' => false,
                'error' => 'Erreur de connexion au service AI: ' . $curlError
            ];
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMessage = $errorData['error'] ?? 'Erreur inconnue';
            
            return [
                'success' => false,
                'error' => 'Erreur API: ' . $errorMessage,
                'http_code' => $httpCode
            ];
        }
        
        $responseData = json_decode($response, true);
        
        if (!isset($responseData['choices'][0]['message']['content'])) {
            return [
                'success' => false,
                'error' => 'Format de réponse invalide.'
            ];
        }
        
        $aiResponse = trim($responseData['choices'][0]['message']['content']);
        
        return [
            'success' => true,
            'response' => $aiResponse
        ];
    }
    
    /**
     * Obtient le prompt système selon le type
     */
    private function getSystemPrompt($type) {
        $prompts = [
            'chat' => "Tu es un assistant intelligent pour un forum nommé Festivo Forum.
            Tu aides les utilisateurs avec:
            1. La création de posts (titres et contenus)
            2. La rédaction de textes
            3. Les questions sur le forum
            4. Les suggestions de contenu
            
            Règles importantes:
            - Réponds uniquement en français
            - Sois utile, créatif et professionnel
            - Garde tes réponses concises
            - Ne donne pas de conseils dangereux ou illégaux
            - Si tu ne sais pas, dis-le simplement",
            
            'title' => "Tu es un expert en rédaction de titres accrocheurs.
            Génère des titres attractifs pour des posts de forum.
            Critères:
            - En français
            - 5-10 mots maximum
            - Pertinent au sujet
            - Accrocheur et intéressant
            - Sans caractères spéciaux excessifs",
            
            'content' => "Tu es un assistant de rédaction professionnel.
            Rédige des contenus de qualité pour des posts de forum.
            Critères:
            - En français
            - Structuré (paragraphes, listes si besoin)
            - Ton adapté au forum (semi-formel)
            - Contenu original et utile
            - Longueur adaptée au sujet"
        ];
        
        return $prompts[$type] ?? $prompts['chat'];
    }
    
    /**
     * Vérifie si le chatbot est activé
     */
    public static function isEnabled() {
        require_once(__DIR__ . '/../config/env_loader.php');
        $enabled = EnvLoader::get('CHATBOT_ENABLED', 'true');
        return strtolower($enabled) === 'true';
    }
}
?>