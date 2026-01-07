<?php
// -------------------------------------------------------------------------
// 1. GESTION DES SESSIONS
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

// --- 3. TRAITEMENT DES ACTIONS (POST) ---
$successMessage = "";
$errorMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // ACTION : MASQUER LA COMMANDE (POUBELLE)
    if ($_POST['action'] === 'hide_order') {
        $order_id = (int)$_POST['order_id'];
        $stmtHide = $pdo->prepare("UPDATE orders SET hidden_for_client = 1 WHERE id = ? AND user_id = ?");
        $stmtHide->execute([$order_id, $user_id]);
        $successMessage = "Commande retirée de votre liste.";
    }

    // ACTION : MODIFIER LA COMMANDE
    if ($_POST['action'] === 'edit_order') {
        $order_id = (int)$_POST['order_id'];
        $new_name = trim($_POST['product_name']);
        $new_qty = (int)$_POST['quantity'];

        // SÉCURITÉ PHP : Vérifier le statut avant modification
        $stmtCheck = $pdo->prepare("SELECT status FROM orders WHERE id = ? AND user_id = ?");
        $stmtCheck->execute([$order_id, $user_id]);
        $order_status = $stmtCheck->fetchColumn();

        if ($order_status === 'Livré') {
            $errorMessage = "Impossible de modifier une commande déjà livrée.";
        } else {
            $stmtUpdate = $pdo->prepare("UPDATE orders SET product_name = ?, quantity = ? WHERE id = ? AND user_id = ?");
            $stmtUpdate->execute([$new_name, $new_qty, $order_id, $user_id]);
            $successMessage = "Commande mise à jour avec succès.";
        }
    }
}

