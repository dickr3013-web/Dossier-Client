<?php
/**
 * order-confirmation.php - Confirmation de commande
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

// Vérifier si les données de commande sont présentes
if (empty($_SESSION['cart']) || !isset($_SESSION['transport_mode'])) {
    $_SESSION['error_message'] = 'Aucune commande en cours. Veuillez passer une commande d\'abord.';
    header('Location: new-order.php');
    exit();
}

// Chemin absolu pour les inclusions
if (!defined('DB_NAME')) {
    require_once dirname(__DIR__, 2) . '/php/includes/db_connect.php';
}
require_once dirname(__DIR__, 2) . '/php/includes/functions.php';

// Définir les constantes
if (!defined('FALLBACK_IMAGE')) {
    define('FALLBACK_IMAGE', 'uploads/product_images/placeholder.jpg');
}
if (!defined('SITE_URL')) {
    define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/Dossier%20Client/webuy/');
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$email = $_SESSION['email'];
$unique_code = $_SESSION['unique_code'];

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT phone, city FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// CORRECTION : Fonction pour générer un code de commande unique
function generateUniqueOrderCode($conn) {
    $prefix = 'CMD';
    $unique = false;
    $order_code = '';
    $max_attempts = 10;
    $attempts = 0;
    
    while (!$unique && $attempts < $max_attempts) {
        // Générer un code unique avec timestamp et random
        $timestamp = date('YmdHis');
        $random = mt_rand(10000, 99999); // Augmenter la plage pour plus d'unicité
        $order_code = $prefix . $timestamp . $random;
        
        // Vérifier si le code existe déjà
        $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE order_code = ?");
        $check_stmt->bind_param("s", $order_code);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $row = $result->fetch_assoc();
        $check_stmt->close();
        
        if ($row['count'] == 0) {
            $unique = true;
            break;
        }
        
        $attempts++;
    }
    
    // Si on n'a pas trouvé de code unique après plusieurs tentatives
    if (!$unique) {
        $order_code = $prefix . time() . uniqid();
    }
    
    return $order_code;
}

// CORRECTION : Vérifier si order_code existe déjà en session, sinon en générer un nouveau
if (isset($_SESSION['order_code']) && !empty($_SESSION['order_code'])) {
    $order_number = $_SESSION['order_code'];
} else {
    $order_number = generateUniqueOrderCode($conn);
    $_SESSION['order_code'] = $order_number;
}

$order_date = date('Y-m-d H:i:s');

// Calculer les totaux
$cart_total_chine = 0;
$shipping_total = 0;
$grand_total = 0;

// Stocker les données pour l'affichage
$order_items_data = [];

// Récupérer les données de session
$transport_mode = $_SESSION['transport_mode'] ?? 'Avion Express';
$delivery_city = $_SESSION['delivery_city'] ?? '';
$delivery_address = $_SESSION['delivery_address'] ?? '';
$notes = $_SESSION['notes'] ?? '';
$payment_method = $_SESSION['payment_method'] ?? 'telephone';
$mobile_operator = $_SESSION['mobile_operator'] ?? 'mtn';
$payment_phone = $_SESSION['payment_phone'] ?? '';

// Pour chaque produit dans le panier
foreach ($_SESSION['cart'] as $product_id => $item) {
    // Récupérer les prix de transport pour ce produit
    $price_stmt = $conn->prepare("SELECT price_chine, price_shipping_express, price_shipping_normal, price_shipping_boat FROM products WHERE id = ?");
    $price_stmt->bind_param("i", $product_id);
    $price_stmt->execute();
    $price_result = $price_stmt->get_result();
    $product_prices = $price_result->fetch_assoc();
    $price_stmt->close();
    
    if ($product_prices) {
        $item_total = $product_prices['price_chine'] * $item['quantity'];
        $cart_total_chine += $item_total;
        
        // Calculer le transport selon le mode choisi
        switch ($transport_mode) {
            case 'Avion Express':
                $shipping_price = $product_prices['price_shipping_express'] ?? ($product_prices['price_chine'] * 0.3);
                break;
            case 'Avion Normal':
                $shipping_price = $product_prices['price_shipping_normal'] ?? ($product_prices['price_chine'] * 0.2);
                break;
            case 'Bateau':
                $shipping_price = $product_prices['price_shipping_boat'] ?? ($product_prices['price_chine'] * 0.1);
                break;
            default:
                $shipping_price = $product_prices['price_chine'] * 0.3;
        }
        
        $item_shipping_total = $shipping_price * $item['quantity'];
        $shipping_total += $item_shipping_total;
        
        // Stocker les données du produit pour l'affichage
        $order_items_data[] = [
            'product_id' => $product_id,
            'product_name' => $item['name'],
            'quantity' => $item['quantity'],
            'price_chine' => $product_prices['price_chine'],
            'shipping_price' => $shipping_price,
            'item_total' => $item_total,
            'item_shipping_total' => $item_shipping_total,
            'image_url' => $item['image_url'] ?? ''
        ];
    }
}

$grand_total = $cart_total_chine + $shipping_total;

// CORRECTION : Calculer la date de livraison estimée
function calculateDeliveryDate($transport_mode) {
    $delivery_date = new DateTime();
    
    switch ($transport_mode) {
        case 'Avion Express':
            $delivery_date->add(new DateInterval('P5D')); // 5 jours
            break;
        case 'Avion Normal':
            $delivery_date->add(new DateInterval('P20D')); // 20 jours
            break;
        case 'Bateau':
            $delivery_date->add(new DateInterval('P50D')); // 50 jours
            break;
        default:
            $delivery_date->add(new DateInterval('P5D')); // 5 jours par défaut
    }
    
    // Ajouter 2 jours pour le traitement
    $delivery_date->add(new DateInterval('P2D'));
    
    return $delivery_date->format('d M. Y');
}

$estimated_delivery = calculateDeliveryDate($transport_mode);

// CORRECTION : Enregistrer la commande dans la base de données
try {
    $conn->begin_transaction();
    
    // Déterminer le mode de paiement pour la table
    $payment_mode_db = 'MTNMomo'; // Par défaut
    if ($payment_method == 'telephone') {
        $payment_mode_db = ($mobile_operator == 'mtn') ? 'MTNMomo' : 'OrangeMoney';
    } elseif ($payment_method == 'cash') {
        $payment_mode_db = 'Cash';
    }
    
    $created_by = 'client_' . $user_id;
    
    // CORRECTION: Vérifier si le code de commande existe déjà
    $check_code_stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE order_code = ?");
    $check_code_stmt->bind_param("s", $order_number);
    $check_code_stmt->execute();
    $result = $check_code_stmt->get_result();
    $row = $result->fetch_assoc();
    $check_code_stmt->close();
    
    if ($row['count'] > 0) {
        // Le code existe déjà, en générer un nouveau
        $order_number = generateUniqueOrderCode($conn);
        $_SESSION['order_code'] = $order_number;
    }
    
    // CORRECTION: Insérer une seule commande dans la table orders
    // Nous allons insérer un enregistrement principal pour la commande
    // et utiliser order_items pour les produits
    
    // Insérer la commande principale
    $insert_order = $conn->prepare("
        INSERT INTO orders (
            user_id, client_email, product_id, product_name, quantity, 
            order_code, order_date, total_amount, status, transport_mode, 
            delivery_city, delivery_address, notes, created_by_admin, created_by, hidden_for_client
        ) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, 'Préparation', ?, ?, ?, ?, 0, ?, 0)
    ");
    
    // Pour la commande principale, nous mettons une valeur représentative
    // Le produit_id et product_name seront pour le premier produit, mais c'est juste pour la structure
    $first_product_id = 0;
    $first_product_name = "Commande multiple";
    
    if (!empty($order_items_data)) {
        $first_product_id = $order_items_data[0]['product_id'];
        $first_product_name = $order_items_data[0]['product_name'];
    }
    
    $quantity_for_order = 1; // Quantité fixe pour l'en-tête de commande
    
    $insert_order->bind_param(
        "isisssdsssss", 
        $user_id,
        $email,
        $first_product_id,
        $first_product_name,
        $quantity_for_order,
        $order_number,
        $grand_total,
        $transport_mode,
        $delivery_city,
        $delivery_address,
        $notes,
        $created_by
    );
    
    if (!$insert_order->execute()) {
        throw new Exception("Erreur lors de l'insertion de la commande: " . $conn->error . " - Code: " . $order_number);
    }
    
    $order_id = $conn->insert_id;
    $insert_order->close();
    
    // Maintenant, pour chaque produit, insérer dans order_items
    foreach ($order_items_data as $item_data) {
        $product_id = $item_data['product_id'];
        $product_name = $item_data['product_name'];
        $quantity = $item_data['quantity'];
        
        // Insérer dans la table order_items
        $insert_item = $conn->prepare("
            INSERT INTO order_items (
                order_id, product_id, product_name, quantity, 
                price_china_at_order, price_shipping_at_order
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $insert_item->bind_param(
            "iisiid",
            $order_id,
            $product_id,
            $product_name,
            $quantity,
            $item_data['price_chine'],
            $item_data['shipping_price']
        );
        
        if (!$insert_item->execute()) {
            throw new Exception("Erreur lors de l'insertion des détails de la commande: " . $conn->error);
        }
        
        $insert_item->close();
        
        // Mettre à jour le stock du produit
        $update_stmt = $conn->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?");
        $update_stmt->bind_param("iii", $quantity, $product_id, $quantity);
        
        if (!$update_stmt->execute()) {
            throw new Exception("Erreur lors de la mise à jour du stock pour le produit " . $product_name);
        }
        
        $update_stmt->close();
    }
    
    // CORRECTION: Insérer un seul paiement pour toute la commande
    $payment_code = 'PAY' . date('YmdHis') . mt_rand(1000, 9999);
    
    $insert_payment = $conn->prepare("
        INSERT INTO payments (
            payment_code, order_id, user_id, admin_created, type, mode, amount, status, transaction_date
        ) VALUES (?, ?, ?, 0, 'Tranche 1', ?, ?, 'En attente', NOW())
    ");
    
    $insert_payment->bind_param(
        "siisd",
        $payment_code,
        $order_id,
        $user_id,
        $payment_mode_db,
        $cart_total_chine
    );
    
    if (!$insert_payment->execute()) {
        throw new Exception("Erreur lors de l'insertion du paiement: " . $conn->error);
    }
    
    $insert_payment->close();
    
    $conn->commit();
    
    // Envoyer un email de confirmation (simulation)
    $subject = "Confirmation de votre commande #$order_number";
    $message = "
        Bonjour $fullname,\n\n
        Merci pour votre commande sur WeBuy !\n\n
        Numéro de commande: $order_number\n
        Date: " . date('d/m/Y H:i') . "\n
        Livraison estimée: $estimated_delivery\n\n
        Détails de la commande:\n";
        
    foreach ($_SESSION['cart'] as $item) {
        $message .= " - " . $item['name'] . " x" . $item['quantity'] . "\n";
    }
    
    $message .= "\nTotal Chine: " . number_format($cart_total_chine, 0, ',', ' ') . " FCFA\n";
    $message .= "Transport: " . number_format($shipping_total, 0, ',', ' ') . " FCFA\n";
    $message .= "Total global: " . number_format($grand_total, 0, ',', ' ') . " FCFA\n\n";
    $message .= "Mode de livraison: " . $transport_mode . "\n";
    $message .= "Adresse de livraison: " . $delivery_address . ", " . $delivery_city . "\n\n";
    $message .= "Merci de votre confiance !\n\n";
    $message .= "L'équipe WeBuy";
    
    // Enregistrer les données de la commande dans la session pour l'affichage
    $_SESSION['last_order'] = [
        'order_number' => $order_number,
        'order_id' => $order_id,
        'order_date' => date('d/m/Y H:i'),
        'estimated_delivery' => $estimated_delivery,
        'grand_total' => $grand_total,
        'cart_total_chine' => $cart_total_chine,
        'shipping_total' => $shipping_total,
        'transport_mode' => $transport_mode,
        'delivery_city' => $delivery_city,
        'delivery_address' => $delivery_address,
        'payment_method' => $payment_method,
        'mobile_operator' => $mobile_operator,
        'payment_phone' => $payment_phone,
        'notes' => $notes
    ];
    
    // Sauvegarder les données des produits pour l'affichage
    $_SESSION['last_order_items'] = $order_items_data;
    
    // Vider le panier après confirmation
    unset($_SESSION['cart']);
    unset($_SESSION['order_code']); // Nettoyer le code de commande de la session
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("Erreur lors de l'enregistrement de la commande: " . $e->getMessage());
    $_SESSION['error_message'] = 'Une erreur est survenue lors de l\'enregistrement de votre commande: ' . $e->getMessage();
    header('Location: order-summary.php');
    exit();
}

$conn->close();

// Récupérer les données de la dernière commande pour l'affichage
$last_order = $_SESSION['last_order'] ?? [];
$last_order_items = $_SESSION['last_order_items'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Commande - WeBuy</title>
    <link rel="stylesheet" href="../../css/dashboard/order-confirmation.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="manifest" href="../../manifest.json">
    <link rel="icon" href="../../images/icons/client-192.png" type="image/png">
    <style>
        .confirmation-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .confirmation-success {
            background: #f8fff8;
            border: 2px solid #4CAF50;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .success-icon {
            font-size: 80px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        
        .order-number, .order-date, .delivery-date {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            display: inline-block;
            min-width: 300px;
        }
        
        .confirmation-actions {
            margin-top: 30px;
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-primary, .btn-secondary, .btn-outline {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
            border: none;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .btn-outline {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        
        .btn-outline:hover {
            background: var(--primary-light);
        }
        
        .order-summary-section {
            margin-bottom: 30px;
        }
        
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .summary-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .card-icon.total { background: #4a6cf7; }
        .card-icon.china { background: #28a745; }
        .card-icon.shipping { background: #ffc107; }
        .card-icon.transport { background: #dc3545; }
        .card-icon.delivery { background: #17a2b8; }
        
        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .details-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .section-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .product-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .product-image img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .receipt-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .receipt-content {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .hidden {
            display: none !important;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid #f5c6cb;
        }
        
        .alert-error i {
            margin-right: 10px;
        }
        
        .delivery-info {
            background: #e7f3ff;
            border: 1px solid #b6d4fe;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .delivery-info i {
            color: #0d6efd;
            font-size: 24px;
        }
    </style>
</head>
<body>
    <header class="confirmation-header">
        <a href="../../index.html" class="logo">
            <img src="../../images/Photos/Group 5.png" alt="Logo WeBuy" class="logo-img" style="height: 40px;">
        </a>
        <nav class="nav-buttons">
            <a href="../../pages/dashboard/my-order-list.php" class="btn-login">Mes Commandes</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="confirmation-container">
        <!-- Afficher les erreurs s'il y en a -->
        <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error_message']; ?>
            <?php unset($_SESSION['error_message']); ?>
        </div>
        <?php endif; ?>
        
        <!-- Confirmation Success -->
        <div class="confirmation-success">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Commande Confirmée !</h1>
            <p class="success-message">Merci pour votre commande. Elle a été enregistrée avec succès.</p>
            
            <div class="order-number">
                <span>Numéro de commande:</span>
                <strong><?php echo htmlspecialchars($last_order['order_number'] ?? $order_number); ?></strong>
            </div>
            
            <div class="order-date">
                <span>Date de commande:</span>
                <strong><?php echo htmlspecialchars($last_order['order_date'] ?? date('d/m/Y H:i')); ?></strong>
            </div>
            
            <div class="delivery-date">
                <span>Livraison estimée:</span>
                <strong><?php echo htmlspecialchars($last_order['estimated_delivery'] ?? $estimated_delivery); ?></strong>
            </div>
            
            <div class="delivery-info">
                <i class="fas fa-<?php echo ($transport_mode == 'Bateau') ? 'ship' : 'plane'; ?>"></i>
                <div>
                    <strong>Mode de livraison: <?php echo htmlspecialchars($transport_mode); ?></strong><br>
                    <small>
                        <?php 
                        switch($transport_mode) {
                            case 'Avion Express': echo 'Livraison en 3-5 jours ouvrés'; break;
                            case 'Avion Normal': echo 'Livraison en 15-20 jours ouvrés'; break;
                            case 'Bateau': echo 'Livraison en 45-50 jours ouvrés'; break;
                        }
                        ?>
                    </small>
                </div>
            </div>
            
            <div class="confirmation-actions">
                <a href="../../pages/dashboard/my-order-list.php" class="btn-primary">
                    <i class="fas fa-list"></i> Voir mes commandes
                </a>
                <a href="../../php/orders/new-order.php" class="btn-secondary">
                    <i class="fas fa-shopping-cart"></i> Nouvelle commande
                </a>
                <button id="printReceipt" class="btn-outline">
                    <i class="fas fa-print"></i> Imprimer le reçu
                </button>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary-section">
            <h2><i class="fas fa-receipt"></i> Récapitulatif de la commande</h2>
            
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="card-icon total">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="card-content">
                        <h3>Total de la commande</h3>
                        <p class="card-amount"><?php echo number_format($last_order['grand_total'] ?? $grand_total, 0, ',', ' '); ?> FCFA</p>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon china">
                        <i class="fas fa-tag"></i>
                    </div>
                    <div class="card-content">
                        <h3>Prix Chine</h3>
                        <p class="card-amount"><?php echo number_format($last_order['cart_total_chine'] ?? $cart_total_chine, 0, ',', ' '); ?> FCFA</p>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon shipping">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <div class="card-content">
                        <h3>Transport</h3>
                        <p class="card-amount"><?php echo number_format($last_order['shipping_total'] ?? $shipping_total, 0, ',', ' '); ?> FCFA</p>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon transport">
                        <i class="fas fa-<?php echo (($last_order['transport_mode'] ?? $transport_mode) == 'Bateau') ? 'ship' : 'plane'; ?>"></i>
                    </div>
                    <div class="card-content">
                        <h3>Mode de transport</h3>
                        <p class="card-amount"><?php echo htmlspecialchars($last_order['transport_mode'] ?? $transport_mode); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Details -->
        <div class="order-details-grid">
            <!-- Products List -->
            <div class="details-section">
                <div class="section-header">
                    <i class="fas fa-boxes"></i>
                    <h3>Produits commandés</h3>
                </div>
                
                <div class="products-list">
                    <?php foreach ($last_order_items as $item): ?>
                    <div class="product-item">
                        <div class="product-image">
                            <?php if (!empty($item['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                 onerror="this.src='<?php echo FALLBACK_IMAGE; ?>'">
                            <?php else: ?>
                            <img src="<?php echo FALLBACK_IMAGE; ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <div class="product-meta">
                                <span class="quantity">Quantité: <?php echo $item['quantity']; ?></span>
                                <span class="price"><?php echo number_format($item['price_chine'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                        </div>
                        <div class="product-total">
                            <?php echo number_format($item['item_total'], 0, ',', ' '); ?> FCFA
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Shipping Details -->
            <div class="details-section">
                <div class="section-header">
                    <i class="fas fa-truck"></i>
                    <h3>Détails de livraison</h3>
                </div>
                
                <div class="shipping-details">
                    <div class="detail-row">
                        <i class="fas fa-user"></i>
                        <div>
                            <span class="detail-label">Nom complet</span>
                            <p class="detail-value"><?php echo htmlspecialchars($fullname); ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <span class="detail-label">Adresse de livraison</span>
                            <p class="detail-value">
                                <?php echo htmlspecialchars($last_order['delivery_address'] ?? $delivery_address); ?><br>
                                <?php echo htmlspecialchars($last_order['delivery_city'] ?? $delivery_city); ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <i class="fas fa-phone"></i>
                        <div>
                            <span class="detail-label">Téléphone</span>
                            <p class="detail-value"><?php echo htmlspecialchars($user['phone'] ?? ''); ?></p>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <span class="detail-label">Email</span>
                            <p class="detail-value"><?php echo htmlspecialchars($email); ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($notes)): ?>
                    <div class="detail-row">
                        <i class="fas fa-sticky-note"></i>
                        <div>
                            <span class="detail-label">Notes spéciales</span>
                            <p class="detail-value"><?php echo htmlspecialchars($notes); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Details -->
            <div class="details-section">
                <div class="section-header">
                    <i class="fas fa-credit-card"></i>
                    <h3>Détails de paiement</h3>
                </div>
                
                <div class="payment-details">
                    <div class="detail-row">
                        <i class="fas fa-money-check-alt"></i>
                        <div>
                            <span class="detail-label">Méthode de paiement</span>
                            <p class="detail-value">
                                <?php 
                                echo $payment_method == 'telephone' ? 'Paiement Mobile' : 'Paiement en espèces';
                                ?>
                            </p>
                        </div>
                    </div>
                    
                    <?php if ($payment_method == 'telephone'): ?>
                    <div class="detail-row">
                        <i class="fas fa-mobile-alt"></i>
                        <div>
                            <span class="detail-label">Opérateur mobile</span>
                            <p class="detail-value">
                                <?php 
                                echo $mobile_operator == 'mtn' ? 'MTN Mobile Money' : 'Orange Money';
                                ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="detail-row">
                        <i class="fas fa-phone"></i>
                        <div>
                            <span class="detail-label">Numéro de paiement</span>
                            <p class="detail-value"><?php echo htmlspecialchars($payment_phone); ?></p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="detail-row">
                        <i class="fas fa-building"></i>
                        <div>
                            <span class="detail-label">Lieu de paiement</span>
                            <p class="detail-value">Bureau WeBuy Douala</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="payment-schedule">
                        <h4>Échéancier de paiement</h4>
                        <div class="payment-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <strong>Prix Chine: <?php echo number_format($last_order['cart_total_chine'] ?? $cart_total_chine, 0, ',', ' '); ?> FCFA</strong>
                                <p>À payer maintenant</p>
                            </div>
                        </div>
                        <div class="payment-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <strong>Transport & Douane: <?php echo number_format($last_order['shipping_total'] ?? $shipping_total, 0, ',', ' '); ?> FCFA</strong>
                                <p>À payer à la réception</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Next Steps -->
        <div class="next-steps">
            <h2><i class="fas fa-road"></i> Prochaines étapes</h2>
            
            <div class="steps-timeline">
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h4>1. Traitement de la commande</h4>
                    <p>Nous préparons vos produits en Chine (2-3 jours ouvrés)</p>
                </div>
                
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-plane-departure"></i>
                    </div>
                    <h4>2. Expédition de la Chine</h4>
                    <p>Vos produits sont expédiés vers le Cameroun</p>
                </div>
                
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-customs"></i>
                    </div>
                    <h4>3. Déclaration en douane</h4>
                    <p>Nous effectuons les formalités douanières</p>
                </div>
                
                <div class="step">
                    <div class="step-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <h4>4. Livraison à domicile</h4>
                    <p>Livraison à votre adresse dans les délais indiqués</p>
                </div>
            </div>
            
            <div class="support-info">
                <p>
                    <i class="fas fa-question-circle"></i>
                    <strong>Des questions ?</strong> Contactez notre support au 
                    <a href="tel:+237677777777">+237 6 77 77 77 77</a> ou par email à 
                    <a href="mailto:support@webuy.cm">support@webuy.cm</a>
                </p>
            </div>
        </div>
    </main>

    <!-- Receipt Modal (for printing) -->
    <div id="receiptModal" class="receipt-modal">
        <div class="receipt-content">
            <div class="receipt-header">
                <button class="close-receipt">&times;</button>
                <h2>Reçu de commande</h2>
            </div>
            <div class="receipt-body" id="receiptContent">
                <!-- Receipt content will be generated by JavaScript -->
            </div>
            <div class="receipt-footer">
                <button id="printReceiptBtn" class="btn-primary">
                    <i class="fas fa-print"></i> Imprimer
                </button>
            </div>
        </div>
    </div>

    <footer class="confirmation-footer" style="text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #eee;">
        <div class="footer-content">
            <div class="footer-section">
                <h4>WeBuy</h4>
                <p>Votre partenaire d'achat en Chine</p>
                <p>Simple, Rapide, Fiable</p>
            </div>
            
            <div class="footer-section">
                <h4>Contact</h4>
                <p><i class="fas fa-phone"></i> +237 6 77 77 77 77</p>
                <p><i class="fas fa-envelope"></i> support@webuy.cm</p>
                <p><i class="fas fa-map-marker-alt"></i> Douala, Cameroun</p>
            </div>
            
            <div class="footer-section">
                <h4>Liens rapides</h4>
                <a href="../../pages/dashboard/my-order-list.php">Mes commandes</a><br>
                <a href="../../php/orders/new-order.php">Nouvelle commande</a><br>
                <a href="../../index.html">Accueil</a>
            </div>
        </div>
        
        <div class="footer-bottom" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
            <p>&copy; 2025 WeBuy, Tous droits réservés.</p>
        </div>
    </footer>

    <script src="../../js/dashboard/order-confirmation.js"></script>
</body>
</html>