<?php
/**
 * wallet-history.php - Historique des gains et portefeuille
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

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code, wallet, referral_code, can_refer FROM users WHERE id = ?");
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

$wallet = $user['wallet'] ?? 0;
$referral_code = $user['referral_code'] ?? '';
$can_refer = $user['can_refer'] ?? 0;

// Récupérer l'historique des gains
$history = [];
$tableCheck = $conn->query("SHOW TABLES LIKE 'wallet_history'");
if ($tableCheck && $tableCheck->num_rows > 0) {
    $history_stmt = $conn->prepare("
        SELECT 
            wh.*,
            DATE_FORMAT(wh.created_at, '%d %b. %Y à %H:%i') as formatted_date
        FROM wallet_history wh
        WHERE wh.user_id = ?
        ORDER BY wh.created_at DESC
        LIMIT 50
    ");
    $history_stmt->bind_param("i", $user_id);
    $history_stmt->execute();
    $history_result = $history_stmt->get_result();
    $history = $history_result->fetch_all(MYSQLI_ASSOC);
    $history_stmt->close();
}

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

// Fermer la connexion à la fin du traitement PHP
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des Gains - WeBuy</title>
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/wallet-history.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            <a href="my-order-list.php" class="btn-login">Mes Commandes</a>
            <a href="../../php/auth/logout.php" class="btn-register">Déconnexion</a>
        </nav>
    </header>

    <main class="dashboard-main">
        <div class="welcome-section">
            <h1 style="margin-bottom: 8px; color: var(--text-color); font-size: 1.5rem;">Historique des gains</h1>
            <div class="client-code">
                <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
            </div>
        </div>
        
        <!-- Section parrainage (si activé) -->
        <?php if ($can_refer == 1): ?>
        <div class="referral-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
                <h3 style="margin: 0; color: var(--primary-color); font-size: 1.1rem;">
                    <i class="fas fa-wallet"></i> MON COMPTE PARRAINAGE
                </h3>
                <span style="background: var(--primary-color); color: white; padding: 3px 10px; border-radius: 4px; font-size: 0.8rem;">
                    ACTIF
                </span>
            </div>
            
            <div class="stats-grid">
                <div class="stat-box">
                    <span class="stat-value"><?php echo $total_filleuls; ?></span>
                    <span class="stat-label">Filleuls</span>
                </div>
                <div class="stat-box">
                    <span class="stat-value"><?php echo number_format($gains_estimés, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Potentiel</span>
                </div>
                <div class="stat-box">
                    <span class="stat-value"><?php echo number_format($wallet, 0, ',', ' '); ?> FCFA</span>
                    <span class="stat-label">Solde Réel</span>
                </div>
            </div>
            
            <?php if (!empty($referral_code)): ?>
            <div class="referral-link-box">
                <input type="text" class="referral-input" id="refLink" 
                       value="http://<?php echo $_SERVER['HTTP_HOST']; ?>/register.html?ref=<?php echo $referral_code; ?>" 
                       readonly>
                <button onclick="copyReferralLink()" class="copy-btn">
                    <i class="fas fa-copy"></i> Copier le lien
                </button>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="wallet-summary">
            <div class="balance-label">Solde disponible</div>
            <div class="balance-amount">
                <?php echo number_format($wallet, 0, ',', ' '); ?> FCFA
            </div>
            <div style="color: var(--text-light); font-size: 0.9rem; margin-top: 5px;">
                Ce solde peut être utilisé pour vos prochaines commandes
            </div>
        </div>
        
        <div class="history-card">
            <div class="history-header">
                <h2 style="margin: 0; color: var(--text-color); font-size: 1.3rem;">Historique des transactions</h2>
                <span style="color: var(--text-light); font-size: 0.9rem;">
                    <?php echo count($history); ?> transaction(s)
                </span>
            </div>
            
            <?php if (empty($history)): ?>
            <div class="no-history">
                <i class="fas fa-history"></i>
                <h3 style="margin-bottom: 10px; color: var(--text-color);">Aucune transaction</h3>
                <p style="margin-bottom: 15px;">Vous n'avez pas encore de transactions dans votre historique.</p>
                <?php if ($can_refer == 1): ?>
                <p style="margin-top: 15px;">
                    <a href="#" style="color: var(--primary-color); text-decoration: none; font-weight: 500;">
                        <i class="fas fa-user-plus"></i> Parrainez des amis pour gagner des commissions
                    </a>
                </p>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Montant</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $transaction): 
                        $amount = floatval($transaction['amount']);
                        $is_positive = $amount >= 0;
                        $amount_display = ($is_positive ? '+' : '-') . number_format(abs($amount), 0, ',', ' ');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($transaction['formatted_date'] ?? date('d/m/Y H:i', strtotime($transaction['created_at']))); ?></td>
                        <td><?php echo htmlspecialchars($transaction['reason'] ?? 'Transaction'); ?></td>
                        <td class="<?php echo $is_positive ? 'amount-positive' : 'amount-negative'; ?>">
                            <?php echo $amount_display; ?> FCFA
                        </td>
                        <td>
                            <span class="status-badge <?php echo $is_positive ? 'status-income' : 'status-expense'; ?>">
                                <?php echo $is_positive ? 'Gain' : 'Dépense'; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        
        <div class="action-buttons">
            <a href="../../pages/dashboard/my-order-list.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour aux commandes
            </a>
            
            <?php if ($can_refer == 1 && !empty($referral_code)): ?>
            <button onclick="shareReferralLink()" class="btn-primary">
                <i class="fas fa-share-alt"></i> Partager le parrainage
            </button>
            <?php endif; ?>
        </div>
    </main>
    
    <footer class="footer-note">
        <p style="text-align: center; color: var(--text-light); font-size: 0.9rem;">
            <a href="#" style="color: var(--primary-color); text-decoration: none;">A propos</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">FAQ</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">Comment ça marche</a> | 
            <a href="#" style="color: var(--primary-color); text-decoration: none;">Contact</a>
        </p>
        <p style="margin-top:8px; font-size: 0.8em; text-align: center; color: var(--text-light);">
            &copy; 2025 Webuy, Tous droits réservés. Avis et Conformité
        </p>
    </footer>
    
    <script src="../../js/dashboard/wallet-history.js"></script>
</body>
</html>