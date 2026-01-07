<?php
// =========================================================================
// Configuration de Session et de Connexion à la Base de Données (DB)
// =========================================================================

$session_save_path = dirname(__FILE__) . '/_sessions/';
if (!is_dir($session_save_path)) {
    @mkdir($session_save_path, 0777, true);
}
if (is_dir($session_save_path)) {
    session_save_path($session_save_path);
}
session_start();

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Vérification de l'authentification et récupération des données de session
if (!isset($_SESSION['user_id'])) {
    // Redirection si non connecté (ou simulation pour le test)
    // Ici, nous supposons que l'utilisateur est connecté pour accéder à cette page
    $_SESSION['user_id'] = 1; 
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';
$user_data = [];

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

    // =========================================================================
    // TRAITEMENT DU FORMULAIRE DE MISE À JOUR
    // =========================================================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_changes'])) {
        $new_fullname = trim($_POST['fullname']);
        $new_phone = trim($_POST['phone']);

        if (empty($new_fullname) || empty($new_phone)) {
            $error_message = "Le nom complet et le téléphone ne peuvent pas être vides.";
        } else {
            // Mise à jour des données (seuls fullname et phone sont modifiables ici)
            $stmt = $pdo->prepare("UPDATE users SET fullname = :fullname, phone = :phone WHERE id = :user_id");
            $stmt->bindParam(':fullname', $new_fullname);
            $stmt->bindParam(':phone', $new_phone);
            $stmt->bindParam(':user_id', $user_id, \PDO::PARAM_INT);

            if ($stmt->execute()) {
                // Mettre à jour la session avec les nouvelles informations
                $_SESSION['fullname'] = $new_fullname; 
                $success_message = "Vos informations ont été mises à jour avec succès.";
            } else {
                $error_message = "Une erreur est survenue lors de la mise à jour.";
            }
        }
    }
    
    // =========================================================================
    // CHARGEMENT DES DONNÉES ACTUELLES
    // =========================================================================
    $stmt = $pdo->prepare("SELECT fullname, email, phone, unique_code, notifications_active FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $user_id, \PDO::PARAM_INT);
    $stmt->execute();
    $user_data = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$user_data) {
        // Devrait rarement arriver si l'utilisateur est connecté
        header('Location: logout.php');
        exit();
    }

} catch (\PDOException $e) {
    error_log("DB Error in settings.php: " . $e->getMessage());
    $error_message = "Erreur de connexion à la base de données. Veuillez réessayer.";
}

// Variables pour l'affichage
$fullname = htmlspecialchars($user_data['fullname'] ?? $_SESSION['fullname']);
$email = htmlspecialchars($user_data['email'] ?? '');
$phone = htmlspecialchars($user_data['phone'] ?? '');
$unique_code = htmlspecialchars($user_data['unique_code'] ?? '');
// On suppose que la valeur `notifications_active` peut être utilisée pour un affichage futur

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres du compte - Webuy</title>
    <link rel="stylesheet" href="style.3.css">
</head>
<body>

    <header class="header">
        <div class="logo">
            <img src="images/Photos/Group 5.png" alt="Logo" class="logo-img">
        </div>
        <div class="user-info-actions">
            <span class="username"><?= $fullname; ?></span>
            
            <a href="settings.php" class="btn-icon-settings active" title="Paramètres du compte">
                ⚙️
            </a>
            
            <a href="logout.php" class="btn btn-deconnexion">
                <span class="icon">→</span> Déconnexion
            </a>
        </div>
    </header>

    <main class="container settings-container">
        
        <a href="javascript:history.back()" class="back-link">
            ← Retour
        </a>
        
        <h1 class="settings-title">Paramètres du compte</h1>
        <p class="settings-subtitle">Mettez à jour vos informations personnelles</p>

        <?php if ($success_message): ?>
            <div class="alert success"><?= $success_message; ?></div>
        <?php elseif ($error_message): ?>
            <div class="alert error"><?= $error_message; ?></div>
        <?php endif; ?>

        <form method="POST" action="settings.php" class="settings-form">
            
            <fieldset class="form-section">
                <legend class="section-title">Informations personnelles</legend>
                
                <div class="input-group">
                    <label for="fullname">Nom complet</label>
                    <div class="input-field-box editable">
                        <span class="icon">👤</span>
                        <input type="text" id="fullname" name="fullname" value="<?= $fullname; ?>" required>
                    </div>
                </div>

                <div class="input-group">
                    <label for="phone">Téléphone (WhatsApp)</label>
                    <div class="input-field-box editable">
                        <span class="icon">📞</span>
                        <input type="tel" id="phone" name="phone" value="<?= $phone; ?>" placeholder="Ex: 6XXXXXXXX" required>
                    </div>
                </div>

            </fieldset>

            <fieldset class="form-section">
                <legend class="section-title">Informations du compte</legend>

                <div class="input-group">
                    <label for="email">Email</label>
                    <div class="input-field-box fixed">
                        <span class="icon">📧</span>
                        <input type="email" id="email" value="<?= $email; ?>" readonly>
                        <small class="hint">L'email ne peut pas être modifié.</small>
                    </div>
                </div>

                <div class="input-group">
                    <label for="unique_code">Code client</label>
                    <div class="input-field-box fixed">
                        <span class="icon">🆔</span>
                        <input type="text" id="unique_code" value="<?= $unique_code; ?>" readonly>
                    </div>
                </div>
            </fieldset>
            
            <fieldset class="form-section">
                <legend class="section-title">Changement de mot de passe</legend>
                
                <div class="input-group">
                    <label for="password_old">Ancien mot de passe</label>
                    <div class="input-field-box editable">
                        <span class="icon">🔒</span>
                        <input type="password" id="password_old" name="password_old" placeholder="Saisissez votre ancien mot de passe">
                    </div>
                </div>
                
                <div class="input-group half-width">
                    <label for="password_new">Nouveau mot de passe</label>
                    <div class="input-field-box editable">
                        <span class="icon">🔑</span>
                        <input type="password" id="password_new" name="password_new" placeholder="Nouveau mot de passe">
                    </div>
                </div>

                <div class="input-group half-width">
                    <label for="password_confirm">Confirmer mot de passe</label>
                    <div class="input-field-box editable">
                        <span class="icon">🔑</span>
                        <input type="password" id="password_confirm" name="password_confirm" placeholder="Confirmer le nouveau mot de passe">
                    </div>
                </div>

            </fieldset>

            <div class="form-actions">
                <a href="javascript:history.back()" class="btn btn-cancel-action">
                    × Annuler
                </a>
                <button type="submit" name="save_changes" class="btn btn-cta save-btn">
                    💾 Sauvegarder les modifications
                </button>
            </div>
        </form>

    </main>

    <footer class="footer">
        <p>
            <a href="about.php">À propos</a> |
            <a href="faq.php">FAQ</a> |
            <a href="how-it-works.php">Comment ça marche</a> |
            <a href="contact.php">Contact</a>
        </p>
        <p>© 2025 Webuy. Tous droits réservés. Made with ❤️ in Cameroon.</p>
    </footer>

    <script src="script.3.js"></script>

</body>
</html>