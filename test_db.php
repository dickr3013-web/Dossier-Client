<?php
// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    echo "Connexion BDD réussie ! Le problème n'est pas dans db_connect.php.";
} catch (PDOException $e) {
    echo "ÉCHEC DE LA CONNEXION. Erreur détaillée : " . $e->getMessage();
}
?>