<?php
/**
 * logout.php - Déconnexion de l'utilisateur
 */

// Démarrer la session
session_start();

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil avec un message de succès
header('Location: ../../index.html?logout=success');
exit();
?>