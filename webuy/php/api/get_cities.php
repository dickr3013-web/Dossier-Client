<?php
/**
 * get_cities.php - Retourne la liste des villes au format JSON
 */

require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Vérifier la connexion DB
if (!$conn) {
    echo json_encode([]);
    exit();
}

try {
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
    
} catch (Exception $e) {
    error_log("Erreur get_cities.php: " . $e->getMessage());
    echo json_encode([]);
}

$conn->close();
?>