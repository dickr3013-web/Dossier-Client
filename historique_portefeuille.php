<?php
$session_save_path = __DIR__ . '/_sessions/';
session_save_path($session_save_path);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

$user_id = $_SESSION['user_id'];
try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES 'utf8mb4'");
} catch(PDOException $e) {
    die("ERREUR: " . $e->getMessage());
}

// Récupérer le solde actuel
$stmt = $pdo->prepare("SELECT wallet FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_wallet = $stmt->fetchColumn() ?: 0;

// Récupérer l'historique
$stmtHist = $pdo->prepare("SELECT * FROM wallet_history WHERE user_id = ? ORDER BY created_at DESC");
$stmtHist->execute([$user_id]);
$history = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique Portefeuille - WeBuy</title>
    <link rel="stylesheet" href="style.1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .wallet-header {
            background: #f37021;
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .balance-amount { font-size: 2.5rem; font-weight: bold; }
        .history-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        .history-item:last-child { border-bottom: none; }
        .gain { color: #27ae60; font-weight: bold; }
        .date { font-size: 0.8rem; color: #888; }
        .reason { font-weight: 500; }
    </style>
</head>
<body style="background: #f9f9f9; padding: 20px;">

    <div style="max-width: 600px; margin: 0 auto;">
        <a href="my-order-list.php" style="text-decoration: none; color: #f37021; font-weight: bold;">
            <i class="fas fa-arrow-left"></i> Retour au Dashboard
        </a>

        <div class="wallet-header">
            <p>Mon Solde Actuel</p>
            <div class="balance-amount"><?php echo number_format($current_wallet, 0, ',', ' '); ?> <small>FCFA</small></div>
        </div>

        <div class="history-card">
            <h3>Détails des gains</h3>
            <?php if (empty($history)): ?>
                <p style="text-align: center; color: #999;">Aucune transaction pour le moment.</p>
            <?php else: ?>
                <?php foreach ($history as $item): ?>
                    <div class="history-item">
                        <div>
                            <div class="reason"><?php echo htmlspecialchars($item['reason']); ?></div>
                            <div class="date"><?php echo date('d/m/Y H:i', strtotime($item['created_at'])); ?></div>
                        </div>
                        <div class="gain">+ <?php echo number_format($item['amount'], 0, ',', ' '); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>