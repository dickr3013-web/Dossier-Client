<?php
/**
 * my-order-list.php - Page avec liste des commandes
 */

// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
} 

// Inclure la connexion DB
require_once __DIR__ . '/../../php/includes/db_connect.php';
require_once __DIR__ . '/../../php/includes/functions.php';

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$unique_code = $_SESSION['unique_code'];

// Récupérer les informations complètes de l'utilisateur
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code, referred_by, wallet, referral_code, can_refer FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    session_destroy();
    header('Location: ../../login.html');
    exit();
}

$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';
$email = $user['email'] ?? '';
$referral_code = $user['referral_code'] ?? '';
$can_refer = $user['can_refer'] ?? 0;
$wallet = $user['wallet'] ?? 0;

// Récupérer le nombre de filleuls si l'utilisateur peut parrainer
$total_filleuls = 0;
$gains_estimés = 0;
if ($can_refer == 1 && !empty($unique_code)) {
    $ref_stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
    $ref_stmt->bind_param("s", $unique_code);
    $ref_stmt->execute();
    $ref_result = $ref_stmt->get_result();
    $ref_data = $ref_result->fetch_assoc();
    $total_filleuls = $ref_data['total'] ?? 0;
    $ref_stmt->close();
    
    // Calculer les gains estimés (500 FCFA par filleul)
    $gains_estimés = $total_filleuls * 500;
}

// Vérifier si la table orders existe
$tableCheck = $conn->query("SHOW TABLES LIKE 'orders'");
$orders = [];
$order_count = 0;

