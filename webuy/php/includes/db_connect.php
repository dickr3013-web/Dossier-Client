<?php
/**
 * db_connect.php - Connexion à la base de données
 */

// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');

// Créer la connexion
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Définir l'encodage
$conn->set_charset("utf8mb4");

// Fonction pour fermer la connexion
function close_db_connection($connection) {
    if ($connection) {
        $connection->close();
    }
}
?>