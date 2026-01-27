<?php
// Test de connexion à la base de données
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Test de connexion à la base de données</h1>";

// Essayer de se connecter directement
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cgepolde_webuy_db";

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>Erreur de connexion: " . $conn->connect_error . "</p>";
    } else {
        echo "<p style='color: green;'>✓ Connexion à la base de données réussie!</p>";
        
        // Vérifier si la table users existe
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows > 0) {
            echo "<p style='color: green;'>✓ Table 'users' existe</p>";
            
            // Compter les utilisateurs
            $countResult = $conn->query("SELECT COUNT(*) as count FROM users");
            $countData = $countResult->fetch_assoc();
            echo "<p>Nombre d'utilisateurs: " . $countData['count'] . "</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Table 'users' n'existe pas</p>";
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Exception: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Informations serveur:</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQLi disponible: " . (function_exists('mysqli_connect') ? 'Oui' : 'Non') . "</p>";
?>