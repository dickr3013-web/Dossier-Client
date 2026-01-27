<?php
/**
 * login.php - Gère l'authentification
 */

// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inclure les fichiers nécessaires
require_once __DIR__ . '/../includes/db_connect.php';

// Fonctions utilitaires (inclure après la connexion)
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si c'est une requête POST (AJAX)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    
    if (!$conn) {
        echo json_encode([
            "status" => "error", 
            "message" => "Service temporairement indisponible."
        ]);
        exit();
    }

    // Nettoyage des entrées
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($email) || empty($password)) {
        echo json_encode([
            "status" => "error", 
            "message" => "Veuillez remplir tous les champs."
        ]);
        exit();
    }

    // Recherche de l'utilisateur
    $stmt = $conn->prepare("SELECT id, fullname, email, password, unique_code FROM users WHERE email = ?");
    if (!$stmt) {
        echo json_encode([
            "status" => "error", 
            "message" => "Erreur technique. Veuillez réessayer."
        ]);
        exit();
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Vérifier le mot de passe
        if (password_verify($password, $user['password'])) {
            // Créer la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['unique_code'] = $user['unique_code'];
            $_SESSION['logged_in'] = true;
            
            // Mettre à jour last_login
            $updateStmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $updateStmt->bind_param("i", $user['id']);
            $updateStmt->execute();
            $updateStmt->close();
            
            // CORRECTION: Vérifier si la table orders existe, sinon rediriger vers my-account-without-order.php
            // D'abord vérifier si la table orders existe
            $tableCheck = $conn->query("SHOW TABLES LIKE 'orders'");
            
            if ($tableCheck && $tableCheck->num_rows > 0) {
                // La table orders existe, compter les commandes
                $orderStmt = $conn->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ? AND (hidden_for_client = 0 OR hidden_for_client IS NULL)");
                $orderStmt->bind_param("i", $user['id']);
                $orderStmt->execute();
                $orderResult = $orderStmt->get_result();
                $orderData = $orderResult->fetch_assoc();
                $orderCount = $orderData['order_count'] ?? 0;
                $orderStmt->close();
                
                if ($orderCount <= 1) {
                    $redirectPage = 'pages/dashboard/my-account-without-order.php';
                } else {
                    $redirectPage = 'pages/dashboard/my-order-list.php';
                }
            } else {
                // La table orders n'existe pas, rediriger vers my-account-without-order.php
                $redirectPage = 'pages/dashboard/my-account-without-order.php';
            }
            
            echo json_encode([
                "status" => "success", 
                "message" => "Connexion réussie.",
                "redirect" => $redirectPage
            ]);
            
        } else {
            echo json_encode([
                "status" => "error", 
                "message" => "Email ou mot de passe incorrect."
            ]);
        }
    } else {
        echo json_encode([
            "status" => "error", 
            "message" => "Email ou mot de passe incorrect."
        ]);
    }
    
    $stmt->close();
    $conn->close();
    exit();
}

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    if (!$conn) {
        header('Location: ../login.html?error=db');
        exit();
    }
    
    // Vérifier si la table orders existe
    $tableCheck = $conn->query("SHOW TABLES LIKE 'orders'");
    
    if ($tableCheck && $tableCheck->num_rows > 0) {
        // La table orders existe
        $orderStmt = $conn->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ? AND (hidden_for_client = 0 OR hidden_for_client IS NULL)");
        $orderStmt->bind_param("i", $_SESSION['user_id']);
        $orderStmt->execute();
        $orderResult = $orderStmt->get_result();
        $orderData = $orderResult->fetch_assoc();
        $orderCount = $orderData['order_count'] ?? 0;
        $orderStmt->close();
        
        if ($orderCount <= 1) {
            header('Location: ../pages/dashboard/my-account-without-order.php');
        } else {
            header('Location: ../pages/dashboard/my-order-list.php');
        }
    } else {
        // La table orders n'existe pas
        header('Location: ../pages/dashboard/my-account-without-order.php');
    }
    exit();
}

// Si accès direct, rediriger vers le formulaire
header('Location: ../login.html');
exit();
?>