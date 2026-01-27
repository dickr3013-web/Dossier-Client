<?php
/**
 * Gestion des sessions
 */

// Chemin pour stocker les sessions
$session_save_path = dirname(__DIR__) . '/../_sessions/';
if (!is_dir($session_save_path)) {
    @mkdir($session_save_path, 0777, true);
}

session_save_path($session_save_path);
session_start();

/**
 * Vérifie si l'utilisateur est connecté
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirige vers la page de connexion si non connecté
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: ../../login.html');
        exit();
    }
}

/**
 * Récupère l'ID utilisateur
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? 0;
}

/**
 * Récupère les infos utilisateur
 */
function get_user_info() {
    return [
        'id' => $_SESSION['user_id'] ?? 0,
        'fullname' => $_SESSION['fullname'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'unique_code' => $_SESSION['unique_code'] ?? ''
    ];
}
?>