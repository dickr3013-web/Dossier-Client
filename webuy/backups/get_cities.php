<?php
/**
 * get_cities.php - Retourne la liste des villes au format JSON
 */

header('Content-Type: application/json');

// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

try {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    $conn->set_charset("utf8mb4");
    
    $result = $conn->query("SELECT id, name FROM cities ORDER BY name");
    
    if (!$result) {
        throw new Exception("Erreur lors de la récupération des villes");
    }
    
    $cities = [];
    while ($row = $result->fetch_assoc()) {
        $cities[] = [
            'id' => $row['id'],
            'name' => $row['name']
        ];
    }
    
    echo json_encode($cities);
    
    $result->free();
    $conn->close();
    
} catch (Exception $e) {
    // En cas d'erreur, retourner un tableau vide
    echo json_encode([]);
    error_log("Erreur get_cities.php: " . $e->getMessage());
}
?>