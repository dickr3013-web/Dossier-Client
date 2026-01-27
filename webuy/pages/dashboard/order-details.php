<?php
/**
 * order-details.php - Détails d'une commande spécifique
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

require_once __DIR__ . '/../../php/includes/db_connect.php';
require_once __DIR__ . '/../../php/includes/functions.php';

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$unique_code = $_SESSION['unique_code'];

// Récupérer l'ID de la commande depuis l'URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    $_SESSION['error'] = 'ID de commande invalide';
    header('Location: my-order-list.php');
    exit();
}

// Récupérer les informations de l'utilisateur
$user_stmt = $conn->prepare("SELECT phone, city, email, wallet, referral_code, can_refer FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

if (!$user) {
    session_destroy();
    header('Location: ../../login.html');
    exit();
}

$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';
$email = $user['email'] ?? '';
$wallet = $user['wallet'] ?? 0;
$referral_code = $user['referral_code'] ?? '';
$can_refer = $user['can_refer'] ?? 0;

// Récupérer les détails de la commande
$order_stmt = $conn->prepare("
    SELECT 
        o.*,
        DATE_FORMAT(o.order_date, '%d %b. %Y à %H:%i') as order_date_formatted,
        DATE_FORMAT(DATE_ADD(o.order_date, INTERVAL 
            CASE o.transport_mode 
                WHEN 'Avion Express' THEN 7
                WHEN 'Avion Normal' THEN 15
                WHEN 'Bateau' THEN 45
                ELSE 15
            END DAY), '%d %b. %Y') as estimated_arrival
    FROM orders o
    WHERE o.id = ? AND o.user_id = ?
    AND (o.hidden_for_client = 0 OR o.hidden_for_client IS NULL)
");

$order_stmt->bind_param("ii", $order_id, $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();
$order_stmt->close();

if (!$order) {
    $_SESSION['error'] = 'Commande non trouvée ou non autorisée';
    header('Location: my-order-list.php');
    exit();
}

// Récupérer les items de la commande (si la table order_items existe)
$order_items = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'order_items'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $items_stmt = $conn->prepare("
        SELECT 
            oi.product_id,
            oi.product_name,
            oi.quantity,
            oi.price_china_at_order,
            oi.price_shipping_at_order,
            (oi.price_china_at_order + oi.price_shipping_at_order) as unit_total
        FROM order_items oi
        WHERE oi.order_id = ?
    ");
    $items_stmt->bind_param("i", $order_id);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    $order_items = $items_result->fetch_all(MYSQLI_ASSOC);
    $items_stmt->close();
}

// Calculer les détails des prix
$transport_mode = $order['transport_mode'] ?? 'Avion Normal';
$china_price = 0;
$shipping_price = 0;
$customs_price = 0;

if (!empty($order_items)) {
    foreach ($order_items as $item) {
        $china_price += $item['price_china_at_order'] * $item['quantity'];
        $shipping_price += $item['price_shipping_at_order'] * $item['quantity'];
    }
} else {
    // Si pas d'items, utiliser le total_amount
    switch($transport_mode) {
        case 'Avion Express':
            $china_price = $order['total_amount'] * 0.65;
            $shipping_price = $order['total_amount'] * 0.25;
            $customs_price = $order['total_amount'] * 0.10;
            break;
        case 'Avion Normal':
            $china_price = $order['total_amount'] * 0.70;
            $shipping_price = $order['total_amount'] * 0.20;
            $customs_price = $order['total_amount'] * 0.10;
            break;
        case 'Bateau':
            $china_price = $order['total_amount'] * 0.75;
            $shipping_price = $order['total_amount'] * 0.15;
            $customs_price = $order['total_amount'] * 0.10;
            break;
        default:
            $china_price = $order['total_amount'] * 0.70;
            $shipping_price = $order['total_amount'] * 0.20;
            $customs_price = $order['total_amount'] * 0.10;
    }
}

$china_price = round($china_price);
$shipping_price = round($shipping_price);
$customs_price = round($customs_price);
$total_amount = $order['total_amount'] ?? 0;

// Déterminer la classe CSS du statut
$status = $order['status'];
switch($status) {
    case 'Préparation':
        $status_class = 'status-preparation';
        $status_icon = 'fas fa-box';
        break;
    case 'En transit':
        $status_class = 'status-transit';
        $status_icon = 'fas fa-shipping-fast';
        break;
    case 'Livrée':
        $status_class = 'status-delivered';
        $status_icon = 'fas fa-check-circle';
        break;
    case 'Annulée':
        $status_class = 'status-cancelled';
        $status_icon = 'fas fa-times-circle';
        break;
    default:
        $status_class = 'status-preparation';
        $status_icon = 'fas fa-box';
}

// PWA Meta
$pwa_meta = '
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#f37021">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="../../images/icons/client-192.png">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WeBuy">
';

// Messages flash
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Commande - WeBuy</title>
    
    <!-- PWA Meta Tags -->
    <?php echo $pwa_meta; ?>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/order-details.css">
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
            <a href="my-order-list.php" class="btn-login">Mes Commandes</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="welcome-section">
            <h1>Bonjour, <?php echo htmlspecialchars($fullname); ?></h1>
            <div class="client-code">
                <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
            </div>
        </div>
        
        <?php if ($success_message): ?>
        <div class="message-box message-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($success_message); ?></span>
            <button class="message-close" onclick="this.parentElement.style.display='none'">&times;</button>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="message-box message-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error_message); ?></span>
            <button class="message-close" onclick="this.parentElement.style.display='none'">&times;</button>
        </div>
        <?php endif; ?>
        
        <div class="order-details-card">
            <div class="order-header">
                <div class="order-title-section">
                    <h2>Détails de la commande</h2>
                    <div class="order-code">
                        <?php echo htmlspecialchars($order['order_code'] ?? 'N/A'); ?>
                    </div>
                </div>
                <div class="status-section">
                    <span class="status-badge <?php echo $status_class; ?>">
                        <i class="<?php echo $status_icon; ?>"></i>
                        <?php echo htmlspecialchars($status); ?>
                    </span>
                </div>
            </div>
            
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Produit</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['product_name'] ?? 'Produit non spécifié'); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Quantité</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['quantity'] ?? 1); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Date de commande</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['order_date_formatted'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Arrivée prévue</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['estimated_arrival'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Mode de transport</div>
                    <div class="info-value"><?php echo htmlspecialchars($transport_mode); ?></div>
                </div>
                
                <div class="info-item">
                    <div class="info-label">Ville de livraison</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['delivery_city'] ?? 'Non spécifiée'); ?></div>
                </div>
            </div>
            
            <!-- Adresse de livraison -->
            <?php if (!empty($order['delivery_address'])): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Adresse de livraison</span>
                </div>
                <div class="section-content">
                    <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Notes -->
            <?php if (!empty($order['notes'])): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="fas fa-sticky-note"></i>
                    <span>Notes</span>
                </div>
                <div class="section-content">
                    <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Table des items (si disponible) -->
            <?php if (!empty($order_items)): ?>
            <div class="section-card">
                <div class="section-title">
                    <i class="fas fa-boxes"></i>
                    <span>Articles commandés</span>
                </div>
                <div class="table-responsive">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Quantité</th>
                                <th>Prix Chine</th>
                                <th>Transport</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td data-label="Produit"><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td data-label="Quantité"><?php echo htmlspecialchars($item['quantity']); ?></td>
                                <td data-label="Prix Chine"><?php echo number_format($item['price_china_at_order'], 0, ',', ' '); ?> FCFA</td>
                                <td data-label="Transport"><?php echo number_format($item['price_shipping_at_order'], 0, ',', ' '); ?> FCFA</td>
                                <td data-label="Total"><strong><?php echo number_format($item['unit_total'] * $item['quantity'], 0, ',', ' '); ?> FCFA</strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Résumé des prix -->
            <div class="section-card price-summary">
                <div class="section-title">
                    <i class="fas fa-receipt"></i>
                    <span>Résumé des prix</span>
                </div>
                <div class="price-breakdown">
                    <div class="price-row">
                        <span class="price-label">Prix Chine + Douane :</span>
                        <span class="price-value"><?php echo number_format($china_price, 0, ',', ' '); ?> FCFA</span>
                    </div>
                    <div class="price-row">
                        <span class="price-label">Transport & Assurance :</span>
                        <span class="price-value"><?php echo number_format($shipping_price, 0, ',', ' '); ?> FCFA</span>
                    </div>
                    <div class="price-row">
                        <span class="price-label">Transporteur : <?php echo htmlspecialchars($transport_mode); ?></span>
                        <span class="price-value"><?php echo number_format($customs_price, 0, ',', ' '); ?> FCFA</span>
                    </div>
                    <div class="price-row total-row">
                        <span class="price-label">Total global :</span>
                        <span class="price-value"><?php echo number_format($total_amount, 0, ',', ' '); ?> FCFA</span>
                    </div>
                </div>
            </div>
            
            <div class="action-buttons">
                <a href="../../pages/dashboard/my-order-list.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour aux commandes
                </a>
                
                <?php if ($status == 'Préparation' || $status == 'En transit'): ?>
                <a href="../../php/orders/update-order.php?id=<?php echo $order_id; ?>" class="btn-primary">
                    <i class="fas fa-edit"></i> Modifier la commande
                </a>
                <?php endif; ?>
                
                <?php if ($status == 'Préparation'): ?>
                <button type="button" class="btn-danger" onclick="confirmOrderCancellation(<?php echo $order_id; ?>)">
                    <i class="fas fa-times"></i> Annuler la commande
                </button>
                <?php endif; ?>
                
                <a href="javascript:window.print()" class="btn-info">
                    <i class="fas fa-print"></i> Imprimer
                </a>
            </div>
        </div>
        
        <!-- Timeline de la commande -->
        <div class="section-card">
            <div class="section-title">
                <i class="fas fa-history"></i>
                <span>Historique de la commande</span>
            </div>
            <div class="timeline">
                <?php
                $steps = [
                    ['icon' => 'fa-shopping-cart', 'label' => 'Commande passée', 'date' => $order['order_date_formatted'], 'active' => true],
                    ['icon' => 'fa-box', 'label' => 'En préparation', 'date' => $status == 'Préparation' ? 'En cours' : ($status == 'En transit' || $status == 'Livrée' ? 'Terminée' : 'À venir'), 'active' => in_array($status, ['Préparation', 'En transit', 'Livrée'])],
                    ['icon' => 'fa-shipping-fast', 'label' => 'En transit', 'date' => $status == 'En transit' ? 'En cours' : ($status == 'Livrée' ? 'Terminée' : 'À venir'), 'active' => in_array($status, ['En transit', 'Livrée'])],
                    ['icon' => 'fa-check-circle', 'label' => 'Livrée', 'date' => $status == 'Livrée' ? 'Terminée' : 'À venir', 'active' => $status == 'Livrée'],
                ];
                
                foreach ($steps as $step):
                ?>
                <div class="timeline-step <?php echo $step['active'] ? 'active' : ''; ?>">
                    <div class="timeline-icon">
                        <i class="fas <?php echo $step['icon']; ?>"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title"><?php echo $step['label']; ?></div>
                        <div class="timeline-date"><?php echo $step['date']; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Informations supplémentaires -->
        <div class="additional-info">
            <div class="info-card">
                <i class="fas fa-headset"></i>
                <div class="info-content">
                    <h4>Besoin d'aide ?</h4>
                    <p>Contactez notre service client pour toute question concernant cette commande.</p>
                    <a href="../../contact.html" class="info-link">Contacter le support</a>
                </div>
            </div>
            <div class="info-card">
                <i class="fas fa-question-circle"></i>
                <div class="info-content">
                    <h4>Questions fréquentes</h4>
                    <p>Consultez notre FAQ pour trouver rapidement des réponses.</p>
                    <a href="../../faq.html" class="info-link">Voir la FAQ</a>
                </div>
            </div>
        </div>
    </main>
    
    <footer class="footer-note">
        <div class="footer-links">
            <a href="../../about.html">A propos</a>
            <a href="../../faq.html">FAQ</a>
            <a href="../../how-it-works.html">Comment ça marche</a>
            <a href="../../contact.html">Contact</a>
        </div>
        <p class="footer-copyright">
            &copy; <?php echo date('Y'); ?> Webuy, Tous droits réservés
        </p>
    </footer>
    
    <!-- Confirmation modal pour annulation -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Annuler la commande</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir annuler cette commande ? Cette action est irréversible.</p>
                <div class="modal-actions">
                    <button class="btn-secondary" onclick="closeModal()">Non, garder la commande</button>
                    <button class="btn-danger" onclick="cancelOrder()">Oui, annuler la commande</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="../../js/dashboard/order-details.js"></script>
    
    <!-- Service Worker pour PWA -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('../../sw.js').then(registration => {
                    console.log('ServiceWorker enregistré avec succès');
                }).catch(err => {
                    console.log('Échec de l\'enregistrement du ServiceWorker: ', err);
                });
            });
        }
        
        // Variables globales pour le modal d'annulation
        let currentOrderId = null;
    </script>
</body>
</html>
<?php $conn->close(); ?>