if ($tableCheck && $tableCheck->num_rows > 0) {
    // Récupérer les commandes réelles de l'utilisateur
    $order_stmt = $conn->prepare("
        SELECT 
            o.id,
            o.product_name,
            o.order_code,
            o.quantity,
            DATE_FORMAT(o.order_date, '%d %b. %Y') as order_date,
            o.status,
            o.total_amount,
            o.transport_mode,
            o.delivery_city,
            p.name as product_name_db,
            p.id as product_id
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        WHERE o.user_id = ? 
        AND (o.hidden_for_client = 0 OR o.hidden_for_client IS NULL)
        ORDER BY o.order_date DESC
        LIMIT 10
    ");
    
    $order_stmt->bind_param("i", $user_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $orders = $order_result->fetch_all(MYSQLI_ASSOC);
    $order_stmt->close();
    
    $order_count = count($orders);
    
    // Si l'utilisateur a 0 ou 1 commande, rediriger vers la page sans commandes
    if ($order_count <= 1) {
        header('Location: ../../pages/dashboard/my-account-without-order.php');
        exit();
    }
} else {
    // La table orders n'existe pas, rediriger vers la page sans commandes
    header('Location: ../../pages/dashboard/my-account-without-order.php');
    exit();
}

// Récupérer tous les produits disponibles pour le modal
$products = [];
$products_stmt = $conn->prepare("SELECT id, name, price_chine FROM products WHERE status = 'Actif' ORDER BY name");
$products_stmt->execute();
$products_result = $products_stmt->get_result();
$products = $products_result->fetch_all(MYSQLI_ASSOC);
$products_stmt->close();

// Fonction pour calculer la date d'arrivée estimée
function calculateEstimatedArrival($order_date, $transport_mode) {
    $order_timestamp = strtotime($order_date);
    
    switch($transport_mode) {
        case 'Avion Express':
            $transport_days = 7;
            break;
        case 'Avion Normal':
            $transport_days = 15;
            break;
        case 'Bateau':
            $transport_days = 45;
            break;
        default:
            $transport_days = 15;
    }
    
    $arrival_timestamp = strtotime("+$transport_days days", $order_timestamp);
    return date('d M. Y', $arrival_timestamp);
}

// Fonction pour générer les options du modal
function generateProductOptions($products, $selected_id = null) {
    $html = '<option value="">Sélectionnez un produit</option>';
    foreach ($products as $product) {
        $selected = ($selected_id == $product['id']) ? 'selected' : '';
        $html .= sprintf(
            '<option value="%s" data-price-chine="%s" %s>%s</option>',
            htmlspecialchars($product['id']),
            htmlspecialchars($product['price_chine']),
            $selected,
            htmlspecialchars($product['name'])
        );
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mes Commandes - WeBuy</title>
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#f37021">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WeBuy">
    <link rel="manifest" href="../../manifest.json">
    <link rel="apple-touch-icon" href="../../images/icons/client-192.png">
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/my-order-list.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <a href="../../index.html" class="logo">
            <div class="logo">
                <img src="../../images/Photos/Group 5.png" alt="Logo WeBuy" class="logo-img">
            </div>
        </a>
        <nav class="nav-buttons">
            <a href="../../pages/dashboard/my-account-without-order.php" class="btn-login">Mon Compte</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="welcome-section">
            <h1 style="margin-bottom: 10px;">Bonjour, <?php echo htmlspecialchars($fullname); ?></h1>
            <div class="client-code">
                <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
            </div>
        </div>
        
        <div class="notifications-card">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="margin: 0 0 5px 0;">Activer les notifications</h3>
                    <p style="margin: 0; color: #666;">
                        Recevez vos notifications pour une commande en temps réel
                    </p>
                </div>
                <button id="activate-notifications" class="notification-btn">
                    Activer
                </button>
            </div>
        </div>
        
        <!-- Section parrainage -->
        <?php if ($can_refer == 1): ?>
        <div class="referral-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0; color: #f37021;">
                    <i class="fas fa-wallet"></i> MON COMPTE PARRAINAGE
                </h3>
                <span style="background: #f37021; color: white; padding: 3px 10px; border-radius: 4px; font-size: 0.8rem;">
                    ACTIF
                </span>
            </div>
            
            <div class="referral-stats">
                <div class="stat-box">
                    <span class="stat-value"><?php echo $total_filleuls; ?></span>
                    <span class="stat-label">Filleuls</span>
                </div>
                <div class="stat-box">
                    <span class="stat-value"><?php echo number_format($gains_estimés, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Potentiel</span>
                </div>
                <a href="../../pages/dashboard/wallet-history.php" class="stat-box" style="text-decoration: none;">
                    <span class="stat-value"><?php echo number_format($wallet, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Solde Réel</span>
                </a>
            </div>
            
            <div class="referral-link-box">
                <input type="text" class="referral-input" id="refLink" 
                       value="http://<?php echo $_SERVER['HTTP_HOST']; ?>/register.html?ref=<?php echo $referral_code ? $referral_code : $unique_code; ?>" 
                       readonly>
                <button onclick="copyReferralLink()" class="copy-btn">
                    <i class="fas fa-copy"></i> Copier
                </button>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="orders-header">
            <div>
                <h2>Commandes récentes</h2>
                <p class="order-count">
                    Vous avez <?php echo $order_count; ?> commande(s)
                </p>
            </div>
            <div class="header-buttons">
                <a href="../../php/orders/new-order.php" class="btn-primary">
                    <i class="fas fa-plus"></i> Nouvelle commande
                </a>
                <a href="../../php/orders/order-history.php" class="btn-secondary">
                    <i class="fas fa-list"></i> Historique complet
                </a>
            </div>
        </div>
        
        <?php if ($order_count > 0): ?>
        <div class="orders-table-container">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Code</th>
                        <th>Qté</th>
                        <th>Date commande</th>
                        <th>Arrivée prévue</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $status = $order['status'];
                        $transport_mode = $order['transport_mode'] ?? 'Avion Normal';
                        $status_class = '';
                        
                        switch($status) {
                            case 'Préparation':
                                $status_class = 'status-preparation';
                                break;
                            case 'En transit':
                                $status_class = 'status-transit';
                                break;
                            case 'Livrée':
                                $status_class = 'status-delivered';
                                break;
                            case 'Annulée':
                                $status_class = 'status-cancelled';
                                break;
                            default:
                                $status_class = 'status-preparation';
                        }
                        
                        $arrival_date = calculateEstimatedArrival($order['order_date'], $transport_mode);
                        $can_edit = ($status == 'Préparation' || $status == 'En transit');
                        $can_delete = ($status == 'Préparation' || $status == 'En transit');
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($order['product_name'] ?? 'Produit inconnu'); ?></strong></td>
                        <td><code><?php echo htmlspecialchars($order['order_code'] ?? 'N/A'); ?></code></td>
                        <td><?php echo htmlspecialchars($order['quantity'] ?? 1); ?></td>
                        <td><?php echo htmlspecialchars($order['order_date'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($arrival_date); ?></td>
                        <td>
                            <span class="status-badge <?php echo $status_class; ?>" data-status="<?php echo $status; ?>">
                                <?php echo $status; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons-cell">
                                <a href="../../pages/dashboard/order-details.php?id=<?php echo $order['id']; ?>" class="action-btn-small btn-view" title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                <?php if ($can_edit): ?>
                                <button onclick="openEditModal(<?php echo $order['id']; ?>)" class="action-btn-small btn-edit" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php endif; ?>
                                
                                <?php if ($can_delete): ?>
                                <button onclick="confirmDelete(<?php echo $order['id']; ?>)" class="action-btn-small btn-delete" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php else: ?>
        <div class="empty-orders">
            <i class="fas fa-box-open"></i>
            <h3>Aucune commande</h3>
            <p>Vous n'avez pas encore passé de commande.</p>
            <a href="../../php/orders/new-order.php" class="btn-primary">
                Passer ma première commande
            </a>
        </div>
        <?php endif; ?>
        
        <div class="action-buttons">
            <a href="../../pages/dashboard/account-settings.php" class="btn-secondary">
                <i class="fas fa-cog"></i> Paramètres du compte
            </a>
            <a href="../../pages/dashboard/wallet-history.php" class="btn-secondary">
                <i class="fas fa-history"></i> Historique gains
            </a>
        </div>
    </main>
    
    <!-- Modal de modification -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modifier la commande</h3>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editOrderForm" method="POST">
                    <input type="hidden" id="edit_order_id" name="order_id">
                    <input type="hidden" id="edit_order_code" name="order_code">
                    
                    <div class="form-group">
                        <label for="edit_product">Produit</label>
                        <select id="edit_product" name="product_id" class="form-control" required>
                            <?php echo generateProductOptions($products); ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_quantity">Quantité</label>
                        <input type="number" id="edit_quantity" name="quantity" class="form-control" min="1" max="100" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_code">Code de commande</label>
                        <input type="text" id="edit_code" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_date">Date de commande</label>
                        <input type="text" id="edit_date" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_arrival">Arrivée prévue</label>
                        <input type="text" id="edit_arrival" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Statut</label>
                        <input type="text" id="edit_status" class="form-control" readonly>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">Annuler</button>
                        <button type="submit" class="btn-save">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <footer class="footer-note">
        <p>A propos | FAQ | Comment ça marche | Contact</p>
        <p style="margin-top:5px; font-size: 0.7em;">&copy; 2025 Webuy, Tous droits réservés. Avis et Conformité</p>
    </footer>
    
    <!-- JavaScript Files -->
    <script src="../../js/dashboard/my-order-list.js"></script>
    
    <!-- Service Worker pour PWA -->
    <script>
        // PWA Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').then(registration => {
                    console.log('ServiceWorker registration successful');
                }).catch(err => {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
        
        // Initialiser les variables PHP en JavaScript
        const ORDER_COUNT = <?php echo $order_count; ?>;
    </script>
</body>
</html>
<?php $conn->close(); ?>