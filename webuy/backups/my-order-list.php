<?php
/**
 * my-order-list.php - Page avec liste des commandes (photo 6.jpg)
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

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT phone, city, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';
$email = $user['email'] ?? '';

// Récupérer les commandes (simulation - à remplacer par une vraie requête)
$orders = [
    [
        'product' => 'Vélo Enfant',
        'code' => 'CH-TIB-ENF-D01',
        'quantity' => 2,
        'order_date' => '28 oct. 2025',
        'arrival_date' => '12 janv. 2026',
        'status' => 'En train',
        'china_price' => 16600,
        'shipping' => 8400,
        'customs' => 1000,
        'total' => 28600
    ],
    [
        'product' => 'Lampe Solaire',
        'code' => 'CH-LAM-002',
        'quantity' => 1,
        'order_date' => '26 oct. 2025',
        'arrival_date' => '8 janv. 2026',
        'status' => 'En préparation',
        'china_price' => 0,
        'shipping' => 0,
        'customs' => 0,
        'total' => 0
    ],
    [
        'product' => 'Brosse visage',
        'code' => 'CH-BSA-003',
        'quantity' => 3,
        'order_date' => '22 oct. 2025',
        'arrival_date' => '5 janv. 2026',
        'status' => 'Livré',
        'china_price' => 0,
        'shipping' => 0,
        'customs' => 0,
        'total' => 0
    ]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Commandes - WeBuy</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Styles spécifiques pour la page des commandes */
        .dashboard-main {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .welcome-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .client-code {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 20px;
            border-radius: 10px;
            display: inline-block;
            font-weight: bold;
            margin-top: 10px;
            font-size: 1.2rem;
        }
        
        .notifications-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin: 25px 0;
            border-left: 4px solid #667eea;
        }
        
        .orders-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0 20px;
        }
        
        .orders-table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .orders-table th {
            background: #f8f9fa;
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e9ecef;
        }
        
        .orders-table td {
            padding: 18px 15px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .orders-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-preparation {
            background: #fff3e0;
            color: #f57c00;
        }
        
        .status-transit {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .status-delivered {
            background: #e8f5e9;
            color: #388e3c;
        }
        
        .price-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 25px;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .price-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 1.1rem;
            color: #333;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-primary, .btn-secondary {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }
        
        .empty-orders {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-orders i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #ced4da;
        }
        
        @media (max-width: 768px) {
            .orders-table-container {
                overflow-x: auto;
            }
            
            .orders-table {
                min-width: 800px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <a href="../../index.html" class="logo">
            <div class="logo">
                <img src="../../images/Photos/Group 5.png" alt="Logo WeBuy" class="logo-img">
            </div>
        </a>
        <nav class="nav-buttons">
            <a href="my-account-without-order.php" class="btn-login">Mon Compte</a>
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
                <button style="background: #667eea; color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer;">
                    Activer
                </button>
            </div>
        </div>
        
        <div class="orders-header">
            <div>
                <h2 style="margin: 0;">Nouvelle commande</h2>
            </div>
            <div>
                <a href="../order/new-order.php" class="btn-primary">
                    <i class="fas fa-plus"></i> Nouvelle commande
                </a>
                <a href="#" class="btn-secondary" style="margin-left: 10px;">
                    <i class="fas fa-list"></i> Plus de commandes
                </a>
            </div>
        </div>
        
        <?php if (!empty($orders)): ?>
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
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $status_class = '';
                        switch($order['status']) {
                            case 'En préparation':
                                $status_class = 'status-preparation';
                                break;
                            case 'En train':
                                $status_class = 'status-transit';
                                break;
                            case 'Livré':
                                $status_class = 'status-delivered';
                                break;
                            default:
                                $status_class = 'status-preparation';
                        }
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($order['product']); ?></strong></td>
                        <td><code><?php echo htmlspecialchars($order['code']); ?></code></td>
                        <td><?php echo $order['quantity']; ?></td>
                        <td><?php echo $order['order_date']; ?></td>
                        <td><?php echo $order['arrival_date']; ?></td>
                        <td>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo $order['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Résumé des prix (pour la première commande) -->
        <?php if ($orders[0]['china_price'] > 0): ?>
        <div class="price-summary">
            <div class="price-row">
                <span>Prix Chine + Douane :</span>
                <span><?php echo number_format($orders[0]['china_price'], 0, ',', ' '); ?> FCFA</span>
            </div>
            <div class="price-row">
                <span>Transport & Assurance :</span>
                <span><?php echo number_format($orders[0]['shipping'], 0, ',', ' '); ?> FCFA (à payer à l'arrivée)</span>
            </div>
            <div class="price-row">
                <span>Transporteur Durable :</span>
                <span><?php echo number_format($orders[0]['customs'], 0, ',', ' '); ?> FCFA</span>
            </div>
            <div class="price-row">
                <span>Total global :</span>
                <span><?php echo number_format($orders[0]['total'], 0, ',', ' '); ?> FCFA</span>
            </div>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="empty-orders">
            <i class="fas fa-box-open"></i>
            <h3>Aucune commande</h3>
            <p>Vous n'avez pas encore passé de commande.</p>
            <a href="../order/new-order.php" class="btn-primary" style="margin-top: 20px;">
                Passer ma première commande
            </a>
        </div>
        <?php endif; ?>
        
        <div class="action-buttons">
            <a href="account-settings.php" class="btn-secondary">
                <i class="fas fa-cog"></i> Paramètres du compte
            </a>
            <a href="order-history.php" class="btn-secondary">
                <i class="fas fa-history"></i> Historique complet
            </a>
        </div>
    </main>
    
    <footer class="footer-note">
        <p>A propos | FAQ | Comment ça marche | Contact</p>
        <p style="margin-top:5px; font-size: 0.7em;">&copy; 2025 Webuy, Tous droits réservés. Avis et Conformité</p>
    </footer>
    
    <script>
        // Activer les notifications
        document.querySelector('.notifications-card button').addEventListener('click', function() {
            if (Notification.permission === 'default') {
                Notification.requestPermission().then(function(permission) {
                    if (permission === 'granted') {
                        this.textContent = 'Notifications activées';
                        this.style.background = '#28a745';
                        
                        // Afficher une notification de test
                        new Notification('WeBuy', {
                            body: 'Les notifications sont maintenant activées !',
                            icon: '../../images/Photos/Group 5.png'
                        });
                    }
                }.bind(this));
            } else if (Notification.permission === 'granted') {
                alert('Les notifications sont déjà activées.');
            } else {
                alert('Les notifications sont bloquées. Veuillez les autoriser dans les paramètres de votre navigateur.');
            }
        });
        
        // Gestion des statuts de commande
        document.querySelectorAll('.status-badge').forEach(function(badge) {
            badge.addEventListener('click', function() {
                const status = this.textContent.trim();
                let message = '';
                
                switch(status) {
                    case 'En préparation':
                        message = 'Votre commande est en cours de préparation en Chine.';
                        break;
                    case 'En train':
                        message = 'Votre commande est en route vers le Cameroun.';
                        break;
                    case 'Livré':
                        message = 'Votre commande a été livrée avec succès.';
                        break;
                    default:
                        message = 'Statut: ' + status;
                }
                
                alert(message);
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>