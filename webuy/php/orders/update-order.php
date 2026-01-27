<?php
// update-order.php - API pour mettre à jour une commande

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

// Récupérer les données POST
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

if ($order_id <= 0 || $product_id <= 0 || $quantity <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Données invalides'
    ]);
    exit();
}

// Vérifier que la commande appartient à l'utilisateur
$check_stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$check_stmt->bind_param("ii", $order_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Commande non trouvée ou non autorisée'
    ]);
    $check_stmt->close();
    exit();
}
$check_stmt->close();

// Récupérer le prix du produit
$product_stmt = $conn->prepare("SELECT price_chine, name FROM products WHERE id = ?");
$product_stmt->bind_param("i", $product_id);
$product_stmt->execute();
$product_result = $product_stmt->get_result();

if ($product_result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Produit non trouvé'
    ]);
    $product_stmt->close();
    exit();
}

$product = $product_result->fetch_assoc();
$product_stmt->close();

// Calculer le nouveau montant total
$total_amount = $product['price_chine'] * $quantity;

// Mettre à jour la commande
$update_stmt = $conn->prepare("
    UPDATE orders 
    SET product_id = ?, 
        quantity = ?, 
        total_amount = ?,
        product_name = ?
    WHERE id = ? AND user_id = ?
");

$product_name = $product['name'];
$update_stmt->bind_param("iidsii", 
    $product_id, 
    $quantity, 
    $total_amount,
    $product_name,
    $order_id, 
    $user_id
);

if ($update_stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Commande mise à jour avec succès'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la mise à jour: ' . $conn->error
    ]);
}

$update_stmt->close();
$conn->close();
?>