<?php
// Désactiver l'affichage des erreurs pour ne pas corrompre le JSON
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT name FROM cities ORDER BY name ASC");
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Si aucune ville n'est trouvée
    if (!$cities) {
        echo json_encode([]);
        exit;
    }

    echo json_encode($cities);
} catch (PDOException $e) {
    // En cas d'erreur, renvoyer un tableau vide pour ne pas faire planter le JS
    echo json_encode([]);
}