<?php
// new_order.php (Version Corrigée - Correction de l'encodage pour l'ENUM)

// =========================================================================
// 1. DÉMARRAGE ET CONFIGURATION DE LA SESSION (CRITIQUE)
// =========================================================================
$session_save_path = dirname(__FILE__) . '/_sessions/';
if (!is_dir($session_save_path)) {
    @mkdir($session_save_path, 0777, true);
}
session_save_path($session_save_path);

session_start();
// Vérifier la connexion utilisateur au début
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// =========================================================================
// Configuration PHP et Connexion à la Base de Données (DB)
// =========================================================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    error_log("Erreur de connexion à la base de données: " . $conn->connect_error);
    die("Erreur de connexion à la base de données.");
}

// 💥 CORRECTION CRITIQUE AJOUTÉE ICI : Définir le jeu de caractères de la connexion
if (!$conn->set_charset("utf8mb4")) {
    error_log("Erreur lors du chargement de utf8mb4: " . $conn->error);
    // Le script peut continuer, mais il faut être conscient de l'erreur d'encodage potentielle.
}


// 2. Initialisation des variables pour l'affichage du formulaire et les notices PHP
$transport_mode = 'Avion Express';
$delivery_city = '';
$delivery_address = '';
$notes = ''; 
$message = '';
$success = false;

// 3. Récupérer les données client de la session
$client_fullname = $_SESSION['fullname'] ?? "Client";
$current_user_id = $_SESSION['user_id'] ?? 0;
$current_client_email = $_SESSION['email'] ?? 'inconnu@exemple.com';

// --- 4. Récupération des Articles Sélectionnés (Depuis la Session) ---
$selected_products_data = $_SESSION['selected_articles'] ?? []; 

$articles_selectionnes = []; 
$total_articles_count = 0;
$initial_total_amount = 0; 

if (!empty($selected_products_data)) {
    $safe_product_ids = array_map('intval', array_keys($selected_products_data));
    $product_ids_string = implode(',', array_filter($safe_product_ids)); 

    if (!empty($product_ids_string)) {
        $sql_products = "SELECT id, code, name, price_chine, price_shipping_express, price_shipping_normal, price_shipping_boat FROM products WHERE id IN ($product_ids_string)";
        $result_products = $conn->query($sql_products);
        
        if ($result_products) {
            while ($row = $result_products->fetch_assoc()) {
                $product_id = $row['id'];
                $quantity = intval($selected_products_data[$product_id]);
                
                if ($quantity <= 0) continue; 
                
                $total_articles_count += $quantity;

                $row['quantity'] = $quantity; 
                
                $price_shipping_initial = floatval($row['price_shipping_express'] ?? 0);
                $total_unit_initial = (floatval($row['price_chine']) + $price_shipping_initial);
                $row['total_initial'] = $total_unit_initial * $quantity;
                
                $articles_selectionnes[] = $row;
                
                $initial_total_amount += $row['total_initial'];
            }
        }
    }
}


