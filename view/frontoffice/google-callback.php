<?php
session_start();

// Activez TOUTES les erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Chemin absolu
$root_path = $_SERVER['DOCUMENT_ROOT'] . '/user';

// Inclure les fichiers
require_once $root_path . '/config/database.php';
require_once $root_path . '/model/User.php';
require_once $root_path . '/controller/UserController.php';

// ⚠️⚠️⚠️ REMPLACEZ CES VALEURS PAR LES VÔTRES ⚠️⚠️⚠️
$config = [
    'client_id' => '932720668980-p2jrhjnqc66n1bdtsueub5ed251alk95.apps.googleusercontent.com',
    'client_secret' => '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',
    'redirect_uri' => 'http://localhost/user/view/frontoffice/google-callback.php'
];

echo "<pre>";
echo "=== DÉBUT DÉBOGAGE GOOGLE ===\n\n";

if (isset($_GET['code'])) {
    echo "✅ Code reçu de Google\n";
    echo "Code : " . substr($_GET['code'], 0, 30) . "...\n\n";
    
    // 1. Échanger le code contre un token
    echo "1. Échange code/token...\n";
    
    $tokenUrl = 'https://oauth2.googleapis.com/token';
    $tokenData = [
        'code' => $_GET['code'],
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'redirect_uri' => $config['redirect_uri'],
        'grant_type' => 'authorization_code'
    ];
    
    echo "Données envoyées :\n";
    print_r($tokenData);
    
    // Utiliser file_get_contents au lieu de CURL (plus simple)
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($tokenData)
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    try {
        $response = file_get_contents($tokenUrl, false, $context);
        
        if ($response === FALSE) {
            echo "❌ Erreur file_get_contents\n";
            $error = error_get_last();
            echo "Dernière erreur : " . print_r($error, true) . "\n";
        } else {
            echo "✅ Réponse reçue de Google\n";
            echo "Réponse brute : " . $response . "\n\n";
            
            $tokenResponse = json_decode($response, true);
            
            if (isset($tokenResponse['access_token'])) {
                echo "✅ Token obtenu avec succès !\n";
                echo "Token : " . substr($tokenResponse['access_token'], 0, 30) . "...\n\n";
                
                // 2. Récupérer les infos utilisateur
                echo "2. Récupération infos utilisateur...\n";
                
                $userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . urlencode($tokenResponse['access_token']);
                $userInfo = file_get_contents($userInfoUrl);
                
                if ($userInfo === FALSE) {
                    echo "❌ Erreur récupération infos\n";
                } else {
                    echo "✅ Infos utilisateur reçues\n";
                    $userData = json_decode($userInfo, true);
                    
                    echo "Données utilisateur :\n";
                    print_r($userData);
                    
                    if (isset($userData['email'])) {
                        echo "\n✅ Email trouvé : " . $userData['email'] . "\n";
                        
                        // 3. Connexion/Création utilisateur
                        $userController = new UserController();
                        
                        // Vérifier si l'utilisateur existe
                        $db = Database::getConnexion();
                        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
                        $stmt->execute([':email' => $userData['email']]);
                        $existingUser = $stmt->fetch();
                        
                        if ($existingUser) {
                            echo "✅ Utilisateur existant trouvé\n";
                            $_SESSION['user_id'] = $existingUser['id_user'];
                            $_SESSION['user_email'] = $existingUser['email'];
                            $_SESSION['user_nom'] = $existingUser['nom'];
                            $_SESSION['user_prenom'] = $existingUser['prenom'];
                            $_SESSION['user_role'] = $existingUser['role'];
                            
                            echo "🎉 Connexion réussie ! Redirection...\n";
                            header('Location: ../../public/index.php');
                            exit;
                        } else {
                            echo "🆕 Création nouvel utilisateur...\n";
                            
                            // Création simple
                            $hashed_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                            $stmt = $db->prepare("
                                INSERT INTO users (nom, prenom, email, password, role, statut, etat, avatar) 
                                VALUES (:nom, :prenom, :email, :password, 'user', 'google_user', 1, :avatar)
                            ");
                            
                            $avatar = $userData['picture'] ?? '/user/public/uploads/avatars/default-avatar.png';
                            
                            $success = $stmt->execute([
                                ':nom' => $userData['family_name'] ?? 'Google',
                                ':prenom' => $userData['given_name'] ?? 'Utilisateur',
                                ':email' => $userData['email'],
                                ':password' => $hashed_password,
                                ':avatar' => $avatar
                            ]);
                            
                            if ($success) {
                                $userId = $db->lastInsertId();
                                $_SESSION['user_id'] = $userId;
                                $_SESSION['user_email'] = $userData['email'];
                                $_SESSION['user_nom'] = $userData['family_name'] ?? 'Google';
                                $_SESSION['user_prenom'] = $userData['given_name'] ?? 'Utilisateur';
                                $_SESSION['user_role'] = 'user';
                                
                                echo "🎉 Compte créé et connecté ! Redirection...\n";
                                header('Location: ../../public/index.php');
                                exit;
                            } else {
                                echo "❌ Erreur création compte\n";
                            }
                        }
                    } else {
                        echo "❌ Pas d'email dans les données\n";
                    }
                }
            } else {
                echo "❌ Erreur dans la réponse token\n";
                echo "Réponse complète :\n";
                print_r($tokenResponse);
                
                // Erreurs courantes
                if (isset($tokenResponse['error'])) {
                    echo "\n🔍 Erreur Google : " . $tokenResponse['error'] . "\n";
                    if (isset($tokenResponse['error_description'])) {
                        echo "Description : " . $tokenResponse['error_description'] . "\n";
                    }
                    
                    // Solutions selon l'erreur
                    switch ($tokenResponse['error']) {
                        case 'invalid_client':
                            echo "💡 Solution : Vérifiez Client ID et Client Secret\n";
                            break;
                        case 'invalid_grant':
                            echo "💡 Solution : Le code a expiré, reconnectez-vous\n";
                            break;
                        case 'redirect_uri_mismatch':
                            echo "💡 Solution : L'URL de redirection ne correspond pas\n";
                            echo "Attendue dans Google Console : " . $config['redirect_uri'] . "\n";
                            break;
                    }
                }
            }
        }
    } catch (Exception $e) {
        echo "❌ Exception : " . $e->getMessage() . "\n";
    }
    
} elseif (isset($_GET['error'])) {
    echo "❌ Erreur Google reçue : " . $_GET['error'] . "\n";
    if (isset($_GET['error_description'])) {
        echo "Description : " . $_GET['error_description'] . "\n";
    }
} else {
    echo "❌ Pas de code reçu de Google\n";
}

echo "\n=== FIN DÉBOGAGE ===\n";
echo "</pre>";

// Si on arrive ici, il y a eu une erreur
echo "<br><br><a href='login.php'>Retour au login</a>";
?>