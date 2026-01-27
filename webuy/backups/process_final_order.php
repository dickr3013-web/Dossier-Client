<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// --- 1. VÉRIFICATIONS CRITIQUES ---

// A. Vérification de la méthode POST (Sécurité)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // CORRECTION CRITIQUE: Renvoie une réponse JSON si la méthode est incorrecte
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Méthode de requête invalide."]);
    exit; // Arrête l'exécution
}

// B. Vérification de l'utilisateur
if (!isset($_SESSION['user_id'])) {
    // Redirection vers la page de connexion ou une page d'erreur
    header('Location: login.php');
    exit;
}

// C. Vérification des données de session
if (!isset($_SESSION['finalSelectedItems']) || 
    !isset($_SESSION['orderData']['transportMode']) ||
    !is_array($_SESSION['finalSelectedItems'])) 
{
    // Si la session est incomplète (articles ou mode de transport manquant)
    $_SESSION['error_message'] = "Erreur: Les données de la commande sont incomplètes. Veuillez recommencer la sélection.";
    header('Location: new_order.php'); // Redirection vers l'étape de sélection
    exit;
}

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8", DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction(); // Démarrer la transaction
} catch (PDOException $e) {
    // Si la connexion échoue, il est inutile de continuer
    die("Erreur de connexion à la base de données."); 
}

// --- 3. PRÉPARATION DES DONNÉES (POST et SESSION) ---

// Les données POST proviennent du formulaire de livraison dans new_order.php (ou delivery_info.php)
// J'ai renommé les clés ici pour correspondre aux noms de champs du formulaire new_order.php que vous avez montré.
$delivery_city = trim($_POST['city'] ?? ''); // Utilisation de 'city'
$delivery_address = trim($_POST['address'] ?? ''); // Utilisation de 'address'
$notes = trim($_POST['notes'] ?? NULL); // Peut être NULL
// $client_email est souvent déjà dans la session, mais peut être passé par un champ caché si nécessaire
$client_email = $_SESSION['user_email'] ?? 'unknown@example.com'; 

// Données SESSION
$user_id = $_SESSION['user_id'];
$transport_mode = $_SESSION['orderData']['transportMode'];
$articles = $_SESSION['finalSelectedItems'];

// Validation des champs POST
if (empty($delivery_city) || empty($delivery_address)) {
    // En cas d'erreur de validation (champs vides), redirection vers la page du formulaire
    $_SESSION['error_message'] = "Veuillez remplir la ville et l'adresse de livraison complètes.";
    
    // Stockage temporaire des données pour pré-remplissage en cas d'erreur de validation
    $_SESSION['orderData']['delivery_city'] = $delivery_city;
    $_SESSION['orderData']['delivery_address'] = $delivery_address;
    $_SESSION['orderData']['notes'] = $notes;
    
    // Redirection vers la page du formulaire (celle qui contient le formulaire)
    header('Location: new_order.php'); 
    exit;
}

// --- 4. CALCUL DU TOTAL FINAL (Aucune modification nécessaire ici, la logique est correcte) ---
$total_amount = 0;
$total_articles_qty = 0;

$price_column_suffix = '';
if ($transport_mode === 'Avion Express') {
    $price_column_suffix = '_express';
} elseif ($transport_mode === 'Avion Normal') {
    $price_column_suffix = '_normal';
} elseif ($transport_mode === 'Bateau') {
    $price_column_suffix = '_boat';
}

foreach ($articles as $item) {
    $qty = (int)($item['quantity'] ?? 0);
    $price_chine = (float)($item['price_chine'] ?? 0);
    
    $shipping_key = 'price_shipping' . $price_column_suffix;
    $price_shipping = (float)($item[$shipping_key] ?? 0);

    if ($qty > 0) {
        $total_unit_price = $price_chine + $price_shipping;
        $total_amount += $total_unit_price * $qty;
        $total_articles_qty += $qty;
    }
}

if ($total_articles_qty === 0 || $total_amount <= 0) {
    $pdo->rollBack();
    $_SESSION['error_message'] = "Erreur de calcul : La commande est vide ou le montant est invalide.";
    header('Location: new_order.php');
    exit;
}


// --- 5. ENREGISTREMENT DANS LA BASE DE DONNÉES (Transaction) ---

try {
    // 5.1. Insertion dans la table principale `orders`
    $sql_order = "INSERT INTO orders (user_id, client_email, total_amount, status, transport_mode, delivery_city, delivery_address, notes, created_by_admin, created_by)
                  VALUES (:user_id, :client_email, :total_amount, 'En attente', :transport_mode, :delivery_city, :delivery_address, :notes, 0, :created_by)";
    
    $stmt_order = $pdo->prepare($sql_order);

    $order_code = 'WBY-' . time() . '-' . rand(100, 999);
    
    $stmt_order->execute([
        ':user_id' => $user_id,
        ':client_email' => $client_email,
        ':total_amount' => $total_amount,
        ':transport_mode' => $transport_mode,
        ':delivery_city' => $delivery_city,
        ':delivery_address' => $delivery_address,
        ':notes' => $notes,
        ':created_by' => $_SESSION['user_fullname'] ?? 'Client Web'
    ]);

    $order_id = $pdo->lastInsertId();

    // 5.2. Mise à jour de la table `orders` avec l'order_code
    $sql_update_code = "UPDATE orders SET order_code = :order_code WHERE id = :order_id";
    $stmt_update_code = $pdo->prepare($sql_update_code);
    $stmt_update_code->execute([
        ':order_code' => $order_code,
        ':order_id' => $order_id
    ]);


    // 5.3. Insertion des détails dans la table `order_items` (Logique correcte)
    $sql_item = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price_china_at_order, price_shipping_at_order)
                 VALUES (:order_id, :product_id, :product_name, :quantity, :price_china, :price_shipping)";
    $stmt_item = $pdo->prepare($sql_item);

    foreach ($articles as $item) {
        $qty = (int)($item['quantity'] ?? 0);
        $price_chine = (float)($item['price_chine'] ?? 0);
        $shipping_key = 'price_shipping' . $price_column_suffix;
        $price_shipping = (float)($item[$shipping_key] ?? 0);
        
        if ($qty > 0) {
            $stmt_item->execute([
                ':order_id' => $order_id,
                ':product_id' => $item['id'],
                ':product_name' => $item['name'],
                ':quantity' => $qty,
                ':price_china' => $price_chine,
                ':price_shipping' => $price_shipping
            ]);
        }
    }

    // 5.4. Validation de la transaction
    $pdo->commit();

    // --- 6. SUCCÈS ET NETTOYAGE DE LA SESSION ---
    
    unset($_SESSION['finalSelectedItems']);
    unset($_SESSION['orderData']);

    $_SESSION['order_confirmation'] = [
        'success' => true,
        'order_code' => $order_code,
        'total_amount' => $total_amount,
        'order_id' => $order_id
    ];
    
    // Redirection vers une page de confirmation/paiement
    header('Location: payment_recap.php'); // J'ai utilisé 'order_confirmation.php' précédemment
    exit;

} catch (PDOException $e) {
    // --- 7. ÉCHEC ET ROLLBACK ---
    
    $pdo->rollBack();
    error_log("Erreur critique de DB: " . $e->getMessage());
    
    $_SESSION['error_message'] = "Une erreur est survenue lors de l'enregistrement de votre commande.";
    
    // Redirection vers la page du formulaire
    header('Location: new_order.php'); 
    exit;
}
?>