<?php
// ImageSuggestionController.php
// Ce contrôleur gère la suggestion d'images via l'API Pollinations.ai
// ou une autre API de repli si nécessaire.

class ImageSuggestionController {
    
    // Liste de mots vides (stop words) en français à ignorer
    private $stopWords = [
        'le', 'la', 'les', 'un', 'une', 'des', 'du', 'de', 'd\'',
        'et', 'ou', 'mais', 'donc', 'or', 'ni', 'car',
        'ce', 'cet', 'cette', 'ces', 'mon', 'ton', 'son', 'notre', 'votre', 'leur',
        'je', 'tu', 'il', 'elle', 'nous', 'vous', 'ils', 'elles',
        'qui', 'que', 'quoi', 'dont', 'où', 'quand', 'comment', 'pourquoi',
        'dans', 'sur', 'sous', 'vers', 'avec', 'sans', 'pour', 'par',
        'est', 'sont', 'a', 'ont', 'fait', 'font', 'être', 'avoir', 'faire',
        'une', 'des', 'aux', 'au', 'ne', 'pas', 'plus', 'moins', 'très',
        'bonjour', 'salut', 'merci', 'svp', 'mon', 'ton', 'son'
    ];

    /**
     * Suggère des images basées sur un titre
     * @param string $title Le titre du post
     * @return array Liste d'URLs d'images
     */
    public function suggestImages($title) {
        // 1. Extraire les mots-clés
        $keywords = $this->extractKeywords($title);
        
        // Si aucun mot-clé n'est trouvé, utiliser le titre complet ou un terme générique
        if (empty($keywords)) {
            $searchQuery = urlencode('abstract technology');
        } else {
            // Créer une chaîne de requête (ex: "security%20spring%20boot")
            $searchQuery = urlencode(implode(' ', $keywords));
        }

        // 2. Générer des URLs d'images via Pollinations.ai
        // Nous générons plusieurs variantes pour avoir du choix
        $suggestions = [];
        
        // Variante 1: Réaliste / Photo
        $suggestions[] = [
            'url' => "https://image.pollinations.ai/prompt/{$searchQuery}%20professional%20photo%20high%20quality?width=800&height=500&nologo=true&seed=" . rand(1000, 9999),
            'alt' => "Image réaliste pour: " . implode(' ', $keywords)
        ];
        
        // Variante 2: 3D Render / Modern
        $suggestions[] = [
            'url' => "https://image.pollinations.ai/prompt/{$searchQuery}%203d%20render%20modern%20style%20minimalist?width=800&height=500&nologo=true&seed=" . rand(1000, 9999),
            'alt' => "Illustration 3D pour: " . implode(' ', $keywords)
        ];
        
        // Variante 3: Vector / Illustration
        $suggestions[] = [
            'url' => "https://image.pollinations.ai/prompt/{$searchQuery}%20vector%20flat%20design%20illustration?width=800&height=500&nologo=true&seed=" . rand(1000, 9999),
            'alt' => "Illustration vectorielle pour: " . implode(' ', $keywords)
        ];

        return [
            'success' => true,
            'keywords' => $keywords,
            'images' => $suggestions
        ];
    }

    /**
     * Extrait les mots significatifs d'une phrase
     */
    private function extractKeywords($details) {
        // Convertir en minuscules
        $text = mb_strtolower($details, 'UTF-8');
        
        // Remplacer la ponctuation par des espaces
        $text = str_replace(
            ['.', ',', '!', '?', ':', ';', '(', ')', '[', ']', '{', '}', '"', '\'', '-', '_', '+', '=', '/', '\\'], 
            ' ', 
            $text
        );
        
        // Découper en mots
        $words = explode(' ', $text);
        
        // Filtrer
        $keywords = [];
        foreach ($words as $word) {
            $word = trim($word);
            // Garder seulement les mots de plus de 2 lettres qui ne sont pas des stop words
            if (strlen($word) > 2 && !in_array($word, $this->stopWords)) {
                $keywords[] = $word;
            }
        }
        
        // Limiter à 5 mots-clés max pour ne pas brouiller l'IA
        return array_slice(array_unique($keywords), 0, 5);
    }
}
?>
