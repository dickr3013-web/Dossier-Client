<?php
/**
 * cancel-order.php - Annuler une commande
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit();
}

require_once __DIR__ . '/../includes/db_connect.php';

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de commande invalide']);
    exit();
}

// Vérifier que la commande appartient à l'utilisateur
$check_stmt = $conn->prepare("SELECT id, status FROM orders WHERE id = ? AND user_id = ?");
$check_stmt->bind_param("ii", $order_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Commande non trouvée ou non autorisée']);
    $check_stmt->close();
    exit();
}

$order = $check_result->fetch_assoc();
$check_stmt->close();

// Vérifier que la commande peut être annulée
if ($order['status'] !== 'Préparation') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Seules les commandes en préparation peuvent être annulées']);
    exit();
}

// CORRECTION: Enlever la colonne 'updated_at' qui n'existe pas dans la table
$update_stmt = $conn->prepare("UPDATE orders SET status = 'Annulée' WHERE id = ?");
$update_stmt->bind_param("i", $order_id);

if ($update_stmt->execute()) {
    // Si vous avez une table order_items, vous pourriez aussi vouloir la mettre à jour
    // Mais d'abord, restaurer le stock des produits
    
    try {
        // Récupérer les produits de la commande depuis order_items
        $items_stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        // Restaurer le stock pour chaque produit
        while ($item = $items_result->fetch_assoc()) {
            $restore_stmt = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
            $restore_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
            $restore_stmt->execute();
            $restore_stmt->close();
        }
        
        $items_stmt->close();
        
        // Mettre à jour le statut des paiements associés s'ils existent
        $payments_stmt = $conn->prepare("UPDATE payments SET status = 'Annulé' WHERE order_id = ?");
        $payments_stmt->bind_param("i", $order_id);
        $payments_stmt->execute();
        $payments_stmt->close();
        
    } catch (Exception $e) {
        // Log l'erreur mais ne pas empêcher l'annulation de la commande
        error_log("Erreur lors de la restauration du stock: " . $e->getMessage());
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Commande annulée avec succès']);
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'annulation: ' . $conn->error]);
}

$update_stmt->close();
$conn->close();
?>