<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- Démarrage de Session et Sécurité ---
// Assurez-vous que le chemin de la session est bien configuré si nécessaire
$session_save_path = dirname(__FILE__) . '/_sessions/';
if (!is_dir($session_save_path)) {
    // Si le dossier n'existe pas, la création peut échouer sans permissions.
    // Cette ligne est ici pour la robustesse, mais peut être omise si le chemin est déjà bien géré.
    @mkdir($session_save_path, 0777, true);
}
@session_save_path($session_save_path);
session_start();
header('Content-Type: application/json');

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// 1. Récupération des données brutes JSON
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// 2. Validation des données
if (!isset($data['articles']) || !is_array($data['articles'])) {
    echo json_encode(['success' => false, 'message' => 'Format de données invalide ou articles manquants.']);
    exit;
}

// 3. Traitement et sauvegarde en session
$final_selected_items = [];
$error_count = 0;

foreach ($data['articles'] as $item) {
    
    // Tentative de récupération et de conversion sécurisée des données envoyées par script.4.js
    $id = $item['id'] ?? null;
    $qty = (int)($item['qty'] ?? 0);
    
    // ***************************************************************
    // CRITIQUE : Récupération des 5 prix
    // ***************************************************************
    $price_china = (float)($item['price_china_unit'] ?? 0); 
    $price_shipping_base = (float)($item['price_shipping_unit'] ?? 0); 
    $price_express = (float)($item['price_shipping_express'] ?? 0); // Nouveau
    $price_normal = (float)($item['price_shipping_normal'] ?? 0);  // Nouveau
    $price_boat = (float)($item['price_shipping_boat'] ?? 0);    // Nouveau
    // ***************************************************************
    
    $name = $item['name'] ?? 'Inconnu';
    $code = $item['code'] ?? 'N/A';
    
    // Validation de base pour éviter d'enregistrer des articles invalides
    if ($id === null || $qty <= 0) {
        $error_count++;
        continue;
    }
    
    // Stocker la sélection avec toutes les données nécessaires
    $final_selected_items[$id] = [
        'id' => $id,
        'code' => $code,
        'name' => $name,
        'qty' => $qty,
        
        // Prix de base
        'price_china_unit' => $price_china,
        'price_shipping_unit' => $price_shipping_base, 
        
        // Coûts spécifiques au mode de transport (utilisés par script.2.js)
        'price_shipping_express' => $price_express,
        'price_shipping_normal' => $price_normal,
        'price_shipping_boat' => $price_boat,
    ];
}

if (empty($final_selected_items)) {
    // Si la liste est vide après validation (peu probable si script.4.js a validé)
    unset($_SESSION['finalSelectedItems']);
    echo json_encode(['success' => true, 'message' => 'Aucun article valide sélectionné. Session effacée.']);
    exit;
}

// 4. Sauvegarde finale en session
$_SESSION['finalSelectedItems'] = $final_selected_items;

// 5. Réponse positive
echo json_encode([
    'success' => true, 
    'message' => 'Sélection enregistrée avec succès.',
    'count' => count($final_selected_items)
]);
exit;

?>