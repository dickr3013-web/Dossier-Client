<?php
/**
 * Configuration de la base de données
 */

// Désactiver l'affichage des erreurs en production
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');

/**
 * Connexion à la base de données
 * @return mysqli|null
 */
function connect_db() {
    try {
        $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        
        if ($conn->connect_error) {
            error_log("Erreur DB: " . $conn->connect_error);
            return null;
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
        
    } catch (Exception $e) {
        error_log("Exception DB: " . $e->getMessage());
        return null;
    }
}
?>