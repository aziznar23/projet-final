
<?php
session_start();
session_unset();
session_destroy();

// Rediriger vers la page d'accueil
header('Location: /user/public/index.php');
exit();
?>
