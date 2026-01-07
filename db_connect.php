<?php
// --- 1. CONFIGURATION DE LA BASE DE DONNÉES (VOS VRAIES VALEURS) ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db'); 
define('DB_USERNAME', 'cgepolde_webuy_user'); 
define('DB_PASSWORD', '1idiot2001');

// --- 2. CONNEXION À LA BASE DE DONNÉES ---
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    // Configurer PDO pour lancer des exceptions en cas d'erreur
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Si la connexion échoue, on arrête et on affiche un message d'erreur JSON (pour l'AJAX)
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données.']);
    exit();
}
// La variable $pdo est maintenant disponible pour les requêtes.
?>