// =========================================================================
// A. TRAITEMENT DU FORMULAIRE DE COMMANDE (Soumission POST)
// =========================================================================

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'confirmer_commande') {
    
    // 1. Assainissement et récupération des entrées (MAINTENIR LES VALEURS EN CAS D'ÉCHEC)
    $delivery_city = $conn->real_escape_string($_POST['ville'] ?? '');
    $delivery_address = $conn->real_escape_string($_POST['adresse_livraison'] ?? '');
    $notes = $conn->real_escape_string($_POST['notes_speciales'] ?? ''); 
    $transport_mode = $conn->real_escape_string($_POST['transport_mode'] ?? 'Avion Express'); 
    
    $articles_json = $_POST['articles_selectionnes'] ?? '[]'; 
    
    $articles_items = json_decode($articles_json, true);
    
    if (empty($articles_items) || !is_array($articles_items) || !in_array($transport_mode, ['Avion Express', 'Avion Normal', 'Bateau'])) {
        $message = "Erreur: Les données d'articles reçues sont incomplètes ou invalides (Mode: " . htmlspecialchars($transport_mode) . ").";
    } else {
        
        $total_amount = 0.00; 
        $order_details_to_insert = [];

        $is_valid_order = true;
        
        $product_ids_to_check = [];
        foreach ($articles_items as $item) {
            if (isset($item['id']) && intval($item['id']) > 0 && intval($item['quantity'] ?? 0) > 0) {
                $product_ids_to_check[] = intval($item['id']);
            }
        }

        $product_ids_string = implode(',', array_filter($product_ids_to_check));
        
        if (empty($product_ids_string)) {
            $is_valid_order = false;
            $message = "Erreur: Les données d'articles reçues sont incomplètes ou invalides. Aucun article avec un ID valide et une quantité > 0 n'a été trouvé.";
        } else {
            $sql_all_prices = "SELECT id, name, price_chine, price_shipping_express, price_shipping_normal, price_shipping_boat FROM products WHERE id IN ($product_ids_string)";
            $result_all_prices = $conn->query($sql_all_prices);
            $server_prices = [];
            if ($result_all_prices) {
                while ($row = $result_all_prices->fetch_assoc()) {
                    $server_prices[$row['id']] = $row;
                }
            }
            
            foreach ($articles_items as $item) {
                $product_id = intval($item['id'] ?? 0);
                $quantity = intval($item['quantity'] ?? 0);
                
                if ($quantity <= 0 || $product_id <= 0) continue; 

                if (isset($server_prices[$product_id])) {
                    $row = $server_prices[$product_id];
                    $price_chine = floatval($row['price_chine'] ?? 0);
                    $product_name = $row['name'];

                    $price_shipping_at_order = 0.00;
                    switch ($transport_mode) {
                        case 'Avion Express':
                            $price_shipping_at_order = floatval($row['price_shipping_express'] ?? 0);
                            break;
                        case 'Avion Normal':
                            $price_shipping_at_order = floatval($row['price_shipping_normal'] ?? 0);
                            break;
                        case 'Bateau':
                            $price_shipping_at_order = floatval($row['price_shipping_boat'] ?? 0);
                            break;
                    }
                    
                    $total_price_unit = $price_chine + $price_shipping_at_order;
                    $total_amount += ($total_price_unit * $quantity);
                    
                    $order_details_to_insert[] = [
                        'product_id' => $product_id,
                        'product_name' => $product_name,
                        'quantity' => $quantity,
                        'price_chine' => $price_chine, 
                        'price_shipping' => $price_shipping_at_order
                    ];
                } else {
                    $is_valid_order = false;
                    $message = "Erreur de validation: L'article ID $product_id n'a pas été trouvé dans la base de données. Processus arrêté.";
                    break;
                }
            } 
        } 
        

        if (!$is_valid_order || empty($order_details_to_insert)) {
            if (empty($message)) {
                $message = "Erreur: Aucun article valide à commander. (Après recalcul du serveur).";
            }
        } else {
            // 2. Enregistrement de la commande (Transaction sécurisée)
            $order_code = 'WEB-' . time(); 
            $created_by = $client_fullname;
            $current_client_email_safe = $current_client_email;
            $current_user_id_safe = intval($current_user_id);
            // La variable $order_status contient 'Préparation' avec un accent.
            $order_status = 'Préparation'; 
            $is_admin_created = 0; 

            // Assurez-vous que les variables de chaîne sont bien définies
            $notes = $notes ?? ""; 
            $delivery_city = $delivery_city ?? "";
            $delivery_address = $delivery_address ?? "";

            // --- DEBUT DE LA TRANSACTION ---
            $conn->begin_transaction();

            try {
                // A. Insertion dans la table `orders` (ENTÊTE)
                
                // On utilise les détails du premier article pour la ligne de commande principale
                $first_item = $order_details_to_insert[0]; 
                $p_product_id = intval($first_item['product_id']);
                $p_product_name = $first_item['product_name'];
                $p_quantity = intval($first_item['quantity']);

                $sql_order = "INSERT INTO orders (user_id, client_email, product_id, product_name, quantity, order_code, total_amount, status, transport_mode, delivery_city, delivery_address, notes, created_by_admin, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_order = $conn->prepare($sql_order);

                if ($stmt_order === FALSE) {
                    throw new Exception("Erreur de préparation SQL (commande principale): " . $conn->error);
                }

                // Chaîne de types: i, s, i, s, i, s, d, s, s, s, s, s, i, s (14 paramètres)
                $stmt_order->bind_param("isisisdsssssis", 
                    $current_user_id_safe,          // i
                    $current_client_email_safe,     // s
                    $p_product_id,                  // i
                    $p_product_name,                // s
                    $p_quantity,                    // i
                    $order_code,                    // s
                    $total_amount,                  // d
                    $order_status,                  // s <-- C'est cette chaîne avec accent qui était tronquée
                    $transport_mode,                // s
                    $delivery_city,                 // s
                    $delivery_address,              // s
                    $notes,                         // s
                    $is_admin_created,              // i
                    $created_by                     // s
                );
                
                if (!$stmt_order->execute()) {
                    throw new Exception("Échec de l'insertion de la COMMANDE PRINCIPALE : " . $stmt_order->error);
                }
                
                $order_id = $conn->insert_id;
                $stmt_order->close();
                
                if ($order_id <= 0) {
                    throw new Exception("La commande principale a réussi, mais l'ID généré est invalide: $order_id.");
                }
                
                // B. Insertion dans la table `order_items` (DÉTAILS)
                $sql_order_items = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price_china_at_order, price_shipping_at_order) VALUES (?, ?, ?, ?, ?, ?)";
                                                            
                $stmt_details = $conn->prepare($sql_order_items);
                
                if ($stmt_details === FALSE) {
                    throw new Exception("Erreur de préparation SQL (détails commande): " . $conn->error);
                }
                
                foreach ($order_details_to_insert as $detail) {
                    
                    $p_product_id = intval($detail['product_id']);
                    if ($p_product_id === 0) {
                        throw new Exception("Erreur critique: product_id = 0 trouvé dans les données à insérer.");
                    }
                    
                    $p_order_id = intval($order_id); 
                    $p_product_name = $detail['product_name'];
                    $p_quantity = intval($detail['quantity']);
                    $p_price_chine = floatval($detail['price_chine']);
                    $p_price_shipping = floatval($detail['price_shipping']);

                    // Chaîne de types: iisidd
                    $stmt_details->bind_param("iisidd", 
                        $p_order_id,    
                        $p_product_id,      
                        $p_product_name,    
                        $p_quantity,        
                        $p_price_chine,     
                        $p_price_shipping   
                    );
                    
                    if (!$stmt_details->execute()) {
                         throw new Exception("Échec de l'insertion des DETAILS de l'article ID $p_product_id : " . $stmt_details->error);
                    }
                }
                $stmt_details->close();

                // 3. Valider la transaction
                $conn->commit();
                
                // 4. EFFACER LA SÉLECTION DE LA SESSION ET REDIRIGER
                unset($_SESSION['selected_articles']);
                
                $_SESSION['flash_message'] = [
                    'type' => 'success',
                    'text' => "Succès! Votre commande N° **$order_code** a été enregistrée. Total: " . number_format($total_amount, 0, ',', ' ') . " FCFA.",
                ];

                header('Location: my-account-without-order.php');
                exit; 

            } catch (Exception $e) {
                // --- FIN DE LA TRANSACTION (ROLLBACK) ---
                $conn->rollback();
                $message = "Erreur lors de l'enregistrement de la commande: " . $e->getMessage();
                error_log("Order transaction failed for user $current_user_id: " . $e->getMessage());
            }
        }
    }
}


