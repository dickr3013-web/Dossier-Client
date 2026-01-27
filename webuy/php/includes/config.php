<?php
// Configuration des chemins et constantes
define('BASE_PATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/Dossier%20Client/webuy/');
define('FALLBACK_IMAGE', '../../images/products/placeholder.jpg');

// Configuration des paiements (à remplir avec vos vraies clés)
define('MTN_MOMO_API_KEY', 'VOTRE_CLE_API_MTN');
define('ORANGE_MONEY_API_KEY', 'VOTRE_CLE_API_ORANGE');
define('PAYMENT_SUCCESS_URL', SITE_URL . 'pages/dashboard/order-confirmation.php');
define('PAYMENT_CANCEL_URL', SITE_URL . 'pages/dashboard/new-order.php');

// Configuration de la base de données (déjà dans db_connect.php normalement)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'webuy');
?>