<?php
// config/env_loader.php

class EnvLoader {
    private static $loaded = false;
    
    public static function load() {
        if (self::$loaded) {
            return;
        }
        
        $envPath = __DIR__ . '/../.env';
        
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                // Ignorer les commentaires
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }
                
                // Séparer le nom et la valeur
                $parts = explode('=', $line, 2);
                
                if (count($parts) === 2) {
                    $name = trim($parts[0]);
                    $value = trim($parts[1]);
                    
                    // Supprimer les guillemets
                    $value = trim($value, '"\'');
                    
                    // Définir dans $_ENV
                    $_ENV[$name] = $value;
                    
                    // Définir aussi dans getenv() si possible
                    putenv("$name=$value");
                }
            }
        }
        
        self::$loaded = true;
    }
    
    public static function get($key, $default = null) {
        self::load();
        
        // Essayer dans l'ordre: $_ENV, getenv()
        if (isset($_ENV[$key])) {
            return $_ENV[$key];
        }
        
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }
        
        return $default;
    }
}

// Charger automatiquement
EnvLoader::load();
?>