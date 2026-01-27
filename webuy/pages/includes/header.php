<?php
/**
 * Header commun à toutes les pages
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'WeBuy'; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="../../css/style.1.css">
    <link rel="stylesheet" href="../../css/<?php echo $page_css ?? 'style.css'; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- JavaScript -->
    <script src="../../js/auth.js" defer></script>
    <script src="../../js/utils.js" defer></script>
    <?php if (isset($page_js)): ?>
    <script src="../../js/<?php echo $page_js; ?>" defer></script>
    <?php endif; ?>
    
    <style>
        <?php echo $inline_css ?? ''; ?>
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <a href="../../index.html">
                <img src="../../images/Photos/Group 5.png" alt="WeBuy Logo" class="logo-img">
            </a>
        </div>
        
        <div class="header-right">
            <?php if (isset($_SESSION['fullname'])): ?>
            <div class="user-greeting">
                Bonjour, <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong>
            </div>
            
            <div class="client-code-badge">
                <i class="fa fa-th-large"></i>
                <div class="code-info">
                    <span class="code"><?php echo htmlspecialchars($_SESSION['unique_code'] ?? '---'); ?></span>
                    <span class="label">Votre code client</span>
                </div>
            </div>
            
            <a href="../../php/auth/logout.php" class="btn-logout">
                <i class="fa fa-sign-out-alt"></i> Déconnexion
            </a>
            <?php endif; ?>
        </div>
    </header>
    
    <main class="main-content">