// ... (le reste du code HTML reste inchangé) ...
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Commande - WeBuy</title>
    <link rel="stylesheet" href="style.4.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

<div class="initial-data-php" 
    data-articles='<?php echo htmlspecialchars(json_encode($articles_selectionnes), ENT_QUOTES, 'UTF-8'); ?>' 
    style="display:none;">
</div>

<div class="header-container">
    <div class="header-content">
        <div class="logo">
            <img src="images/Photos/Group 5.png" alt="WeBuy Logo">
        </div>
        
        <div class="user-profile">
            <span class="username"><?php echo htmlspecialchars($client_fullname); ?></span>
            <a href="settings.php" class="icon-link" title="Paramètres">
                <i class="fas fa-cog"></i>
            </a>
            <a href="logout.php" class="btn-deconnexion" title="Déconnexion">
                Déconnexion
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</div>

<div class="container">
    <div class="title-section">
        <a href="my-account-without-order.php" class="btn-retour"><i class="fas fa-arrow-left"></i> Retour</a>
        <h1>Nouvelle commande</h1>
        <p>Sélectionnez vos articles et configurez votre commande</p>
    </div>

    <?php if (isset($message) && !empty($message)): ?>
        <div class="message-box <?php echo $success ? 'message-success' : 'message-error'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form id="order-form" method="POST" action="new_order.php">
        <input type="hidden" name="action" value="confirmer_commande">
        <input type="hidden" id="transport_mode_input" name="transport_mode" value="<?php echo htmlspecialchars($transport_mode); ?>"> 
        <input type="hidden" id="articles_selectionnes_input" name="articles_selectionnes" value='<?php 
            echo htmlspecialchars(json_encode($articles_selectionnes), ENT_QUOTES, 'UTF-8');
        ?>'> 
        
        <div class="section transport-section">
            <h3 class="section-title"><i class="fas fa-truck-moving"></i> Comment souhaitez-vous recevoir vos produits ?</h3>
            <div class="transport-options">
                <button type="button" class="btn-transport <?php echo ($transport_mode == 'Avion Express') ? 'selected' : ''; ?>" data-mode="Avion Express" data-delivery-time="3 - 5 Jours">Avion Express</button>
                <button type="button" class="btn-transport <?php echo ($transport_mode == 'Avion Normal') ? 'selected' : ''; ?>" data-mode="Avion Normal" data-delivery-time="15 - 20 Jours">Avion Normal</button>
                <button type="button" class="btn-transport <?php echo ($transport_mode == 'Bateau') ? 'selected' : ''; ?>" data-mode="Bateau" data-delivery-time="45 - 50 Jours">Bateau</button>
            </div>
            <p class="delivery-time-display">Délai estimé: <span>3 - 5 Jours</span></p>
        </div>

        <div class="section articles-section">
            <div class="section-header">
                <h3 class="section-title"><i class="fas fa-box-open"></i> Articles sélectionnés (<span id="articles-count-display"><?php echo $total_articles_count; ?></span> articles)</h3>
                <a href="select_articles.php" class="btn-select-articles">Modifier les articles</a>
            </div>

            <div id="articles-list">
                <?php if (empty($articles_selectionnes)): ?>
                    <div class="no-articles">Vous n'avez sélectionné aucun article. Veuillez en choisir un.</div>
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            document.querySelector('.btn-submit-order').disabled = true;
                        });
                    </script>
                <?php else: ?>
                     <div class="no-articles" style="display:none;">Chargement des articles...</div>
                <?php endif; ?>
            </div>

            <div class="summary-footer">
                <p>TOTAL COMMANDE: <strong id="total-amount-display"><?php echo number_format($initial_total_amount, 0, ',', ' '); ?> FCFA</strong></p>
            </div>
        </div>

        <div class="section delivery-section">
            <h3 class="section-title"><i class="fas fa-map-marker-alt"></i> Informations de livraison</h3>
            <div class="input-grid">
                <input type="text" name="nom_complet" placeholder="Nom complet" value="<?php echo htmlspecialchars($client_fullname); ?>" required> 
                <input type="text" name="ville" placeholder="Ville" value="<?php echo htmlspecialchars($delivery_city); ?>" required>
                <input type="text" name="adresse_livraison" placeholder="Adresse de livraison" value="<?php echo htmlspecialchars($delivery_address); ?>" required>
                <textarea name="notes_speciales" placeholder="Notes spéciales (Optionnel)"><?php echo htmlspecialchars($notes); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="button" class="btn-cancel" onclick="window.location.href='my-account-without-order.php'">Annuler</button>
            <button type="submit" class="btn-submit btn-submit-order" <?php echo empty($articles_selectionnes) ? 'disabled' : ''; ?>>Confirmer la commande</button>
        </div>
    </form>
</div>

<script src="script.2.js"></script> 
</body>
</html>
<?php 
if ($conn) {
    $conn->close(); 
}
?>