<?php
/**
 * process-order.php - Traiter une commande (réservé à l'admin)
 * Redirige vers la liste des commandes pour les utilisateurs normaux
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Si ce n'est pas un admin, rediriger vers la liste des commandes
    header('Location: ../../pages/dashboard/my-order-list.php');
    exit();
}

// Pour les admins, vous pouvez ajouter ici la logique de traitement
// Pour l'instant, on redirige simplement
header('Location: ../../admin/orders.php');
exit();
?>