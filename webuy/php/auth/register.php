<?php
/**
 * register.php - Gère l'inscription des utilisateurs
 */

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Vérifier si c'est une requête POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode([
        "status" => "error",
        "message" => "Méthode non autorisée."
    ]);
    exit();
}

// Vérifier la connexion DB
if (!$conn) {
    echo json_encode([
        "status" => "error", 
        "message" => "Service temporairement indisponible."
    ]);
    exit();
}

// Récupération et nettoyage des données
$fullname = clean_input($_POST['fullname'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$phone = clean_input($_POST['phone'] ?? '');
$city = clean_input($_POST['city'] ?? '');
$password = $_POST['password'] ?? '';
$referred_by = strtoupper(clean_input($_POST['referred_by'] ?? ''));

// Validation des champs obligatoires
$errors = [];

if (empty($fullname)) $errors[] = "Le nom complet est requis";
if (empty($email)) $errors[] = "L'email est requis";
if (!is_valid_email($email)) $errors[] = "Adresse email invalide";
if (empty($password)) $errors[] = "Le mot de passe est requis";
if (strlen($password) < 6) $errors[] = "Le mot de passe doit avoir au moins 6 caractères";
if (empty($city)) $errors[] = "La ville est requise";

if (!empty($errors)) {
    echo json_encode([
        "status" => "error",
        "message" => implode(". ", $errors)
    ]);
    exit();
}

// Vérifier si l'email existe déjà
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
    exit();
}
$stmt_check->close();

// Vérifier le code de parrainage (si fourni)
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
        exit();
    }
    $stmt_ref->close();
}

// Générer le code unique et hasher le mot de passe
$unique_code = generate_unique_code($conn);
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insérer l'utilisateur
$sql = "INSERT INTO users (fullname, email, phone, city, password, unique_code, referred_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode([
        "status" => "error", 
        "message" => "Erreur technique. Veuillez réessayer."
    ]);
    exit();
}

$stmt->bind_param("sssssss", $fullname, $email, $phone, $city, $hashed_password, $unique_code, $referred_by);

if ($stmt->execute()) {
    // Envoyer une notification de parrainage (simulée en local)
    if (!empty($referred_by)) {
        error_log("Parrainage: $email a été référé par $referred_by");
    }
    
    echo json_encode([
        "status" => "success", 
        "message" => "Inscription réussie ! Vous pouvez maintenant vous connecter.",
        "unique_code" => $unique_code
    ]);
} else {
    error_log("Erreur inscription: " . $stmt->error);
    echo json_encode([
        "status" => "error", 
        "message" => "Une erreur est survenue. Veuillez réessayer."
    ]);
}

$stmt->close();
$conn->close();
?>