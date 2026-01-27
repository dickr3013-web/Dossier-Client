<?php
// get-order-details.php - API pour récupérer les détails d'une commande

header('Content-Type: application/json; charset=utf-8');
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    echo json_encode([
        'success' => false,
        'message' => 'Non authentifié'
    ]);
    exit();
}

// Inclure la connexion DB
require_once __DIR__ . '/../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID de commande invalide'
    ]);
    exit();
}

// Récupérer les détails de la commande avec vérification d'appartenance
$stmt = $conn->prepare("
    SELECT 
        o.id,
        o.order_code,
        o.product_id,
        o.quantity,
        DATE_FORMAT(o.order_date, '%d %b. %Y') as order_date,
        o.status,
        o.transport_mode,
        o.total_amount,
        o.delivery_city,
        p.name as product_name
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    WHERE o.id = ? AND o.user_id = ?
");

$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Commande non trouvée ou non autorisée'
    ]);
    $stmt->close();
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// Calculer la date d'arrivée estimée
function calculateEstimatedArrival($order_date, $transport_mode) {
    $order_timestamp = strtotime($order_date);
    switch($transport_mode) {
        case 'Avion Express': $days = 7; break;
        case 'Avion Normal': $days = 15; break;
        case 'Bateau': $days = 45; break;
        default: $days = 15;
    }
    $arrival_timestamp = strtotime("+$days days", $order_timestamp);
    return date('d M. Y', $arrival_timestamp);
}

$order['estimated_arrival'] = calculateEstimatedArrival(
    $order['order_date'],
    $order['transport_mode'] ?? 'Avion Normal'
);

echo json_encode([
    'success' => true,
    'order' => $order
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

$conn->close();
?>