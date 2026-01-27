<?php
/**
 * functions.php - Fonctions utilitaires
 */

// Nettoyer les entrées utilisateur
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Valider un email
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Générer un code unique
function generate_unique_code($conn) {
    $prefix = 'WB';
    $unique = false;
    $code = '';
    
    while (!$unique) {
        // Générer 6 caractères aléatoires
        $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        $code = $prefix . $random;
        
        // Vérifier si le code existe déjà
        $stmt = $conn->prepare("SELECT id FROM users WHERE unique_code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows == 0) {
            $unique = true;
        }
        
        $stmt->close();
    }
    
    return $code;
}

// Formater un numéro de téléphone
function format_phone($phone) {
    $phone = preg_replace('/\D/', '', $phone);
    
    // Format camerounais: 6XX XX XX XX
    if (strlen($phone) == 9) {
        return preg_replace('/(\d{2})(\d{3})(\d{2})(\d{2})/', '$1 $2 $3 $4', $phone);
    }
    
    return $phone;
}

// Rediriger avec un message
function redirect_with_message($url, $message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'text' => $message,
        'type' => $type
    ];
    header("Location: $url");
    exit();
}

// Afficher un message flash
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = htmlspecialchars($message['type']);
        $text = htmlspecialchars($message['text']);
        
        echo "<div class='alert alert-$type'>$text</div>";
        
        unset($_SESSION['flash_message']);
    }
}

// Vérifier si l'utilisateur est connecté
function is_logged_in() {
    return isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true;
}

// Vérifier le mot de passe
function verify_password($password, $hashed_password) {
    return password_verify($password, $hashed_password);
}

// Hasher un mot de passe
function hash_password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>