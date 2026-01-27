<?php
// select_articles.php - Page de sélection des articles
// Alignée sur style.6.css et script.4.js

// 1. CONFIGURATION DE LA SESSION
$session_save_path = dirname(__FILE__) . '/_sessions/';
if (!is_dir($session_save_path)) {
    @mkdir($session_save_path, 0777, true);
}
session_save_path($session_save_path);
session_start();

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

// Vérification de la connexion utilisateur
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Chemin vers le dossier des images
define('FALLBACK_IMAGE_PATH', 'uploads/product_images/placeholder.jpg'); 

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// 3. RÉCUPÉRATION DES INFORMATIONS UTILISATEUR
$user_fullname = $_SESSION['fullname'] ?? "Utilisateur";
$current_user_id = $_SESSION['user_id'] ?? 0;

$user_code = "WEB-0000"; 
if ($current_user_id > 0) {
    $stmt = $conn->prepare("SELECT unique_code FROM users WHERE id = ?");
    $stmt->bind_param("i", $current_user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $user_code = $row['unique_code'];
    }
}

// 4. RÉCUPÉRATION DES PRODUITS
$products = [];
$sql_products = "SELECT id, code, name, price_chine, price_shipping_express, quantity, image_url FROM products ORDER BY name ASC";
$result_products = $conn->query($sql_products);

if ($result_products && $result_products->num_rows > 0) {
    while ($row = $result_products->fetch_assoc()) {
        $products[] = $row;
    }
}

// 5. TRAITEMENT DU FORMULAIRE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'save_selection') {
    $quantities = $_POST['quantity'] ?? [];
    $selected_products = [];
    foreach ($quantities as $p_id => $qty) {
        $qty = intval($qty);
        if ($qty > 0) {
            $selected_products[intval($p_id)] = $qty;
        }
    }
    if (!empty($selected_products)) {
        $_SESSION['selected_articles'] = $selected_products;
        header("Location: new_order.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sélection Articles - WeBuy</title>
    <link rel="stylesheet" href="style.6.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <header class="header-container">
        <div class="header-content">
            <div class="logo">
                <img src="images/Photos/Group 5.png" alt="WeBuy Logo">
            </div>

            <div class="user-info-central">
                <div class="user-greeting">Bonjour, <span><?php echo htmlspecialchars($user_fullname); ?></span></div>
                <div class="client-code-badge">
                    <span class="code"><?php echo htmlspecialchars($user_code); ?></span>
                    <span class="label">Votre code client</span>
                </div>
            </div>

            <div class="user-profile">
                <span class="username"><?php echo htmlspecialchars($user_fullname); ?></span>
                
                <a href="settings.php" class="icon-link" title="Paramètres">
                    <i class="fas fa-cog"></i>
                </a>
                
                <a href="logout.php" class="btn-deconnexion">
                    <span>Déconnexion</span>
                </a>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="title-section">
            <a href="new_order.php" class="btn-retour">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
            <h1>Sélectionner les articles</h1>
        </div>

        <form id="selection-form" method="POST" action="">
            <input type="hidden" name="action" value="save_selection">

            <div class="search-bar">
                <input type="text" id="search-input" placeholder="Rechercher un produit (ex: CH-TRI-ENF-001 ou 'vélo enfant')">
                <button type="button" id="search-button">Rechercher</button>
            </div>

            <div class="section-header">
                <h3><i class="fas fa-box-open"></i> Articles disponibles</h3>
            </div>
                
            <div class="products-grid" id="products-grid">
                <?php if (empty($products)): ?>
                    <p class="no-products">Aucun produit disponible.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): 
                        $is_avail = (intval($product['quantity']) > 0);
                        $price_total = floatval($product['price_chine']) + floatval($product['price_shipping_express']);
                        
                        // Puisque l'URL en BDD contient déjà "uploads/product_images/..."
                        $img_path = !empty($product['image_url']) ? trim($product['image_url']) : FALLBACK_IMAGE_PATH;
                    ?>
                    <div class="product-card <?php echo $is_avail ? '' : 'unavailable'; ?>" 
                         data-name="<?php echo strtolower(htmlspecialchars($product['name'])); ?>" 
                         data-code="<?php echo strtolower(htmlspecialchars($product['code'])); ?>">
                        
                        <div class="product-image-container">
                            <img src="<?php echo htmlspecialchars($img_path); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="product-image" 
                                 onerror="this.onerror=null; this.src='<?php echo FALLBACK_IMAGE_PATH; ?>';">
                        
                            <?php if (!$is_avail): ?>
                                <div class="image-overlay">Rupture</div>
                            <?php endif; ?>
                        </div>

                        <div class="product-info">
                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                            <p class="product-code"><?php echo htmlspecialchars($product['code']); ?></p>
                            
                            <div class="price-details">
                                <p>Prix Chine: <?php echo number_format($product['price_chine'], 0, ',', ' '); ?> FCFA</p>
                                <p>Transport: <?php echo number_format($product['price_shipping_express'], 0, ',', ' '); ?> FCFA</p>
                                <p class="total-price">TOTAL: <strong><?php echo number_format($price_total, 0, ',', ' '); ?> FCFA</strong></p>
                            </div>

                            <div class="availability">
                                <?php if ($is_avail): ?>
                                    <span class="available-status"><i class="fas fa-check-circle"></i> Stock: <?php echo $product['quantity']; ?></span>
                                <?php else: ?>
                                    <span class="unavailable-status"><i class="fas fa-times-circle"></i> Indisponible</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="quantity-control">
                            <input type="number" 
                                   name="quantity[<?php echo $product['id']; ?>]" 
                                   class="quantity-input" 
                                   value="0" min="0" 
                                   max="<?php echo $product['quantity']; ?>"
                                   data-price="<?php echo $price_total; ?>"
                                   <?php echo $is_avail ? '' : 'disabled'; ?>>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="summary-footer">
                <div class="summary-info">
                    <p><span id="selected-count">0</span> articles sélectionnés</p>
                    <p>Total estimé: <strong id="estimated-total">0</strong> FCFA</p>
                </div>
                <button type="submit" class="btn-continue" id="submit-btn" disabled>
                    Continuer <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>

    <script src="script.4.js"></script>
</body>
</html>
<?php $conn->close(); ?>