<?php
// register.php - Inscription avec gestion du parrainage et notifications

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

function connect_db() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        echo json_encode(["status" => "error", "message" => "Erreur DB"]);
        exit();
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

/**
 * Validation de l'email
 * Correction : Suppression de checkdnsrr pour éviter les blocages en local
 */
function is_real_email($email) {
    // Vérifie simplement si le format de l'email est syntaxiquement correct
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = connect_db();
    
    $fullname = trim($_POST['fullname'] ?? ''); 
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $password = $_POST['password'] ?? '';
    $referred_by = trim($_POST['referred_by'] ?? '');

    if (empty($fullname) || empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Champs obligatoires manquants."]);
        exit();
    }

    if (!is_real_email($email)) {
        echo json_encode(["status" => "error", "message" => "Email invalide."]);
        exit();
    }

    $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Cet email est déjà utilisé."]);
        exit();
    }
    $stmt_check->close();

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $unique_code = generate_unique_code($conn);
    
    $sql = "INSERT INTO users (fullname, email, phone, city, password, unique_code, referred_by) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql); 

    if ($stmt) {
        $stmt->bind_param("sssssss", $fullname, $email, $phone, $city, $hashed_password, $unique_code, $referred_by);
        
        if ($stmt->execute()) {
            
            // --- LOGIQUE DE NOTIFICATION PAR EMAIL ---
            if (!empty($referred_by)) {
                // On cherche l'email du parrain via son code unique
                $stmt_parrain = $conn->prepare("SELECT email, fullname FROM users WHERE unique_code = ?");
                $stmt_parrain->bind_param("s", $referred_by);
                $stmt_parrain->execute();
                $res = $stmt_parrain->get_result();
                
                if ($parrain = $res->fetch_assoc()) {
                    $to = $parrain['email'];
                    $subject = "Nouveau filleul sur WeBuy !";
                    $message = "Bonjour " . $parrain['fullname'] . ",\n\n";
                    $message .= "Bonne nouvelle ! " . $fullname . " vient de s'inscrire sur WeBuy en utilisant votre lien.\n";
                    $message .= "Ce compte est désormais lié au vôtre.\n\n";
                    $message .= "L'équipe WeBuy.";
                    
                    $headers = "From: no-reply@webuy.com\r\n";
                    $headers .= "Reply-To: support@webuy.com\r\n";
                    $headers .= "X-Mailer: PHP/" . phpversion();

                    // @ empêche l'affichage d'erreurs si le serveur mail n'est pas configuré en local
                    @mail($to, $subject, $message, $headers);
                }
                $stmt_parrain->close();
            }

            echo json_encode([
                "status" => "success", 
                "message" => "Inscription réussie !",
                "unique_code" => $unique_code
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Erreur lors de l'enregistrement."]);
        }
        $stmt->close();
    }
    $conn->close();
}