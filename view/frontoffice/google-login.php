<?php
session_start();

// Configuration Google OAuth
$config = [
    'client_id' => '932720668980-p2jrhjnqc66n1bdtsueub5ed251alk95.apps.googleusercontent.com',
    'redirect_uri' => 'http://localhost/user/view/frontoffice/google-callback.php' // VÉRIFIEZ BIEN CETTE URL
];

// DEBUG : Afficher l'URL pour vérifier
// echo "Redirect URI: " . $config['redirect_uri'];
// exit();

// Construire l'URL d'authentification Google
$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'response_type' => 'code',
    'scope' => 'email profile',
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

// Rediriger vers Google
header('Location: ' . $authUrl);
exit();
?>