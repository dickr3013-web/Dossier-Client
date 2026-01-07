<?php
// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');
// Affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Header JSON
header('Content-Type: application/json; charset=utf-8');
// Démarrage de session
session_start();
// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}
$user_id = $_SESSION['user_id'];
// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}
// Récupération de l'ID de la commande
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de commande invalide']);
    exit;
}
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES 'utf8mb4'");
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}
// --- VÉRIFICATION DE LA COMMANDE ---
$stmtCheck = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
$stmtCheck->execute([$order_id, $user_id]);
$order = $stmtCheck->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Commande introuvable']);
    exit;
}
// --- RÈGLE DE SUPPRESSION ---
// Seules les commandes avec statut 'Préparation' ou 'En transit' peuvent être masquées
$allowedStatuses = ['Préparation', 'En transit'];
if (!in_array($order['status'], $allowedStatuses)) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => "Impossible de supprimer une commande avec le statut '" . $order['status'] . "'. Seules les commandes en 'Préparation' ou 'En transit' peuvent être retirées."
    ]);
    exit;
}
// --- MASQUAGE DE LA COMMANDE (Soft Delete) ---
try {
    $stmtHide = $pdo->prepare("UPDATE orders SET hidden_for_client = 1 WHERE id = ?");
    $stmtHide->execute([$order_id]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'La commande a été retirée de votre liste avec succès.'
    ]);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>