// --- 4. RÉCUPÉRATION DES DONNÉES ---
$stmtUser = $pdo->prepare("SELECT fullname, unique_code, referral_code, can_refer, notifications_active, wallet FROM users WHERE id = :id");
$stmtUser->execute([':id' => $user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

// Bonus parrainage dynamique
$stmtBonus = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'referral_bonus'");
$stmtBonus->execute();
$resBonus = $stmtBonus->fetch();
$valeur_bonus_unitaire = isset($resBonus['setting_value']) ? (float)$resBonus['setting_value'] : 500;

// Stats parrainage
$total_filleuls = 0;
$gains_estimés = 0;
if (!empty($user['referral_code'])) {
    $stmtStats = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE referred_by = ?");
    $stmtStats->execute([$user['referral_code']]);
    $total_filleuls = $stmtStats->fetchColumn();
    $gains_estimés = $total_filleuls * $valeur_bonus_unitaire;
}

// Commandes non masquées
$stmtOrders = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid AND (hidden_for_client = 0 OR hidden_for_client IS NULL) ORDER BY order_date DESC");
$stmtOrders->execute([':uid' => $user_id]);
$orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
$orderCount = count($orders);

if ($orderCount == 0 && empty($successMessage)) {
    header("Location: my-account-without-order.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Dashboard - WeBuy</title>
    <link rel="stylesheet" href="style.1.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .referral-card { background: linear-gradient(135deg, #fff5f0 0%, #ffffff 100%); border: 1px solid #f37021; border-radius: 12px; padding: 20px; margin-bottom: 25px; display: flex; flex-direction: column; gap: 15px; }
        .referral-header { display: flex; align-items: center; justify-content: space-between; color: #f37021; font-weight: 700; }
        .referral-stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 5px 0; }
        .stat-item { background: #fff; padding: 10px; border-radius: 8px; border: 1px solid #ffe0d0; text-align: center; text-decoration: none; }
        .stat-value { display: block; font-size: 1.1rem; font-weight: bold; color: #f37021; }
        .stat-label { font-size: 0.65rem; color: #666; text-transform: uppercase; }
        .referral-link-group { display: flex; gap: 10px; }
        .referral-input { flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; outline: none; }
        .btn-copy { background: #f37021; color: white; border: none; padding: 0 20px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .tabs-container { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab-btn { padding: 12px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; background: #eee; color: #333; display: flex; align-items: center; gap: 8px; }
        .tab-btn.active { background: #f37021; color: #fff; }

        /* Actions Style */
        .btn-action-edit { background: #fff4e5; color: #f37021; border: 1px solid #f37021; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: 0.2s; }
        .btn-action-delete { background: #fff; color: #ff4d4d; border: 1px solid #ff4d4d; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: 0.2s; }
        .btn-action-edit:hover { background: #f37021; color: #fff; }
        .btn-action-delete:hover { background: #ff4d4d; color: #fff; }

        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); }
        .modal-content { background: #fff; margin: 10% auto; padding: 30px; width: 90%; max-width: 450px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        .modal-footer { display: flex; gap: 10px; margin-top: 20px; }
        .btn-save { flex: 1; background: #f37021; color: #fff; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-cancel { flex: 1; background: #f5f5f5; color: #666; border: none; padding: 12px; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="logo"><img src="images/Photos/Group 5.png" alt="WeBuy Logo" class="logo-img"></div>
        <div class="header-right">
            <div class="user-greeting">Bonjour, <strong><?= htmlspecialchars($user['fullname']) ?></strong></div>
            <div class="client-code-badge">
                <i class="fa fa-user-tag"></i>
                <div class="code-info">
                    <span class="code"><?= htmlspecialchars($user['unique_code']) ?></span>
                    <span class="label">Code Client</span>
                </div>
            </div>
            <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </header>

    <main class="dashboard-content" style="max-width: 1000px; margin: 0 auto; padding: 20px;">
        
        <?php if($successMessage): ?><div style="background:#e7f7ed; color:#1e7e34; padding:15px; border-radius:10px; margin-bottom:20px; border:1px solid #c3e6cb;"><?= $successMessage ?></div><?php endif; ?>
        <?php if($errorMessage): ?><div style="background:#fdecea; color:#d93025; padding:15px; border-radius:10px; margin-bottom:20px; border:1px solid #f5c6cb;"><?= $errorMessage ?></div><?php endif; ?>

        <?php if ($user['can_refer'] == 1): ?>
        <div class="referral-card">
            <div class="referral-header">
                <div><i class="fas fa-wallet"></i> MON COMPTE PARRAINAGE</div>
                <div style="font-size: 0.8rem; background: #f37021; color: #fff; padding: 2px 8px; border-radius: 4px;">ACTIF</div>
            </div>
            <div class="referral-stats">
                <div class="stat-item"><span class="stat-value"><?= $total_filleuls ?></span><span class="stat-label">Filleuls</span></div>
                <div class="stat-item"><span class="stat-value"><?= number_format($gains_estimés, 0, ',', ' ') ?></span><span class="stat-label">Potentiel</span></div>
                <a href="historique_portefeuille.php" class="stat-item" style="border-color:#f37021; background:#fff9f5;">
                    <span class="stat-value"><?= number_format($user['wallet'], 0, ',', ' ') ?></span>
                    <span class="stat-label">Solde Réel</span>
                </a>
            </div>
            <div class="referral-link-group">
                <input type="text" id="refLink" class="referral-input" readonly value="http://<?= $_SERVER['HTTP_HOST'] ?>/register.html?ref=<?= $user['referral_code'] ?>">
                <button onclick="copyReferralLink()" class="btn-copy"><i class="fas fa-copy"></i></button>
            </div>
        </div>
        <?php endif; ?>

        <div class="tabs-container">
            <a href="new_order.php" class="tab-btn"><i class="fas fa-plus"></i> Nouvelle commande</a>
            <a href="#" class="tab-btn active"><i class="fas fa-box"></i> Mes commandes</a>
            
            <?php if (!empty($user['referral_code'])): ?>
                <a href="historique_portefeuille.php" class="tab-btn special">
                    <i class="fas fa-history"></i> Historique Gains
                </a>
            <?php endif; ?>
        </div>

        <div class="orders-list-container">
            <h3>Mes commandes récentes (<?= $orderCount ?>)</h3>
            <div class="table-responsive">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Produit / Qté</th>
                            <th>Code</th>
                            <th>Date</th>
                            <th>Statut</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr class="order-row">
                                <td>
                                    <strong><?= htmlspecialchars($order['product_name']) ?></strong><br>
                                    <small style="color:#666;">Qté: <?= (int)$order['quantity'] ?></small>
                                </td>
                                <td><code><?= htmlspecialchars($order['order_code']) ?></code></td>
                                <td><?= date('d/m/Y', strtotime($order['order_date'])) ?></td>
                                <td><span class="status-badge">● <?= htmlspecialchars($order['status']) ?></span></td>
                                <td style="text-align:right;">
                                    <button type="button" class="btn-action-edit" 
                                            onclick="openEditModal(<?= $order['id'] ?>, '<?= addslashes($order['product_name']) ?>', <?= (int)$order['quantity'] ?>, '<?= $order['status'] ?>')">
                                        <i class="fas fa-pencil-alt"></i>
                                    </button>

                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Retirer cette commande de votre historique ?');">
                                        <input type="hidden" name="action" value="hide_order">
                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                        <button type="submit" class="btn-action-delete"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="editOrderModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top:0; color:#f37021;"><i class="fas fa-edit"></i> Modifier ma commande</h3>
            <p style="font-size:13px; color:#666;">Vous pouvez modifier les détails tant que la commande n'est pas livrée.</p>
            
            <form method="POST">
                <input type="hidden" name="action" value="edit_order">
                <input type="hidden" name="order_id" id="modal_order_id">
                
                <div class="form-group">
                    <label>Nom de l'article</label>
                    <input type="text" name="product_name" id="modal_product_name" required>
                </div>
                
                <div class="form-group">
                    <label>Quantité</label>
                    <input type="number" name="quantity" id="modal_quantity" min="1" required>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Annuler</button>
                    <button type="submit" class="btn-save">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function copyReferralLink() {
        const linkInput = document.getElementById('refLink');
        linkInput.select();
        navigator.clipboard.writeText(linkInput.value);
        alert("Lien de parrainage copié !");
    }

    function openEditModal(id, name, qty, status) {
        // SÉCURITÉ JS : Empêcher l'ouverture si livré
        if (status === 'Livré') {
            alert("Cette commande est déjà livrée. Vous ne pouvez plus la modifier.");
            return;
        }

        document.getElementById('modal_order_id').value = id;
        document.getElementById('modal_product_name').value = name;
        document.getElementById('modal_quantity').value = qty;
        document.getElementById('editOrderModal').style.display = 'block';
    }

    function closeEditModal() {
        document.getElementById('editOrderModal').style.display = 'none';
    }

    // Fermer si clic en dehors du cadre blanc
    window.onclick = function(event) {
        let modal = document.getElementById('editOrderModal');
        if (event.target == modal) closeEditModal();
    }
    </script>
</body>
</html>