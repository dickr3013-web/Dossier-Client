<?php
/**
 * new-order.php - Sélection des produits pour nouvelle commande
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

// Initialiser le panier dans la session SEULEMENT si pas déjà fait
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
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

$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';

// Récupérer les produits
$products = [];
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Vérifier si la table categories existe
$tableCheck = $conn->query("SHOW TABLES LIKE 'categories'");
$categories_table_exists = $tableCheck && $tableCheck->num_rows > 0;

// Requête pour récupérer les produits
if ($categories_table_exists) {
    $query = "SELECT DISTINCT p.*, c.name as category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.status = 'Actif' 
              GROUP BY p.id";
} else {
    $query = "SELECT DISTINCT p.*, '' as category_name 
              FROM products p 
              WHERE p.status = 'Actif' 
              GROUP BY p.id";
}

if (!empty($search)) {
    $query .= " AND (p.name LIKE '%$search%' OR p.code LIKE '%$search%')";
}
if ($category > 0) {
    $query .= " AND p.category_id = $category";
}

$query .= " ORDER BY p.name";
$products_result = $conn->query($query);

if ($products_result && $products_result->num_rows > 0) {
    while ($row = $products_result->fetch_assoc()) {
        $products[] = $row;
    }
    $products_result->free();
} else {
    $products = [];
}

// Récupérer les catégories pour le filtre
$categories = [];
if ($categories_table_exists) {
    $columnCheck = $conn->query("SHOW COLUMNS FROM categories LIKE 'status'");
    $has_status_column = $columnCheck && $columnCheck->num_rows > 0;
    
    if ($has_status_column) {
        $cat_result = $conn->query("SELECT DISTINCT id, name FROM categories WHERE status = 'Actif' ORDER BY name");
    } else {
        $cat_result = $conn->query("SELECT DISTINCT id, name FROM categories ORDER BY name");
    }
    
    if ($cat_result && $cat_result->num_rows > 0) {
        $categories = $cat_result->fetch_all(MYSQLI_ASSOC);
        $cat_result->free();
    }
}

// Traitement des actions du panier via AJAX ou POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Vérifier si c'est une requête AJAX
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        
        switch ($action) {
            case 'add_to_cart':
                if ($product_id > 0 && $quantity > 0) {
                    $check_stmt = $conn->prepare("SELECT id, name, price_chine, image_url FROM products WHERE id = ? AND status = 'Actif'");
                    $check_stmt->bind_param("i", $product_id);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    
                    if ($product = $check_result->fetch_assoc()) {
                        $image_url = $product['image_url'];
                        if ($image_url && !preg_match('/^https?:\/\//', $image_url)) {
                            $image_url = SITE_URL . $image_url;
                        }
                        
                        // Ajouter au panier
                        if (isset($_SESSION['cart'][$product_id])) {
                            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
                        } else {
                            $_SESSION['cart'][$product_id] = [
                                'id' => $product_id,
                                'name' => $product['name'],
                                'price_chine' => $product['price_chine'],
                                'image_url' => $image_url,
                                'quantity' => $quantity
                            ];
                        }
                        
                        if ($is_ajax) {
                            echo json_encode(['success' => true, 'message' => 'Produit ajouté au panier']);
                            exit;
                        } else {
                            $_SESSION['success_message'] = "Produit ajouté au panier avec succès!";
                        }
                    }
                    $check_stmt->close();
                }
                break;
                
            case 'update_cart':
                if ($product_id > 0) {
                    if ($quantity <= 0) {
                        unset($_SESSION['cart'][$product_id]);
                    } elseif (isset($_SESSION['cart'][$product_id])) {
                        $_SESSION['cart'][$product_id]['quantity'] = $quantity;
                    }
                    
                    if ($is_ajax) {
                        echo json_encode(['success' => true, 'message' => 'Panier mis à jour']);
                        exit;
                    }
                }
                break;
                
            case 'remove_from_cart':
                if ($product_id > 0 && isset($_SESSION['cart'][$product_id])) {
                    unset($_SESSION['cart'][$product_id]);
                    
                    if ($is_ajax) {
                        echo json_encode(['success' => true, 'message' => 'Produit retiré du panier']);
                        exit;
                    } else {
                        $_SESSION['success_message'] = "Produit retiré du panier!";
                    }
                }
                break;
                
            case 'clear_cart':
                $_SESSION['cart'] = [];
                
                if ($is_ajax) {
                    echo json_encode(['success' => true, 'message' => 'Panier vidé']);
                    exit;
                }
                break;
        }
    }
    
    // Redirection pour les requêtes non-AJAX
    if (!$is_ajax) {
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Traitement de la suppression via GET (pour compatibilité)
if (isset($_GET['remove_from_cart'])) {
    $product_id = intval($_GET['remove_from_cart']);
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['success_message'] = "Produit retiré du panier!";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Calculer le total du panier
$cart_total = 0;
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (is_array($item) && isset($item['price_chine']) && isset($item['quantity'])) {
            $cart_total += $item['price_chine'] * $item['quantity'];
            $cart_count += $item['quantity'];
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sélection des Produits - WeBuy</title>
    <link rel="stylesheet" href="../../css/dashboard/new-order.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">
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
            <a href="../../pages/dashboard/my-order-list.php" class="btn-login">Mes Commandes</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="welcome-section">
            <div class="welcome-content">
                <div>
                    <h1>Nouvelle commande</h1>
                    <div class="client-code">
                        <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
                    </div>
                </div>
                
                <div class="cart-summary">
                    <a href="#cart" class="cart-link">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                        <span class="cart-total"><?php echo number_format($cart_total, 0, ',', ' '); ?> FCFA</span>
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Panier -->
        <aside id="cart" class="cart-sidebar">
            <div class="cart-header">
                <h3>Mon panier</h3>
                <button class="close-cart" aria-label="Fermer le panier">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="cart-content">
                <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <p>Votre panier est vide</p>
                    <p>Sélectionnez des produits pour commencer</p>
                </div>
                <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($_SESSION['cart'] as $product_id => $item): 
                        if (!is_array($item)) continue;
                        $item_total = $item['price_chine'] * $item['quantity'];
                        $item_image = $item['image_url'] ?? '';
                        if ($item_image && !preg_match('/^https?:\/\//', $item_image)) {
                            $item_image = SITE_URL . $item_image;
                        }
                        if (!$item_image) {
                            $item_image = SITE_URL . FALLBACK_IMAGE;
                        }
                    ?>
                    <div class="cart-item" data-product-id="<?php echo $product_id; ?>">
                        <div class="cart-item-image">
                            <img src="<?php echo htmlspecialchars($item_image); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                 onerror="this.src='<?php echo SITE_URL . FALLBACK_IMAGE; ?>'">
                        </div>
                        
                        <div class="cart-item-details">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p class="cart-item-price">
                                <?php echo number_format($item['price_chine'], 0, ',', ' '); ?> FCFA
                            </p>
                            
                            <div class="cart-item-quantity">
                                <button type="button" class="qty-btn minus" data-action="decrease">-</button>
                                <input type="number" 
                                       value="<?php echo $item['quantity']; ?>" 
                                       min="1" 
                                       class="qty-input"
                                       data-product-id="<?php echo $product_id; ?>">
                                <button type="button" class="qty-btn plus" data-action="increase">+</button>
                            </div>
                        </div>
                        
                        <div class="cart-item-total">
                            <span class="item-total"><?php echo number_format($item_total, 0, ',', ' '); ?> FCFA</span>
                            <button type="button" class="remove-item" data-product-id="<?php echo $product_id; ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-footer">
                    <div class="cart-total-summary">
                        <div class="total-row">
                            <span>Total Chine:</span>
                            <span id="cart-total-price"><?php echo number_format($cart_total, 0, ',', ' '); ?> FCFA</span>
                        </div>
                        <div class="total-row">
                            <span>Transport:</span>
                            <span id="cart-shipping">À calculer</span>
                        </div>
                        <div class="total-row grand-total">
                            <span>Total estimé:</span>
                            <span id="cart-grand-total"><?php echo number_format($cart_total, 0, ',', ' '); ?> FCFA</span>
                        </div>
                    </div>
                    
                    <div class="cart-actions">
                        <a href="../../pages/dashboard/order-summary.php" class="btn-primary">
                            <i class="fas fa-arrow-right"></i> Continuer
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </aside>
        
        <!-- Section de recherche et filtres -->
        <div class="search-section">
            <form method="GET" class="search-form">
                <div class="search-group">
                    <i class="fas fa-search"></i>
                    <input type="text" 
                           name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Rechercher un produit (nom, code, catégorie...)"
                           class="search-input">
                    <button type="submit" class="search-btn">Rechercher</button>
                </div>
                
                <div class="filter-group">
                    <select name="category" class="filter-select" onchange="this.form.submit()">
                        <option value="0">Toutes les catégories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <a href="../../pages/dashboard/new-order.php" class="btn-reset">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Liste des produits -->
        <div class="products-section">
            <div class="section-header">
                <h2>Produits disponibles</h2>
                <span class="product-count"><?php echo count($products); ?> produits</span>
            </div>
            
            <?php if (empty($products)): ?>
            <div class="no-products">
                <i class="fas fa-box-open"></i>
                <h3>Aucun produit trouvé</h3>
                <p>Essayez d'autres termes de recherche</p>
            </div>
            <?php else: ?>
            <div class="products-grid">
                <?php 
                $displayed_products = [];
                foreach ($products as $product): 
                    if (in_array($product['id'], $displayed_products)) {
                        continue;
                    }
                    $displayed_products[] = $product['id'];
                    
                    $product_image = $product['image_url'] ?? '';
                    if ($product_image && !preg_match('/^https?:\/\//', $product_image)) {
                        $product_image = SITE_URL . $product_image;
                    }
                    if (!$product_image) {
                        $product_image = SITE_URL . FALLBACK_IMAGE;
                    }
                    
                    $in_cart = isset($_SESSION['cart'][$product['id']]);
                    $cart_quantity = $in_cart ? $_SESSION['cart'][$product['id']]['quantity'] : 0;
                ?>
                <div class="product-card" data-product-id="<?php echo $product['id']; ?>">
                    <div class="product-image">
                        <a href="<?php echo htmlspecialchars($product_image); ?>" 
                           data-lightbox="product-<?php echo $product['id']; ?>"
                           data-title="<?php echo htmlspecialchars($product['name']); ?>">
                            <img src="<?php echo htmlspecialchars($product_image); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 onerror="this.src='<?php echo SITE_URL . FALLBACK_IMAGE; ?>'">
                            <div class="image-overlay">
                                <i class="fas fa-search-plus"></i>
                            </div>
                        </a>
                    </div>
                    
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                        
                        <?php if ($product['code']): ?>
                        <p class="product-code">Code: <?php echo htmlspecialchars($product['code']); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($product['category_name']): ?>
                        <p class="product-category">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="product-prices">
                            <div class="price-chine">
                                <span>Prix Chine:</span>
                                <strong><?php echo number_format($product['price_chine'], 0, ',', ' '); ?> FCFA</strong>
                            </div>
                            
                            <?php if ($product['price_shipping_express']): ?>
                            <div class="price-transport">
                                <small>Transport Express: <?php echo number_format($product['price_shipping_express'], 0, ',', ' '); ?> FCFA</small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-actions">
                            <div class="quantity-selector">
                                <button type="button" class="qty-btn minus" data-product-id="<?php echo $product['id']; ?>">-</button>
                                <input type="number" 
                                       value="1" 
                                       min="1" 
                                       class="qty-input product-qty"
                                       data-product-id="<?php echo $product['id']; ?>"
                                       id="qty-<?php echo $product['id']; ?>">
                                <button type="button" class="qty-btn plus" data-product-id="<?php echo $product['id']; ?>">+</button>
                            </div>
                            
                            <button type="button" class="btn-add-to-cart <?php echo $in_cart ? 'in-cart' : ''; ?>" 
                                    data-product-id="<?php echo $product['id']; ?>"
                                    data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-product-price="<?php echo $product['price_chine']; ?>"
                                    data-product-image="<?php echo htmlspecialchars($product_image); ?>">
                                <?php if ($in_cart): ?>
                                <i class="fas fa-check"></i> Déjà <?php echo $cart_quantity; ?> au panier
                                <?php else: ?>
                                <i class="fas fa-cart-plus"></i> Ajouter
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Overlay pour mobile -->
        <div class="cart-overlay"></div>
    </main>
    
    <footer class="footer-note">
        <div class="footer-links">
            <a href="#">A propos</a>
            <a href="#">FAQ</a>
            <a href="#">Comment ça marche</a>
            <a href="#">Contact</a>
        </div>
        <p class="copyright">
            &copy; 2025 Webuy, Tous droits réservés. Avis et Conformité
        </p>
    </footer>
    
    <!-- Modal de confirmation -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 id="modal-title">Produit ajouté!</h3>
            <p id="modal-message">Le produit a été ajouté à votre panier.</p>
            <button class="btn-primary close-modal">Continuer mes achats</button>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
    <script src="../../js/dashboard/new-order.js"></script>
    
    <script>
        // Initialiser lightbox
        lightbox.option({
            'resizeDuration': 200,
            'wrapAround': true,
            'albumLabel': 'Image %1 / %2'
        });
        
        // Fonction pour afficher le modal
        function showModal(title, message) {
            const modal = document.getElementById('successModal');
            if (modal) {
                document.getElementById('modal-title').textContent = title;
                document.getElementById('modal-message').textContent = message;
                modal.style.display = 'flex';
                
                setTimeout(() => {
                    if (modal.style.display === 'flex') {
                        modal.style.display = 'none';
                    }
                }, 3000);
            }
        }
        
        // Fermer le modal
        document.querySelector('.close-modal')?.addEventListener('click', function() {
            document.getElementById('successModal').style.display = 'none';
        });
        
        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('successModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
        
        <?php if (isset($_SESSION['success_message'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showModal('Succès', '<?php echo addslashes($_SESSION['success_message']); ?>');
            <?php unset($_SESSION['success_message']); ?>
        });
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showModal('Erreur', '<?php echo addslashes($_SESSION['error_message']); ?>');
            <?php unset($_SESSION['error_message']); ?>
        });
        <?php endif; ?>
    </script>
</body>
</html>