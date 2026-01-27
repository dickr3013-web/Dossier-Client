<?php
session_start();

// Définir l'en-tête pour indiquer que la réponse sera en JSON (utile pour le débogage côté client)
header('Content-Type: application/json');

// --- 1. VÉRIFICATION DE LA REQUÊTE ---

// Vérifie si la méthode est bien POST et si la donnée essentielle est présente
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['transportMode'])) {
    http_response_code(400); // Code d'erreur HTTP 400: Bad Request
    echo json_encode([
        "status" => "error", 
        "message" => "Requête invalide ou mode de transport manquant."
    ]);
    exit;
}

// Vérifie si l'utilisateur est connecté (bonne pratique de sécurité)
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // Code d'erreur HTTP 401: Unauthorized
    echo json_encode([
        "status" => "error", 
        "message" => "Session utilisateur non trouvée. Veuillez vous reconnecter."
    ]);
    exit;
}

// --- 2. TRAITEMENT DES DONNÉES ---

$transportMode = trim($_POST['transportMode']);

// Valider que la valeur reçue fait partie des options autorisées
$allowedModes = ['Avion Express', 'Avion Normal', 'Bateau'];

if (!in_array($transportMode, $allowedModes)) {
    http_response_code(400); 
    echo json_encode([
        "status" => "error", 
        "message" => "Mode de transport non reconnu."
    ]);
    exit;
}

// --- 3. ENREGISTREMENT EN SESSION (Le point CRITIQUE) ---

// Initialise la sous-clé 'orderData' si elle n'existe pas
if (!isset($_SESSION['orderData'])) {
    $_SESSION['orderData'] = [];
}

// Enregistre le mode de transport
$_SESSION['orderData']['transportMode'] = $transportMode;

// --- 4. RÉPONSE DE SUCCÈS ---

http_response_code(200);
echo json_encode([
    "status" => "success", 
    "message" => "Mode de transport sauvegardé : " . $transportMode,
    "session_key" => "orderData.transportMode"
]);

exit;

?>