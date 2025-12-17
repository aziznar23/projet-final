<?php
// Vérifier si la classe config n'existe pas déjà
if (!class_exists('config')) {
    class config
    {   
        private static $pdo = null;
        
        
        
        public static function getConnexion()
        {
            if (!isset(self::$pdo)) {
                try {
                    self::$pdo = new PDO(
                        "mysql:host=localhost;dbname=festivo_forum",
                        "root",
                        "",
                        [
                            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8",
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                        ]
                    );
                } catch (PDOException $e) {
                    // Mode sans base de données pour le chatbot
                    self::$pdo = null;
                    // Optionnel: logger l'erreur
                    error_log("Erreur de connexion à la base de données: " . $e->getMessage());
                }
            }
            return self::$pdo;
        }
        
        
    }
}
?>