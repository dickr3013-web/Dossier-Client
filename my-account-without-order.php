<?php
// -------------------------------------------------------------------------
// 1. GESTION CRITIQUE DES SESSIONS
// -------------------------------------------------------------------------
$session_save_path = __DIR__ . '/_sessions/';
if (!is_dir($session_save_path)) {
    @mkdir($session_save_path, 0777, true);
}
session_save_path($session_save_path);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); 
    exit;
}

// -------------------------------------------------------------------------
// 2. CONFIGURATION ET CONNEXION BDD
// -------------------------------------------------------------------------
// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

ini_set('display_errors', 1);
error_reporting(E_ALL);

$user_id = $_SESSION['user_id'];

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERREUR: Impossible de se connecter à la base de données.");
}

// -------------------------------------------------------------------------
// 3. LOGIQUE UTILISATEUR ET NOTIFICATIONS
// -------------------------------------------------------------------------
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmtUser->execute([':id' => $user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if ($user) {
    if (!empty($user['last_login'])) {
        $last_login = new DateTime($user['last_login']);
        $now = new DateTime();
        $interval = $now->diff($last_login);
        
        if ($interval->days >= 30) {
            $notifType = 'Inactivity_Alert';
            $stmtCheck = $pdo->prepare("SELECT id FROM notifications WHERE user_id = ? AND type = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
            $stmtCheck->execute([$user_id, $notifType]);
            
            if ($stmtCheck->rowCount() == 0) {
                $msgBody = "Bonjour " . htmlspecialchars($user['fullname']) . ", nous sommes ravis de vous revoir sur WeBuy !";
                $stmtIns = $pdo->prepare("INSERT INTO notifications (user_id, type, message_body, is_read) VALUES (?, ?, ?, 0)");
                $stmtIns->execute([$user_id, $notifType, $msgBody]);
            }
        }
    }
    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user_id]);
}

// -------------------------------------------------------------------------
// 4. LOGIQUE DES COMMANDES
// -------------------------------------------------------------------------
$sqlOrders = "SELECT * FROM orders WHERE user_id = :uid ORDER BY order_date DESC";
$stmtOrders = $pdo->prepare($sqlOrders);
$stmtOrders->execute([':uid' => $user_id]);
$orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
$orderCount = count($orders);

// On récupère les infos de parrainage
$user_code = $user['referral_code'] ?? ''; 
$can_refer = $user['can_refer'] ?? 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - WeBuy</title>
    <link rel="stylesheet" href="style.1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .referral-card {
            background: #fff;
            border: 1px solid #f37021;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .ref-input-group {
            display: flex;
            gap: 10px;
        }
        .ref-input-group input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #f9f9f9;
            font-size: 13px;
        }
        .btn-orange {
            background: #f37021;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <img src="images/Photos/Group 5.png" alt="WeBuy Logo" class="logo-img">
        </div>
        
        <div class="header-right">
            <div class="user-greeting">
                Bonjour, <strong><?php echo htmlspecialchars($user['fullname'] ?? 'Client'); ?></strong>
            </div>
            
            <div class="client-code-badge">
                <i class="fa fa-th-large"></i>
                <div class="code-info">
                    <span class="code"><?php echo htmlspecialchars($user['unique_code'] ?? '---'); ?></span>
                    <span class="label">Votre code client</span>
                </div>
            </div>
            <div class="header-actions">
                <a href="settings.php" class="btn-icon settings-btn"><i class="fa fa-cog"></i></a>
                <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <?php if ($can_refer == 1): ?>
        <div class="referral-card">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-gift" style="color: #f37021; font-size: 20px;"></i>
                <h4 style="margin: 0; color: #333;">Programme Ambassadeur WeBuy</h4>
            </div>
            <p style="margin: 0; font-size: 13px; color: #666;">
                Partagez votre lien exclusif. Pour chaque proche inscrit via ce lien, votre compte est automatiquement lié.
            </p>
            <div class="ref-input-group">
                <input type="text" id="refLink" readonly value="https://webuy.sunland.cm/register.html?ref=<?php echo $user_code; ?>">
                <button onclick="copyLink()" class="btn-orange">Copier le lien</button>
            </div>
        </div>
        <?php endif; ?>

        <div class="tabs-container">
            <button class="tab-btn active" onclick="location.href='new_order.php'">🛒 Nouvelle commande</button>
            <button class="tab-btn" onclick="location.href='my-order-list.php'">📦 Mes commandes</button>
        </div>

        <?php if ($orderCount == 0): ?>
            <div class="empty-state-container">
                <div class="empty-icon">
                    <i class="fa fa-shopping-bag" style="font-size: 48px; color: #ff6600;"></i>
                </div>
                <h3>Aucune commande</h3>
                <p>Votre panier est vide. Passez votre première commande dès maintenant !</p>
                <button class="btn-primary-orange" onclick="location.href='new_order.php'">Passer ma première commande</button>
            </div>
        <?php else: ?>
            <div class="single-order-view">
                <h3>Dernière commande</h3>
                <?php $order = $orders[0]; ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Code</th>
                            <th>Qté</th>
                            <th>Date</th>
                            <th>Statut</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($order['order_code']); ?></td>
                            <td><?php echo htmlspecialchars($order['quantity']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($order['order_date'])); ?></td>
                            <td>
                                <span class="status-badge">
                                    ● <?php echo htmlspecialchars($order['status']); ?>
                                </span>
                            </td>
                            <td><i class="fa fa-chevron-right"></i></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <footer class="main-footer">
        <p>A propos | FAQ | Contact</p>
        <p>&copy; 2025 WeBuy. Tous droits réservés.</p>
    </footer>

    <script>
    function copyLink() {
        var copyText = document.getElementById("refLink");
        copyText.select();
        copyText.setSelectionRange(0, 99999); // Pour mobile
        navigator.clipboard.writeText(copyText.value);
        
        const btn = document.querySelector('.btn-orange');
        const originalText = btn.innerText;
        btn.innerText = "Copié !";
        btn.style.background = "#27ae60";
        
        setTimeout(() => {
            btn.innerText = originalText;
            btn.style.background = "#f37021";
        }, 2000);
    }
    </script>
    <script src="script.1.js"></script>
</body>
</html>