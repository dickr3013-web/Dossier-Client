<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.html');
    exit();
}

define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Erreur de connexion']));
}

$user_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? 0;

$stmt = $conn->prepare("UPDATE orders SET hidden_for_client = 1 WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Commande retirée']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}

$stmt->close();
$conn->close();
?>