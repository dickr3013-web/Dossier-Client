<?php
/**
 * login.php - Gère l'authentification avec support AJAX
 */

// Configuration des sessions avant tout output
$session_save_path = __DIR__ . '/_sessions/';
if (!is_dir($session_save_path)) { 
    @mkdir($session_save_path, 0777, true); 
}

// On vérifie si le dossier est accessible en écriture, sinon on utilise le chemin par défaut
if (is_writable($session_save_path)) {
    session_save_path($session_save_path);
}

session_start();

// --- 2. CONFIGURATION BDD LOCALE ---
define('DB_SERVER', 'localhost');
define('DB_NAME', 'cgepolde_webuy_db');
define('DB_USERNAME', 'root'); 
define('DB_PASSWORD', '');

// En production, mettez display_errors à 0
error_reporting(E_ALL);
ini_set('display_errors', 0); 

function connect_db() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) return null;
    $conn->set_charset("utf8mb4");
    return $conn;
}

// -------------------------------------------------------------------------
// 3. TRAITEMENT DE LA REQUÊTE POST (AJAX)
// -------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    $conn = connect_db();
    if (!$conn) {
        echo json_encode(["status" => "error", "message" => "Base de données indisponible."]);
        exit();
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Veuillez remplir tous les champs."]);
        exit();
    }

    $stmt = $conn->prepare("SELECT id, fullname, password, unique_code FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['unique_code'] = $user['unique_code'];
            
            session_regenerate_id(true); 

            echo json_encode([
                "status" => "success", 
                "message" => "Connexion réussie.",
                "redirect" => "my-account-without-order.php"
            ]);
            exit();
        }
    }

    // Message générique pour la sécurité
    echo json_encode(["status" => "error", "message" => "Email ou mot de passe incorrect."]);
    $stmt->close();
    $conn->close();
    exit();
}

// -------------------------------------------------------------------------
// 4. TRAITEMENT DE LA REQUÊTE GET (ACCÈS DIRECT)
// -------------------------------------------------------------------------
else {
    if (isset($_SESSION['user_id'])) {
        header('Location: my-account-without-order.php');
        exit();
    }
    include('login.html');
    exit();
}