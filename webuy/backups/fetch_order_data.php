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
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES 'utf8mb4'");
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit;
}
// --- RÉCUPÉRATION DES COMMANDES ---
// On ne récupère que les commandes NON masquées par le client
$sql = "SELECT 
            id,
            order_code,
            product_name,
            quantity,
            order_date,
            total_amount,
            status,
            transport_mode,
            delivery_city,
            delivery_address,
            notes
        FROM orders 
        WHERE user_id = :uid 
          AND (hidden_for_client = 0 OR hidden_for_client IS NULL)
        ORDER BY order_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Formater les données pour le frontend
$formattedOrders = [];
foreach ($orders as $order) {
    // Calcul de l'arrivée prévue en fonction du mode de transport
    $orderDate = new DateTime($order['order_date']);
    switch ($order['transport_mode']) {
        case 'Avion Express':
            $daysToAdd = 15;
            break;
        case 'Avion Normal':
            $daysToAdd = 25;
            break;
        case 'Bateau':
            $daysToAdd = 60;
            break;
        default:
            $daysToAdd = 30;
    }
    $arrivalDate = clone $orderDate;
    $arrivalDate->modify("+{$daysToAdd} days");
    // Déterminer si la commande peut être supprimée (masquée)
    // Seules les commandes en 'Préparation' ou 'En transit' peuvent être masquées
    $canDelete = in_array($order['status'], ['Préparation', 'En transit']);
    $formattedOrders[] = [
        'id' => (int)$order['id'],
        'order_code' => $order['order_code'],
        'product_name' => $order['product_name'],
        'quantity' => (int)$order['quantity'],
        'order_date' => $orderDate->format('d M Y'),
        'order_date_raw' => $order['order_date'],
        'arrival_date' => $arrivalDate->format('d M Y'),
        'total_amount' => number_format((float)$order['total_amount'], 0, ',', ' ') . ' FCFA',
        'total_amount_raw' => (float)$order['total_amount'],
        'status' => $order['status'],
        'transport_mode' => $order['transport_mode'],
        'delivery_city' => $order['delivery_city'],
        'delivery_address' => $order['delivery_address'],
        'notes' => $order['notes'],
        'can_delete' => $canDelete
    ];
}
// Réponse JSON
echo json_encode([
    'success' => true,
    'count' => count($formattedOrders),
    'orders' => $formattedOrders
], JSON_UNESCAPED_UNICODE);
?>
