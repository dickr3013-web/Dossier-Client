<?php
/**
 * my-account-without-order.php - Tableau de bord pour utilisateurs avec 0 ou 1 commande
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
$email = $_SESSION['email'];
$unique_code = $_SESSION['unique_code'];

// Récupérer les informations complètes de l'utilisateur
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code, referred_by, wallet FROM users WHERE id = ?");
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
$referral_code = $user['referred_by'] ?? '';
$wallet = $user['wallet'] ?? 0;

// Vérifier si la table orders existe
$tableCheck = $conn->query("SHOW TABLES LIKE 'orders'");
$orders = [];
$order_count = 0;

if ($tableCheck && $tableCheck->num_rows > 0) {
    // Récupérer les commandes de l'utilisateur
    $order_stmt = $conn->prepare("
        SELECT 
            id,
            product_name,
            order_code,
            quantity,
            status,
            DATE_FORMAT(order_date, '%d %b. %Y') as formatted_date
        FROM orders 
        WHERE user_id = ? 
        AND (hidden_for_client = 0 OR hidden_for_client IS NULL)
        ORDER BY order_date DESC
        LIMIT 1
    ");
    
    $order_stmt->bind_param("i", $user_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    $orders = $order_result->fetch_all(MYSQLI_ASSOC);
    $order_stmt->close();
    
    $order_count = count($orders);
    
    // Si l'utilisateur a plus d'une commande, rediriger vers la page avec liste
    if ($order_count > 1) {
        header('Location: ../../pages/dashboard/my-order-list.php');
        exit();
    }
}

// Récupérer le nombre de filleuls si l'utilisateur a un code de parrainage
$total_filleuls = 0;
if (!empty($unique_code)) {
    $ref_stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
    $ref_stmt->bind_param("s", $unique_code);
    $ref_stmt->execute();
    $ref_result = $ref_stmt->get_result();
    $ref_data = $ref_result->fetch_assoc();
    $total_filleuls = $ref_data['total'] ?? 0;
    $ref_stmt->close();
}

// Calculer les gains estimés
$gains_estimés = $total_filleuls * 500; // 500 FCFA par filleul

// PWA Meta
$pwa_meta = '
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#f37021">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="../../images/icons/client-192.png">
';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - WeBuy</title>
    
    <!-- PWA Meta Tags -->
    <?php echo $pwa_meta; ?>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/my-account-without-order.css">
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

    <main class="dashboard-content">
        <div class="client-code-header">
            <h1>Bonjour, <?php echo htmlspecialchars($fullname); ?></h1>
            <div class="client-code-box">
                <?php echo htmlspecialchars($unique_code); ?>
            </div>
            <p class="client-code-label">Votre code client</p>
        </div>

        <div class="notifications-section">
            <div class="notifications-header">
                <div class="notifications-info">
                    <h3>Activer les notifications</h3>
                    <p>Recevez vos notifications pour une commande en temps réel</p>
                </div>
                <div class="notifications-buttons">
                    <button id="activate-btn" class="notification-activate-btn">
                        Activer
                    </button>
                    <button id="show-btn" class="notification-show-btn">
                        Afficher
                    </button>
                </div>
            </div>
        </div>

        <!-- Section parrainage -->
        <?php if (!empty($unique_code) && $total_filleuls > 0): ?>
        <div class="referral-section" id="referral-section">
            <div class="referral-header">
                <h3><i class="fas fa-wallet"></i> COMPTE PARRAINAGE</h3>
                <span class="referral-badge">ACTIF</span>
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
                <a href="../../pages/dashboard/wallet-history.php" class="stat-box wallet-link">
                    <span class="stat-value"><?php echo number_format($wallet, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Solde</span>
                </a>
            </div>
            
            <div class="referral-link-box">
                <input type="text" class="referral-input" id="refLink" 
                       value="http://<?php echo $_SERVER['HTTP_HOST']; ?>/register.html?ref=<?php echo $unique_code; ?>" 
                       readonly>
                <button onclick="copyReferralLink()" class="copy-btn">
                    <i class="fas fa-copy"></i> Copier
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div class="actions-grid">
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Nouvelle commande</h3>
                <p>Commencez une nouvelle commande</p>
                <a href="../../php/orders/new-order.php" class="action-btn btn-new-order">
                    Commander
                </a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-list"></i>
                </div>
                <h3>Mes commandes</h3>
                <p>Consultez vos commandes</p>
                <a href="../../pages/dashboard/my-order-list.php" class="action-btn btn-view-orders">
                    Voir
                </a>
            </div>
        </div>

        <?php if ($order_count == 0): ?>
            <div class="no-orders-section">
                <i class="fas fa-shopping-bag"></i>
                <h3>Aucune commande</h3>
                <p>Commencez par passer votre première commande</p>
                <a href="../../php/orders/new-order.php" class="action-btn btn-new-order large-btn">
                    Passer ma première commande
                </a>
            </div>
        <?php else: ?>
            <div class="last-order-section">
                <div class="last-order-header">
                    <h3>Dernière commande</h3>
                    <?php 
                    $status = $orders[0]['status'] ?? 'preparation';
                    $status_class = '';
                    switch($status) {
                        case 'preparation':
                        case 'En préparation':
                            $status_class = 'status-preparation';
                            $status_text = 'En préparation';
                            break;
                        case 'transit':
                        case 'En train':
                            $status_class = 'status-transit';
                            $status_text = 'En transit';
                            break;
                        case 'delivered':
                        case 'Livré':
                            $status_class = 'status-delivered';
                            $status_text = 'Livré';
                            break;
                        default:
                            $status_class = 'status-preparation';
                            $status_text = $status;
                    }
                    ?>
                    <span class="order-status <?php echo $status_class; ?>">
                        ● <?php echo $status_text; ?>
                    </span>
                </div>
                
                <div class="order-details">
                    <div class="order-product">
                        <strong><?php echo htmlspecialchars($orders[0]['product_name'] ?? 'Produit non spécifié'); ?></strong>
                    </div>
                    <div class="order-code">
                        <code><?php echo htmlspecialchars($orders[0]['order_code'] ?? 'N/A'); ?></code>
                    </div>
                    <div class="order-quantity">
                        Qté: <?php echo htmlspecialchars($orders[0]['quantity'] ?? 1); ?>
                    </div>
                    <div class="order-action">
                        <a href="../../pages/dashboard/order-details.php?id=<?php echo $orders[0]['id'] ?? ''; ?>" class="view-details-link">
                            Voir détails <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Liens supplémentaires -->
        <div class="additional-links">
            <a href="../../pages/dashboard/account-settings.php" class="additional-link">
                <i class="fas fa-cog"></i> Paramètres du compte
            </a>
            <a href="../../pages/dashboard/wallet-history.php" class="additional-link">
                <i class="fas fa-history"></i> Historique gains
            </a>
            <a href="../../php/orders/order-history.php" class="additional-link">
                <i class="fas fa-file-alt"></i> Historique complet
            </a>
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
            &copy; <?php echo date('Y'); ?> Webuy, tous droits réservés WeBuy.com
        </p>
    </footer>
    
    <!-- JavaScript -->
    <script src="../../js/dashboard/my-account-without-order.js"></script>
    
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
    </script>
</body>
</html>
<?php $conn->close(); ?>