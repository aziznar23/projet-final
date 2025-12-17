<?php
// setup_face_auth.php
include_once(__DIR__ . '/config/database.php');

try {
    $db = Database::getConnexion();
    
    // Check if column exists
    $checkSql = "SHOW COLUMNS FROM users LIKE 'face_descriptor'";
    $stmt = $db->prepare($checkSql);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        // Add the column
        $sql = "ALTER TABLE users ADD COLUMN face_descriptor TEXT DEFAULT NULL AFTER avatar";
        $db->exec($sql);
        echo "✅ Colonne 'face_descriptor' ajoutée avec succès à la table 'users'.\n";
    } else {
        echo "ℹ️ La colonne 'face_descriptor' existe déjà.\n";
    }
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
}
?>
