<?php
/**
 * order-summary.php - Récapitulatif et paiement
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

// Vérifier que le panier n'est pas vide
if (empty($_SESSION['cart'])) {
    $_SESSION['error_message'] = 'Votre panier est vide. Veuillez sélectionner des produits.';
    header('Location: new-order.php');
    exit();
}

// CORRECTION : Vérifier si les constantes sont déjà définies avant d'inclure les fichiers
if (!defined('DB_NAME')) {
    require_once dirname(__DIR__, 2) . '/php/includes/db_connect.php';
}
require_once dirname(__DIR__, 2) . '/php/includes/functions.php';

// CORRECTION : Définir FALLBACK_IMAGE uniquement si pas déjà défini
if (!defined('FALLBACK_IMAGE')) {
    define('FALLBACK_IMAGE', 'uploads/product_images/placeholder.jpg');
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

$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';

// Variables du formulaire
$transport_mode = $_SESSION['transport_mode'] ?? 'Avion Express';
$delivery_city = $_SESSION['delivery_city'] ?? $city;
$delivery_address = $_SESSION['delivery_address'] ?? '';
$notes = $_SESSION['notes'] ?? '';
$payment_method = $_SESSION['payment_method'] ?? 'telephone';
$mobile_operator = $_SESSION['mobile_operator'] ?? 'mtn';
$payment_phone = $_SESSION['payment_phone'] ?? $phone;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transport_mode = $conn->real_escape_string($_POST['transport_mode'] ?? 'Avion Express');
    $delivery_city = $conn->real_escape_string($_POST['delivery_city'] ?? '');
    $delivery_address = $conn->real_escape_string($_POST['delivery_address'] ?? '');
    $notes = $conn->real_escape_string($_POST['notes'] ?? '');
    $payment_method = $conn->real_escape_string($_POST['payment_method'] ?? 'telephone');
    $mobile_operator = $conn->real_escape_string($_POST['mobile_operator'] ?? 'mtn');
    $payment_phone = $conn->real_escape_string($_POST['payment_phone'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($delivery_city)) {
        $errors[] = "La ville de livraison est requise";
    }
    
    if (empty($delivery_address)) {
        $errors[] = "L'adresse de livraison est requise";
    }
    
    if ($payment_method == 'telephone' && empty($payment_phone)) {
        $errors[] = "Le numéro de téléphone est requis pour le paiement mobile";
    }
    
    if (empty($errors)) {
        // Enregistrer les données dans la session
        $_SESSION['transport_mode'] = $transport_mode;
        $_SESSION['delivery_city'] = $delivery_city;
        $_SESSION['delivery_address'] = $delivery_address;
        $_SESSION['notes'] = $notes;
        $_SESSION['payment_method'] = $payment_method;
        $_SESSION['mobile_operator'] = $mobile_operator;
        $_SESSION['payment_phone'] = $payment_phone;
        
        // CORRECTION : Générer un code de commande unique
        $order_code = generateUniqueOrderCode($conn);
        $_SESSION['order_code'] = $order_code;
        
        // Rediriger vers la confirmation
        header('Location: order-confirmation.php');
        exit();
    } else {
        $_SESSION['error_message'] = implode('<br>', $errors);
    }
}

// CORRECTION : Fonction pour générer un code de commande unique
function generateUniqueOrderCode($conn) {
    $prefix = 'CMD';
    $unique = false;
    $order_code = '';
    
    // Tentatives pour générer un code unique
    for ($i = 0; $i < 10; $i++) {
        // Générer un code avec timestamp et random
        $timestamp = date('YmdHis');
        $random = mt_rand(1000, 9999);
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
    }
    
    // Si on n'a pas trouvé de code unique après 10 tentatives, utiliser microtime
    if (!$unique) {
        $order_code = $prefix . microtime(true) . mt_rand(10000, 99999);
    }
    
    return $order_code;
}

// CORRECTION : Calculer les prix correctement
$cart_total_chine = 0;
$shipping_prices = [
    'Avion Express' => 0,
    'Avion Normal' => 0,
    'Bateau' => 0
];

foreach ($_SESSION['cart'] as $product_id => $item) {
    // Récupérer les prix de transport pour ce produit
    $price_stmt = $conn->prepare("SELECT price_chine, price_shipping_express, price_shipping_normal, price_shipping_boat FROM products WHERE id = ?");
    $price_stmt->bind_param("i", $product_id);
    $price_stmt->execute();
    $price_result = $price_stmt->get_result();
    $product_prices = $price_result->fetch_assoc();
    $price_stmt->close();
    
    if ($product_prices) {
        // CORRECTION : Calculer le prix Chine pour ce produit
        $item_price_chine = $product_prices['price_chine'] * $item['quantity'];
        $cart_total_chine += $item_price_chine;
        
        // CORRECTION : Calculer les prix de transport pour chaque mode
        $express_price = $product_prices['price_shipping_express'] ?? ($product_prices['price_chine'] * 0.3);
        $normal_price = $product_prices['price_shipping_normal'] ?? ($product_prices['price_chine'] * 0.2);
        $boat_price = $product_prices['price_shipping_boat'] ?? ($product_prices['price_chine'] * 0.1);
        
        $shipping_prices['Avion Express'] += $express_price * $item['quantity'];
        $shipping_prices['Avion Normal'] += $normal_price * $item['quantity'];
        $shipping_prices['Bateau'] += $boat_price * $item['quantity'];
    }
}

// CORRECTION : Calculer les totaux
$shipping_total = $shipping_prices[$transport_mode] ?? 0;
$grand_total = $cart_total_chine + $shipping_total;

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Récapitulatif - WeBuy</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/order-summary.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="manifest" href="../../manifest.json">
    <link rel="icon" href="../../images/icons/client-192.png" type="image/png">
</head>
<body>
    <header>
        <a href="../../index.html" class="logo">
            <div class="logo">
                <img src="../../images/Photos/Group 5.png" alt="Logo WeBuy" class="logo-img">
            </div>
        </a>
        <nav class="nav-buttons">
            <a href="my-order-list.php" class="btn-login">Mes Commandes</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="welcome-section">
            <h1 style="margin-bottom: 8px; color: var(--text-color); font-size: 1.5rem;">
                Récapitulatif de votre commande
            </h1>
            <div class="client-code">
                <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
            </div>
        </div>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $_SESSION['error_message']; ?>
            <?php unset($_SESSION['error_message']); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" id="orderSummaryForm" class="summary-form">
            <div class="form-grid">
                <!-- Section 1: Détails de la commande -->
                <div class="form-section">
                    <div class="section-header">
                        <i class="fas fa-shopping-cart"></i>
                        <h2>Détails de la commande</h2>
                    </div>
                    
                    <div class="order-details">
                        <table class="order-table">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Prix Chine</th>
                                    <th>Quantité</th>
                                    <th>Total Chine</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['cart'] as $product_id => $item): 
                                    $item_total = $item['price_chine'] * $item['quantity'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="product-info">
                                            <?php if (isset($item['image_url']) && $item['image_url']): ?>
                                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                 class="product-thumb"
                                                 onerror="this.src='<?php echo FALLBACK_IMAGE; ?>'">
                                            <?php endif; ?>
                                            <span><?php echo htmlspecialchars($item['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo number_format($item['price_chine'], 0, ',', ' '); ?> FCFA</td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td><?php echo number_format($item_total, 0, ',', ' '); ?> FCFA</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <div class="order-totals">
                            <div class="total-row">
                                <span>Sous-total Prix Chine:</span>
                                <span class="total-amount" id="china-total" data-total="<?php echo $cart_total_chine; ?>">
                                    <?php echo number_format($cart_total_chine, 0, ',', ' '); ?> FCFA
                                </span>
                            </div>
                            <div class="total-row">
                                <span>Transport (<span id="transport-label"><?php echo $transport_mode; ?></span>):</span>
                                <span class="total-amount" id="shipping-total"><?php echo number_format($shipping_total, 0, ',', ' '); ?> FCFA</span>
                            </div>
                            <div class="total-row grand-total">
                                <span>Total global:</span>
                                <span class="total-amount" id="grand-total"><?php echo number_format($grand_total, 0, ',', ' '); ?> FCFA</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Section 2: Livraison -->
                <div class="form-section">
                    <div class="section-header">
                        <i class="fas fa-truck"></i>
                        <h2>Transport & Livraison</h2>
                    </div>
                    
                    <div class="form-group">
                        <label for="transport_mode">Mode de transport</label>
                        <div class="transport-options">
                            <div class="transport-option <?php echo $transport_mode == 'Avion Express' ? 'selected' : ''; ?>" 
                                 data-mode="Avion Express" data-price="<?php echo $shipping_prices['Avion Express']; ?>">
                                <div>
                                    <i class="fas fa-plane"></i>
                                    <strong>Avion Express</strong>
                                    <small>3-5 jours</small>
                                </div>
                                <span class="option-price"><?php echo number_format($shipping_prices['Avion Express'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                            
                            <div class="transport-option <?php echo $transport_mode == 'Avion Normal' ? 'selected' : ''; ?>" 
                                 data-mode="Avion Normal" data-price="<?php echo $shipping_prices['Avion Normal']; ?>">
                                <div>
                                    <i class="fas fa-plane"></i>
                                    <strong>Avion Normal</strong>
                                    <small>15-20 jours</small>
                                </div>
                                <span class="option-price"><?php echo number_format($shipping_prices['Avion Normal'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                            
                            <div class="transport-option <?php echo $transport_mode == 'Bateau' ? 'selected' : ''; ?>" 
                                 data-mode="Bateau" data-price="<?php echo $shipping_prices['Bateau']; ?>">
                                <div>
                                    <i class="fas fa-ship"></i>
                                    <strong>Bateau</strong>
                                    <small>45-50 jours</small>
                                </div>
                                <span class="option-price"><?php echo number_format($shipping_prices['Bateau'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                        </div>
                        <input type="hidden" id="transport_mode" name="transport_mode" value="<?php echo htmlspecialchars($transport_mode); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="delivery_city">Ville de livraison</label>
                        <div class="input-with-icon">
                            <i class="fas fa-city"></i>
                            <input type="text" id="delivery_city" name="delivery_city" 
                                   value="<?php echo htmlspecialchars($delivery_city); ?>" 
                                   placeholder="Ex: Douala" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="delivery_address">Adresse complète de livraison</label>
                        <div class="input-with-icon">
                            <i class="fas fa-map-marker-alt"></i>
                            <textarea id="delivery_address" name="delivery_address" 
                                      rows="3" placeholder="Rue, quartier, repères..." required><?php echo htmlspecialchars($delivery_address); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes spéciales (optionnel)</label>
                        <div class="input-with-icon">
                            <i class="fas fa-sticky-note"></i>
                            <textarea id="notes" name="notes" rows="2" 
                                      placeholder="Instructions pour le livreur..."><?php echo htmlspecialchars($notes); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Section 3: Paiement -->
                <div class="form-section">
                    <div class="section-header">
                        <i class="fas fa-credit-card"></i>
                        <h2>Paiement</h2>
                    </div>
                    
                    <div class="payment-info">
                        <p class="payment-note">
                            <i class="fas fa-info-circle"></i>
                            Le paiement se fait en 2 tranches :
                            <br>
                            <strong>1. Prix Chine (<?php echo number_format($cart_total_chine, 0, ',', ' '); ?> FCFA)</strong> - Payable maintenant
                            <br>
                            <strong>2. Transport & Douane (<?php echo number_format($shipping_total, 0, ',', ' '); ?> FCFA)</strong> - Payable à la réception
                        </p>
                    </div>
                    
                    <div class="form-group">
                        <label>Méthode de paiement pour la 1ère tranche</label>
                        
                        <div class="payment-options">
                            <div class="payment-option <?php echo $payment_method == 'telephone' ? 'selected' : ''; ?>" 
                                 data-method="telephone">
                                <div class="option-content">
                                    <i class="fas fa-mobile-alt"></i>
                                    <div>
                                        <strong>Paiement mobile</strong>
                                        <small>MTN Mobile Money ou Orange Money</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="payment-option <?php echo $payment_method == 'cash' ? 'selected' : ''; ?>" 
                                 data-method="cash">
                                <div class="option-content">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <div>
                                        <strong>Paiement en espèces</strong>
                                        <small>À nos bureaux à Douala</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" id="payment_method" name="payment_method" value="<?php echo htmlspecialchars($payment_method); ?>">
                    </div>
                    
                    <!-- Options pour paiement mobile -->
                    <div id="mobile_payment_options" class="<?php echo $payment_method != 'telephone' ? 'hidden' : ''; ?>">
                        <div class="form-group">
                            <label>Opérateur mobile</label>
                            <div class="operator-options">
                                <div class="operator-option <?php echo $mobile_operator == 'mtn' ? 'selected' : ''; ?>" data-operator="mtn">
                                    <img src="../../images/Photos/MTN.jpg" alt="MTN" style="width: 30px; height: 30px; object-fit: contain;">
                                    <span>MTN Mobile Money</span>
                                </div>
                                
                                <div class="operator-option <?php echo $mobile_operator == 'orange' ? 'selected' : ''; ?>" data-operator="orange">
                                    <img src="../../images/Photos/Orange.png" alt="Orange Money" style="width: 30px; height: 30px; object-fit: contain;">
                                    <span>Orange Money</span>
                                </div>
                            </div>
                            <input type="hidden" id="mobile_operator" name="mobile_operator" value="<?php echo htmlspecialchars($mobile_operator); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_phone">Numéro de téléphone</label>
                            <div class="input-with-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="payment_phone" name="payment_phone" 
                                       value="<?php echo htmlspecialchars($payment_phone); ?>" 
                                       placeholder="6XXXXXXXX" pattern="[0-9]{9}">
                            </div>
                            <small class="help-text">Format: 6XXXXXXXX (sans indicatif)</small>
                        </div>
                    </div>
                    
                    <!-- Options pour paiement cash -->
                    <div id="cash_payment_options" class="<?php echo $payment_method != 'cash' ? 'hidden' : ''; ?>">
                        <div class="cash-info">
                            <p><i class="fas fa-map-marker-alt"></i> <strong>Bureau WeBuy Douala</strong></p>
                            <p>Boulevard de la Liberté, Immeuble XYZ</p>
                            <p>Ouvert du lundi au vendredi: 8h-17h</p>
                            <p>Samedi: 9h-13h</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="../../php/orders/new-order.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour au panier
                </a>
                
                <button type="submit" class="btn-primary btn-large">
                    <i class="fas fa-lock"></i> Confirmer et payer
                </button>
            </div>
        </form>
    </main>
    
    <footer class="footer-note">
        <p style="text-align: center; color: var(--text-light); font-size: 0.9rem;">
            <a href="#" style="color: var(--primary-color); text-decoration: none;">A propos</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">FAQ</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">Comment ça marche</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">Contact</a>
        </p>
        <p style="margin-top:8px; font-size: 0.8em; text-align: center; color: var(--text-light);">
            &copy; 2025 Webuy, Tous droits réservés. Avis et Conformité
        </p>
    </footer>
    
    <script src="../../js/dashboard/order-summary.js"></script>
</body>
</html>