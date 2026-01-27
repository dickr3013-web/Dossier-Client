<?php
/**
 * order-history.php - Historique des commandes utilisateur
 */

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id']) || !$_SESSION['logged_in']) {
    header('Location: ../../login.html');
    exit();
}

// Chemin absolu pour les inclusions
$base_path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
require_once $base_path . 'php/includes/db_connect.php';
require_once $base_path . 'php/includes/functions.php';

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$unique_code = $_SESSION['unique_code'];

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code FROM users WHERE id = ?");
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

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Nombre de commandes par page
$offset = ($page - 1) * $limit;

// Récupérer l'historique des commandes avec pagination
$orders = [];
$total_orders = 0;

// Compter le nombre total de commandes
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$count_data = $count_result->fetch_assoc();
$total_orders = $count_data['total'] ?? 0;
$count_stmt->close();

// Calculer le nombre total de pages
$total_pages = ceil($total_orders / $limit);

// Récupérer les commandes avec pagination
$orders_stmt = $conn->prepare("
    SELECT 
        o.*,
        COUNT(DISTINCT oi.id) as items_count,
        SUM(oi.quantity * (oi.price_china_at_order + oi.price_shipping_at_order)) as total_amount,
        GROUP_CONCAT(DISTINCT oi.product_name SEPARATOR ', ') as product_names,
        CASE 
            WHEN o.status = 'Préparation' THEN 'En préparation'
            WHEN o.status = 'En transit' THEN 'En transit'
            WHEN o.status = 'Livrée' THEN 'Livrée'
            WHEN o.status = 'Annulée' THEN 'Annulée'
            ELSE o.status
        END as status_fr
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.order_date DESC
    LIMIT ? OFFSET ?
");
$orders_stmt->bind_param("iii", $user_id, $limit, $offset);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();
$orders = $orders_result->fetch_all(MYSQLI_ASSOC);
$orders_stmt->close();

// Récupérer les statistiques des commandes
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'Livrée' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(CASE WHEN status IN ('Préparation', 'En transit') THEN 1 ELSE 0 END) as active_orders,
        SUM(CASE WHEN status = 'Annulée' THEN 1 ELSE 0 END) as cancelled_orders
    FROM orders 
    WHERE user_id = ?
");
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Fermer la connexion
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Commandes - WeBuy</title>
    
    <!-- PWA Configuration -->
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#f37021">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WeBuy">
    <link rel="apple-touch-icon" href="../../images/icons/client-192.png">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../../images/icons/client-192.png">
    
    <!-- Styles -->
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/order-history.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="dashboard-header">
        <a href="../../index.html" class="logo">
            <div class="logo">
                <img src="../../images/Photos/Group 5.png" alt="Logo WeBuy" class="logo-img">
            </div>
        </a>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($fullname, 0, 1)); ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($fullname); ?></div>
                <div class="user-code"><?php echo htmlspecialchars($unique_code); ?></div>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="page-header">
            <div class="header-left">
                <h1>Historique des Commandes</h1>
                <p class="page-subtitle">Gérez et suivez toutes vos commandes</p>
            </div>
            <div class="header-actions">
                <a href="../../php/orders/new-order.php" class="btn-new-order">
                    <i class="fas fa-plus"></i> Nouvelle commande
                </a>
                <button class="btn-refresh" onclick="location.reload()" title="Actualiser">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>

        <!-- Statistiques des commandes -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="stat-content">
                    <h3>Total</h3>
                    <div class="stat-number"><?php echo $stats['total_orders'] ?? 0; ?></div>
                    <div class="stat-label">Commandes totales</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon preparation">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>Actives</h3>
                    <div class="stat-number"><?php echo $stats['active_orders'] ?? 0; ?></div>
                    <div class="stat-label">En cours</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon delivered">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>Livrées</h3>
                    <div class="stat-number"><?php echo $stats['delivered_orders'] ?? 0; ?></div>
                    <div class="stat-label">Commandes livrées</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon transit">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>Annulées</h3>
                    <div class="stat-number"><?php echo $stats['cancelled_orders'] ?? 0; ?></div>
                    <div class="stat-label">Commandes annulées</div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="filters-section">
            <form class="filters-form" method="GET" action="">
                <div class="filter-group">
                    <label for="status-filter">
                        <i class="fas fa-filter"></i> Statut
                    </label>
                    <select id="status-filter" name="status" class="filter-select">
                        <option value="">Tous les statuts</option>
                        <option value="Préparation">En préparation</option>
                        <option value="En transit">En transit</option>
                        <option value="Livrée">Livrée</option>
                        <option value="Annulée">Annulée</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="date-from">
                        <i class="fas fa-calendar"></i> Date début
                    </label>
                    <input type="date" id="date-from" name="date_from" class="filter-select">
                </div>
                <div class="filter-group">
                    <label for="date-to">
                        <i class="fas fa-calendar"></i> Date fin
                    </label>
                    <input type="date" id="date-to" name="date_to" class="filter-select">
                </div>
                <div class="filter-group search-box">
                    <label for="search-order">
                        <i class="fas fa-search"></i> Rechercher
                    </label>
                    <input type="text" id="search-order" name="search" placeholder="N° commande ou produit">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                <div class="filter-group">
                    <button type="button" class="btn-reset" onclick="resetFilters()">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>

        <!-- Liste des commandes -->
        <div class="orders-container">
            <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3>Aucune commande trouvée</h3>
                <p>Vous n'avez pas encore passé de commande ou aucune commande ne correspond à vos critères.</p>
                <a href="../../index.html" class="btn-primary">
                    <i class="fas fa-shopping-bag"></i> Faire mes achats
                </a>
            </div>
            <?php else: ?>
            <div class="orders-grid">
                <?php foreach ($orders as $order): 
                    $order_date = date('d/m/Y', strtotime($order['order_date']));
                    $order_time = date('H:i', strtotime($order['order_date']));
                    $total_amount = isset($order['total_amount']) ? number_format($order['total_amount'], 0, ',', ' ') : '0';
                    $status_class = str_replace(' ', '-', strtolower($order['status']));
                ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-code">
                            <i class="fas fa-hashtag"></i>
                            <?php echo htmlspecialchars($order['order_code'] ?? 'N/A'); ?>
                        </div>
                        <div class="order-date">
                            <i class="far fa-calendar"></i>
                            <?php echo $order_date; ?>
                        </div>
                    </div>
                    <div class="order-body">
                        <h3 class="order-title">
                            Commande #<?php echo htmlspecialchars($order['order_code'] ?? 'N/A'); ?>
                            <span class="item-count">(<?php echo $order['items_count'] ?? 0; ?> article(s))</span>
                        </h3>
                        <div class="order-details">
                            <div class="detail-row">
                                <span class="detail-label">Produits:</span>
                                <span class="detail-value">
                                    <?php 
                                    $product_names = htmlspecialchars(substr($order['product_names'] ?? 'Aucun produit', 0, 50));
                                    echo $product_names . (strlen($order['product_names'] ?? '') > 50 ? '...' : '');
                                    ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Montant total:</span>
                                <span class="detail-value">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <?php echo $total_amount; ?> FCFA
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Date de commande:</span>
                                <span class="detail-value">
                                    <i class="far fa-clock"></i>
                                    <?php echo $order_date . ' à ' . $order_time; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="order-footer">
                        <div class="order-status status-<?php echo $status_class; ?>">
                            <span class="status-dot"></span>
                            <?php echo htmlspecialchars($order['status_fr']); ?>
                        </div>
                        <div class="order-actions">
                            <a href="../../pages/dashboard/order-details.php?id=<?php echo $order['id']; ?>" 
                               class="btn-view-details">
                                <i class="fas fa-eye"></i> Détails
                            </a>
                            <?php if ($order['status'] == 'Préparation'): ?>
                            <button onclick="cancelOrder(<?php echo $order['id']; ?>)" 
                                    class="btn-track">
                                <i class="fas fa-times"></i> Annuler
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                    <i class="fas fa-chevron-left"></i> Précédent
                </a>
                <?php endif; ?>
                
                <div class="page-numbers">
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                    <a href="?page=<?php echo $i; ?>" 
                       class="page-number <?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                </div>
                
                <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn">
                    Suivant <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer Navigation -->
    <footer class="dashboard-footer">
        <div class="footer-links">
            <a href="../../pages/dashboard/order-history.php" class="footer-link active">
                <i class="fas fa-shopping-bag"></i>
                <span>Commandes</span>
            </a>
            <a href="../../pages/dashboard/wallet-history.php" class="footer-link">
                <i class="fas fa-wallet"></i>
                <span>Portefeuille</span>
            </a>
            <a href="../../index.html" class="footer-link">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
            <a href="../../php/auth/logout.php" class="footer-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </footer>

   

    <!-- Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('../../service-worker.js').then(
                    function(registration) {
                        console.log('ServiceWorker registration successful');
                    },
                    function(err) {
                        console.log('ServiceWorker registration failed: ', err);
                    }
                );
            });
        }
        
        function resetFilters() {
            document.querySelector('.filters-form').reset();
            window.location.href = window.location.pathname;
        }
        
        function cancelOrder(orderId) {
            if (confirm('Êtes-vous sûr de vouloir annuler cette commande ?')) {
                document.getElementById('loading').style.display = 'flex';
                
                fetch(`../../php/api/cancel-order.php?id=${orderId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loading').style.display = 'none';
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    document.getElementById('loading').style.display = 'none';
                    alert('Erreur réseau: ' + error.message);
                });
            }
        }
    </script>
</body>
</html>