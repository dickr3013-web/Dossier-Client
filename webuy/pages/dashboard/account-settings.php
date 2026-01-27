<?php
/**
 * account-settings.php - Paramètres du compte utilisateur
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
$stmt = $conn->prepare("SELECT id, fullname, email, phone, city, unique_code, referral_code, wallet, can_refer FROM users WHERE id = ?");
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

$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$city = $user['city'] ?? '';
$referral_code = $user['referral_code'] ?? '';
$wallet = $user['wallet'] ?? 0;
$can_refer = $user['can_refer'] ?? 0;

$message = '';
$success = false;
$message_type = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_fullname = trim($_POST['fullname'] ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    $new_city = trim($_POST['city'] ?? '');
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation des champs obligatoires
    if (empty($new_fullname) || empty($new_phone) || empty($new_city)) {
        $message = "Veuillez remplir tous les champs obligatoires";
        $message_type = 'error';
    } else {
        // Mise à jour des informations de base
        $update_stmt = $conn->prepare("UPDATE users SET fullname = ?, phone = ?, city = ? WHERE id = ?");
        $update_stmt->bind_param("sssi", $new_fullname, $new_phone, $new_city, $user_id);
        
        if ($update_stmt->execute()) {
            // Mettre à jour la session
            $_SESSION['fullname'] = $new_fullname;
            $fullname = $new_fullname;
            $phone = $new_phone;
            $city = $new_city;
            
            // Si un nouveau mot de passe est fourni
            if (!empty($new_password)) {
                if (empty($old_password)) {
                    $message = "Veuillez entrer votre ancien mot de passe pour le changer";
                    $message_type = 'error';
                } elseif ($new_password !== $confirm_password) {
                    $message = "Les nouveaux mots de passe ne correspondent pas";
                    $message_type = 'error';
                } elseif (strlen($new_password) < 6) {
                    $message = "Le mot de passe doit contenir au moins 6 caractères";
                    $message_type = 'error';
                } else {
                    // Vérifier l'ancien mot de passe
                    $check_stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
                    $check_stmt->bind_param("i", $user_id);
                    $check_stmt->execute();
                    $check_stmt->bind_result($hashed_password);
                    $check_stmt->fetch();
                    $check_stmt->close();
                    
                    if (password_verify($old_password, $hashed_password)) {
                        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $pass_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $pass_stmt->bind_param("si", $new_hashed_password, $user_id);
                        if ($pass_stmt->execute()) {
                            $success = true;
                            $message_type = 'success';
                            $message = "Informations et mot de passe mis à jour avec succès";
                        } else {
                            $message = "Erreur lors de la mise à jour du mot de passe";
                            $message_type = 'error';
                        }
                        $pass_stmt->close();
                    } else {
                        $message = "Ancien mot de passe incorrect";
                        $message_type = 'error';
                    }
                }
            } else {
                $success = true;
                $message_type = 'success';
                $message = "Informations mises à jour avec succès";
            }
            
            $update_stmt->close();
        } else {
            $message = "Erreur lors de la mise à jour des informations";
            $message_type = 'error';
        }
    }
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres du Compte - WeBuy</title>
    
    <!-- PWA Meta Tags -->
    <?php echo $pwa_meta; ?>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/dashboard/account-settings.css">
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
            <h1>Paramètres du compte</h1>
            <div class="client-code">
                <strong><?php echo htmlspecialchars($unique_code); ?></strong> - Votre code client
            </div>
        </div>
        
        <div class="settings-card">
            <?php if (!empty($message)): ?>
            <div class="message-box message-<?php echo $message_type; ?>">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
                <span><?php echo htmlspecialchars($message); ?></span>
                <button class="message-close" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
            <?php endif; ?>
            
            <form method="POST" id="settingsForm" novalidate>
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-user"></i>
                        <span>Informations personnelles</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="fullname">
                            <i class="fas fa-asterisk required-icon"></i>
                            Nom complet
                        </label>
                        <div class="input-with-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" id="fullname" name="fullname" class="form-control" 
                                   value="<?php echo htmlspecialchars($fullname); ?>" required
                                   placeholder="Votre nom complet">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">
                                <i class="fas fa-asterisk required-icon"></i>
                                Téléphone
                            </label>
                            <div class="input-with-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" id="phone" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($phone); ?>" 
                                       placeholder="Ex: 6XXXXXXXX" required
                                       pattern="[0-9]{9}" title="9 chiffres (ex: 612345678)">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="city">
                                <i class="fas fa-asterisk required-icon"></i>
                                Ville
                            </label>
                            <div class="input-with-icon">
                                <i class="fas fa-city"></i>
                                <input type="text" id="city" name="city" class="form-control" 
                                       value="<?php echo htmlspecialchars($city); ?>" required
                                       placeholder="Votre ville">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-id-card"></i>
                        <span>Informations du compte</span>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <div class="input-with-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" id="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($email); ?>" readonly>
                        </div>
                        <span class="helper-text">L'email ne peut pas être modifié</span>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="unique_code">Code client</label>
                            <div class="input-with-icon">
                                <i class="fas fa-id-badge"></i>
                                <input type="text" id="unique_code" class="form-control" 
                                       value="<?php echo htmlspecialchars($unique_code); ?>" readonly>
                            </div>
                        </div>
                        
                        <?php if (!empty($referral_code)): ?>
                        <div class="form-group">
                            <label for="referral_code">Code de parrainage</label>
                            <div class="input-with-icon">
                                <i class="fas fa-gift"></i>
                                <input type="text" id="referral_code" class="form-control" 
                                       value="<?php echo htmlspecialchars($referral_code); ?>" readonly>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="section-title">
                        <i class="fas fa-lock"></i>
                        <span>Changer le mot de passe</span>
                    </div>
                    <p class="password-info">
                        Laissez ces champs vides si vous ne souhaitez pas changer votre mot de passe
                    </p>
                    
                    <div class="form-group">
                        <label for="old_password">Ancien mot de passe</label>
                        <div class="input-with-icon">
                            <i class="fas fa-key"></i>
                            <input type="password" id="old_password" name="old_password" class="form-control" 
                                   placeholder="Entrez votre ancien mot de passe"
                                   data-password-toggle>
                            <button type="button" class="password-toggle" data-target="old_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">Nouveau mot de passe</label>
                            <div class="input-with-icon">
                                <i class="fas fa-key"></i>
                                <input type="password" id="new_password" name="new_password" class="form-control" 
                                       placeholder="Minimum 6 caractères"
                                       data-password-toggle minlength="6">
                                <button type="button" class="password-toggle" data-target="new_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength" id="password-strength"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirmer le mot de passe</label>
                            <div class="input-with-icon">
                                <i class="fas fa-key"></i>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                       placeholder="Confirmez le nouveau mot de passe"
                                       data-password-toggle>
                                <button type="button" class="password-toggle" data-target="confirm_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-match" id="password-match"></div>
                        </div>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="my-order-list.php" class="btn-secondary">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                    <button type="submit" class="btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>

        <!-- Section supplémentaire pour les statistiques -->
        <div class="account-stats">
            <div class="stat-item">
                <i class="fas fa-wallet"></i>
                <div class="stat-content">
                    <span class="stat-label">Solde du compte</span>
                    <span class="stat-value"><?php echo number_format($wallet, 0, ',', ' '); ?> FCFA</span>
                </div>
            </div>
            <div class="stat-item">
                <i class="fas fa-shopping-cart"></i>
                <div class="stat-content">
                    <span class="stat-label">Commandes actives</span>
                    <?php
                    // Récupérer le nombre de commandes non livrées
                    $active_orders_stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND status NOT IN ('Livrée', 'Annulée')");
                    $active_orders_stmt->bind_param("i", $user_id);
                    $active_orders_stmt->execute();
                    $active_orders_result = $active_orders_stmt->get_result();
                    $active_orders = $active_orders_result->fetch_assoc();
                    $active_orders_stmt->close();
                    ?>
                    <span class="stat-value"><?php echo $active_orders['count'] ?? 0; ?></span>
                </div>
            </div>
            <div class="stat-item">
                <i class="fas fa-calendar-alt"></i>
                <div class="stat-content">
                    <span class="stat-label">Membre depuis</span>
                    <?php
                    // Récupérer la date d'inscription
                    $join_date_stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%M %Y') as join_date FROM users WHERE id = ?");
                    $join_date_stmt->bind_param("i", $user_id);
                    $join_date_stmt->execute();
                    $join_date_result = $join_date_stmt->get_result();
                    $join_date = $join_date_result->fetch_assoc();
                    $join_date_stmt->close();
                    ?>
                    <span class="stat-value"><?php echo $join_date['join_date'] ?? 'Date inconnue'; ?></span>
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
    
    <!-- JavaScript -->
    <script src="../../js/dashboard/account-settings.js"></script>
    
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