<?php
/**
 * my-account-without-order.php - Tableau de bord pour utilisateurs avec 0 ou 1 commande
 */

session_start();

// Vérification de la session
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

// Connexion à la BDD
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die("Erreur de connexion à la base de données.");
}
$conn->set_charset("utf8mb4");

// Récupération des infos utilisateur
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code, referral_code, can_refer, wallet FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit();
}

// Récupération des commandes (correction: utiliser order_date)
$order_stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? AND (hidden_for_client = 0 OR hidden_for_client IS NULL) ORDER BY order_date DESC");
$order_stmt->bind_param("i", $user_id);
$order_stmt->execute();
$orders_result = $order_stmt->get_result();
$orders = $orders_result->fetch_all(MYSQLI_ASSOC);
$order_count = count($orders);

// Si plus d'une commande, rediriger vers my-order-list.php
if ($order_count > 1) {
    header('Location: my-order-list.php');
    exit();
}

// Récupération des stats de parrainage
$total_filleuls = 0;
$gains_estimés = 0;
if (!empty($user['referral_code'])) {
    $stats_stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
    $stats_stmt->bind_param("s", $user['referral_code']);
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    $stats_data = $stats_result->fetch_assoc();
    $total_filleuls = $stats_data['total'] ?? 0;
    $gains_estimés = $total_filleuls * 500;
    $stats_stmt->close();
}

$stmt->close();
$order_stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - WeBuy</title>
    <link rel="stylesheet" href="css/style.1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .client-code-header {
            text-align: center;
            margin: 30px 0;
        }
        
        .client-code-box {
            display: inline-block;
            background: #ff6600;
            color: white;
            padding: 15px 30px;
            border-radius: 10px;
            font-size: 1.5rem;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .referral-section {
            background: #fff5f0;
            border: 1px solid #f37021;
            border-radius: 12px;
            padding: 20px;
            margin: 20px auto;
            max-width: 800px;
        }
        
        .referral-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #ffe0d0;
        }
        
        .stat-value {
            font-size: 1.2rem;
            font-weight: bold;
            color: #f37021;
            display: block;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .referral-link-box {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .referral-input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
        }
        
        .copy-btn {
            background: #f37021;
            color: white;
            border: none;
            padding: 0 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        
        .tabs-navigation {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 30px 0;
        }
        
        .tab-link {
            padding: 12px 25px;
            background: #f0f0f0;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .tab-link.active {
            background: #f37021;
            color: white;
        }
        
        .last-order-section {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #eee;
        }
        
        .order-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-preparation {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .order-details {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 15px;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .referral-stats {
                grid-template-columns: 1fr;
            }
            
            .tabs-navigation {
                flex-direction: column;
                align-items: center;
            }
            
            .order-details {
                grid-template-columns: 1fr;
                gap: 10px;
            }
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
            <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Déconnexion</a>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="client-code-header">
            <h1 style="color: #333; margin-bottom: 10px;"><?php echo htmlspecialchars($user['unique_code'] ?? '---'); ?></h1>
            <p style="color: #666; font-size: 0.9rem;">Votre code client</p>
        </div>

        <?php if ($user['can_refer'] == 1): ?>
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
                <a href="historique_portefeuille.php" class="stat-box" style="text-decoration: none;">
                    <span class="stat-value"><?php echo number_format($user['wallet'] ?? 0, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Solde Réel</span>
                </a>
            </div>
            
            <div class="referral-link-box">
                <input type="text" class="referral-input" id="refLink" 
                       value="http://<?php echo $_SERVER['HTTP_HOST']; ?>/register.html?ref=<?php echo $user['referral_code']; ?>" 
                       readonly>
                <button onclick="copyReferralLink()" class="copy-btn">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div class="tabs-navigation">
            <a href="new_order.php" class="tab-link">
                <i class="fas fa-plus"></i> Nouvelle commande
            </a>
            <a href="#" class="tab-link active">
                <i class="fas fa-box"></i> Mes commandes
            </a>
            <?php if (!empty($user['referral_code'])): ?>
            <a href="historique_portefeuille.php" class="tab-link">
                <i class="fas fa-history"></i> Historique Gains
            </a>
            <?php endif; ?>
        </div>

        <?php if ($order_count == 0): ?>
            <div style="text-align: center; padding: 50px 20px;">
                <i class="fa fa-shopping-bag" style="font-size: 60px; color: #ff6600; margin-bottom: 20px;"></i>
                <h3 style="color: #333; margin-bottom: 10px;">Aucune commande</h3>
                <p style="color: #666; margin-bottom: 30px;">Votre panier est vide. Passez votre première commande dès maintenant !</p>
                <button onclick="location.href='new_order.php'" 
                        style="background: #f37021; color: white; border: none; padding: 12px 30px; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    Passer ma première commande
                </button>
            </div>
        <?php else: ?>
            <div class="last-order-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0; color: #333;">Dernière commande</h3>
                    <span class="order-status status-preparation">
                        ● <?php echo htmlspecialchars($orders[0]['status'] ?? 'Préparation'); ?>
                    </span>
                </div>
                
                <div class="order-details">
                    <div style="font-weight: bold; font-size: 1.1rem;">
                        <?php echo htmlspecialchars($orders[0]['product_name'] ?? 'Produit non spécifié'); ?>
                    </div>
                    <div style="color: #666; font-family: monospace;">
                        <?php echo htmlspecialchars($orders[0]['order_code'] ?? 'N/A'); ?>
                    </div>
                    <div style="text-align: center;">
                        <?php echo htmlspecialchars($orders[0]['quantity'] ?? 1); ?>
                    </div>
                    <div style="text-align: right; color: #ff6600;">
                        <i class="fas fa-chevron-right"></i>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
    function copyReferralLink() {
        const linkInput = document.getElementById('refLink');
        linkInput.select();
        linkInput.setSelectionRange(0, 99999);
        
        navigator.clipboard.writeText(linkInput.value).then(() => {
            alert("Lien de parrainage copié !");
        });
    }
    </script>
</body>
</html>