<?php
/**
 * register.php - Gère l'inscription des utilisateurs avec parrainage
 */

// Configuration des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Configuration de la base de données
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

/**
 * Connexion à la base de données
 */
function connect_db() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        error_log("Erreur de connexion DB: " . $conn->connect_error);
        return null;
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Validation de l'email (version simplifiée)
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Génère un code unique pour l'utilisateur
 */
function generate_unique_code($conn, $length = 6) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    
    do {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, strlen($characters) - 1)];
        }
        
        $stmt = $conn->prepare("SELECT id FROM users WHERE unique_code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows;
        $stmt->close();
        
    } while ($exists > 0);
    
    return $code;
}

/**
 * Traitement de la requête d'inscription
 */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $conn = connect_db();
    if (!$conn) {
        echo json_encode([
            "status" => "error", 
            "message" => "Erreur de connexion à la base de données. Veuillez réessayer plus tard."
        ]);
        exit();
    }
    
    // Récupération et nettoyage des données
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $password = $_POST['password'] ?? '';
    $referred_by = strtoupper(trim($_POST['referred_by'] ?? ''));
    
    // Validation des champs obligatoires
    if (empty($fullname) || empty($email) || empty($password) || empty($city)) {
        echo json_encode([
            "status" => "error", 
            "message" => "Veuillez remplir tous les champs obligatoires."
        ]);
        $conn->close();
        exit();
    }
    
    // Validation de l'email
    if (!is_valid_email($email)) {
        echo json_encode([
            "status" => "error", 
            "message" => "Adresse email invalide."
        ]);
        $conn->close();
        exit();
    }
    
    // Vérification de la disponibilité de l'email
    $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        echo json_encode([
            "status" => "error", 
            "message" => "Cette adresse email est déjà utilisée."
        ]);
        $stmt_check->close();
        $conn->close();
        exit();
    }
    $stmt_check->close();
    
    // Vérification du code de parrainage (si fourni)
    if (!empty($referred_by)) {
        $stmt_ref = $conn->prepare("SELECT id FROM users WHERE unique_code = ?");
        $stmt_ref->bind_param("s", $referred_by);
        $stmt_ref->execute();
        $stmt_ref->store_result();
        
        if ($stmt_ref->num_rows === 0) {
            echo json_encode([
                "status" => "error", 
                "message" => "Code de parrainage invalide."
            ]);
            $stmt_ref->close();
            $conn->close();
            exit();
        }
        $stmt_ref->close();
    }
    
    // Génération du code unique et hashage du mot de passe
    $unique_code = generate_unique_code($conn);
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertion de l'utilisateur
    $sql = "INSERT INTO users (fullname, email, phone, city, password, unique_code, referred_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode([
            "status" => "error", 
            "message" => "Erreur technique lors de la préparation de la requête."
        ]);
        $conn->close();
        exit();
    }
    
    $stmt->bind_param("sssssss", $fullname, $email, $phone, $city, $hashed_password, $unique_code, $referred_by);
    
    if ($stmt->execute()) {
        // Envoi d'email de notification au parrain (si applicable)
        if (!empty($referred_by)) {
            send_referral_notification($conn, $referred_by, $fullname, $email);
        }
        
        // Envoi d'email de bienvenue au nouvel utilisateur
        send_welcome_email($email, $fullname, $unique_code);
        
        echo json_encode([
            "status" => "success", 
            "message" => "Inscription réussie ! Vous pouvez maintenant vous connecter.",
            "unique_code" => $unique_code
        ]);
        
    } else {
        error_log("Erreur d'insertion utilisateur: " . $stmt->error);
        echo json_encode([
            "status" => "error", 
            "message" => "Une erreur est survenue lors de l'inscription. Veuillez réessayer."
        ]);
    }
    
    $stmt->close();
    $conn->close();
    exit();
}

/**
 * Envoie une notification au parrain
 */
function send_referral_notification($conn, $referral_code, $new_user_name, $new_user_email) {
    // Récupération des informations du parrain
    $stmt = $conn->prepare("SELECT email, fullname FROM users WHERE unique_code = ?");
    $stmt->bind_param("s", $referral_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($parrain = $result->fetch_assoc()) {
        $to = $parrain['email'];
        $subject = "🎉 Nouveau filleul sur WeBuy !";
        
        $message = "Bonjour " . htmlspecialchars($parrain['fullname']) . ",\n\n";
        $message .= "Bonne nouvelle ! " . htmlspecialchars($new_user_name) . " vient de s'inscrire sur WeBuy en utilisant votre lien de parrainage.\n";
        $message .= "Adresse email du nouveau membre : " . htmlspecialchars($new_user_email) . "\n\n";
        $message .= "Nous vous remercions de faire grandir la communauté WeBuy !\n\n";
        $message .= "Cordialement,\nL'équipe WeBuy\n";
        $message .= "https://webuy.com\n";
        
        $headers = "From: noreply@webuy.com\r\n";
        $headers .= "Reply-To: support@webuy.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // Envoi de l'email (désactivé en local pour éviter les erreurs)
        // @mail($to, $subject, $message, $headers);
        
        // Log pour le débogage
        error_log("Email de parrainage envoyé à: " . $to);
    }
    
    $stmt->close();
}

/**
 * Envoie un email de bienvenue au nouvel utilisateur
 */
function send_welcome_email($user_email, $user_name, $unique_code) {
    $to = $user_email;
    $subject = "👋 Bienvenue sur WeBuy !";
    
    $message = "Bonjour " . htmlspecialchars($user_name) . ",\n\n";
    $message .= "Félicitations ! Votre compte WeBuy a été créé avec succès.\n\n";
    $message .= "Vos informations de compte :\n";
    $message .= "Code client unique : " . $unique_code . "\n";
    $message .= "Email de connexion : " . htmlspecialchars($user_email) . "\n\n";
    $message .= "Gardez précieusement votre code client. Vous en aurez besoin pour :\n";
    $message .= "- Passer des commandes\n- Inviter des amis\n- Suivre vos colis\n\n";
    $message .= "Pour commencer à commander, connectez-vous sur : https://webuy.com/login.html\n\n";
    $message .= "À très bientôt sur WeBuy !\n\n";
    $message .= "Cordialement,\nL'équipe WeBuy\n";
    $message .= "https://webuy.com\n";
    $message .= "---\n";
    $message .= "Ceci est un email automatique, merci de ne pas y répondre.\n";
    
    $headers = "From: welcome@webuy.com\r\n";
    $headers .= "Reply-To: support@webuy.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();
    
    // Envoi de l'email (désactivé en local pour éviter les erreurs)
    // @mail($to, $subject, $message, $headers);
    
    // Log pour le débogage
    error_log("Email de bienvenue envoyé à: " . $to);
}

/**
 * Si accès direct au fichier, retourner une erreur
 */
echo json_encode([
    "status" => "error", 
    "message" => "Accès non autorisé."
]);
exit();
?>