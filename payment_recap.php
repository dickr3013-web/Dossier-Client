<?php
// Fichier: payment_recap.php

// --- DÉBUT LOGIQUE PHP (Gestion de Session et Données de Commande) ---

// Utiliser la même configuration de session que dans les autres fichiers (my-account, new_order)
$session_save_path = dirname(__FILE__) . '/_sessions/';
if (!is_dir($session_save_path)) {
    mkdir($session_save_path, 0777, true);
}
session_save_path($session_save_path);

session_start();

// 1. Vérification de la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

// 2. Récupération des données nécessaires
$client_fullname = $_SESSION['fullname'] ?? "Client";
$order_data = $_SESSION['current_order'] ?? null; // Détails globaux de la commande (ex: totaux, infos livraison)
$selected_articles = $_SESSION['selected_articles'] ?? []; // Liste des articles

if (empty($order_data) || empty($selected_articles)) {
    // Redirection si les données nécessaires sont manquantes (doit venir de new_order.php)
    header('Location: new_order.php');
    exit;
}

// 3. Calculs financiers (Utilisation des données stockées dans $order_data)
$price_china_total = $order_data['price_china_total'] ?? 0;
$transport_douane_total = $order_data['transport_douane_total'] ?? 0;
$global_total = $price_china_total + $transport_douane_total;

// Tranche 1 = Prix Chine (à payer maintenant)
$tranche_1_amount = $price_china_total; 
$tranche_2_amount = $transport_douane_total; 

// Formatage des montants pour l'affichage
function format_fcfa($amount) {
    // Convertit en float pour s'assurer que le formatage fonctionne, puis gère l'affichage en FCFA
    return number_format((float)$amount, 0, ',', ' ') . ' FCFA';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Récapitulatif de Paiement - WeBuy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="style.2.css"> 
    <style>
        .payment-option-btn {
            border: 2px solid transparent;
            color: #4b5563; /* gray-700 */
        }
        .payment-option-btn.selected {
            border-color: #f97316; /* orange-500 */
            background-color: #fff7ed; /* orange-50 */
            color: #f97316; /* Texte orange pour le mode sélectionné */
            box-shadow: 0 4px 6px -1px rgba(249, 115, 22, 0.2);
        }
        .input-payment {
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db; /* gray-300 */
            border-radius: 0.5rem;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            transition: all 0.2s;
        }
        .input-payment:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 1px #f97316;
        }
        .primary-orange {
             background-color: #f97316; /* orange-600 */
        }
    </style>
</head>
<body class="min-h-screen">

    <header class="bg-white shadow-md p-4 flex justify-between items-center">
        <div class="flex items-center space-x-2">
            <div class="logo">
                <img src="images/Photos/Group 5.png" alt="WeBuy Logo">
            </div>
        </div>
        <div class="flex items-center space-x-4">
            <span class="text-gray-700"><?php echo htmlspecialchars($client_fullname); ?></span>
            <a href="settings.html" class="settings-btn" title="Paramètres"> 
                <i class="fas fa-cog"></i>
            </a>
            <button id="logoutButton" onclick="window.location.href='logout.php';" class="primary-orange text-white font-semibold py-2 px-4 rounded-lg flex items-center transition duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                Déconnexion
            </button>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8 max-w-4xl">
        <div class="mb-8">
            <a href="new_order.php" class="text-gray-600 hover:text-orange-500 flex items-center text-sm mb-2">
                &larr; Retour
            </a>
            <h1 class="text-2xl font-semibold text-gray-800">Récapitulatif de votre commande</h1>
            <p class="text-gray-500 text-sm">Contrôlez et confirmez votre commande avant paiement</p>
        </div>

        <div id="recap-section" class="bg-white p-6 rounded-xl card-container mb-8 shadow-lg">
            
            <div id="recap-table-container" class="overflow-x-auto mb-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Article</th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantité</th>
                            <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Prix Chine</th>
                            <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Transport & Douane</th>
                            <th class="px-3 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Sous-total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($selected_articles as $article): 
                            // Assurez-vous que ces clés ('price_china', 'price_shipping') sont bien stockées en session.
                            $price_china = $article['price_china'] ?? 0;
                            $price_shipping = $article['price_shipping'] ?? 0;
                            $subtotal = $price_china + $price_shipping;
                        ?>
                        <tr>
                            <td class="px-3 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($article['name'] ?? 'N/A'); ?></td>
                            <td class="px-3 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($article['qty'] ?? 1); ?></td>
                            <td class="px-3 py-4 whitespace-nowrap text-sm text-right text-gray-500"><?php echo format_fcfa($price_china); ?></td>
                            <td class="px-3 py-4 whitespace-nowrap text-sm text-right text-orange-500"><?php echo format_fcfa($price_shipping); ?></td>
                            <td class="px-3 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-800"><?php echo format_fcfa($subtotal); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="max-w-md ml-auto space-y-2 pt-4 border-t border-gray-200">
                <div class="flex justify-between font-medium text-gray-700">
                    <span>Sous-total Prix Chine :</span>
                    <span id="priceChinaTotalDisplay" class="font-bold text-lg"><?php echo format_fcfa($price_china_total); ?></span>
                </div>
                <div class="flex justify-between font-medium text-gray-700">
                    <span>Sous-total Transport + Douane :</span>
                    <span id="transportDouaneTotalDisplay" class="font-bold text-lg"><?php echo format_fcfa($transport_douane_total); ?></span>
                </div>
                <div class="flex justify-between text-xl font-extrabold text-orange-600 border-t border-dashed pt-2">
                    <span>Total Global :</span>
                    <span id="globalTotalDisplay"><?php echo format_fcfa($global_total); ?></span>
                </div>
            </div>

            <div class="max-w-md ml-auto mt-4 p-4 bg-orange-50 rounded-lg text-sm">
                <div class="flex justify-between font-semibold text-gray-800">
                    <span>Tranche 1 (Prix Chine)</span>
                    <span id="tranche1AmountDisplay" class="text-orange-600" data-amount="<?php echo $tranche_1_amount; ?>"><?php echo format_fcfa($tranche_1_amount); ?> (à payer maintenant)</span>
                </div>
                <div class="flex justify-between font-semibold text-gray-800 mt-1">
                    <span>Tranche 2 (Transport + Douane)</span>
                    <span id="tranche2AmountDisplay" class="text-gray-700"><?php echo format_fcfa($tranche_2_amount); ?> (à payer à la réception)</span>
                </div>
                <p class="text-xs text-red-500 mt-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Un acompte à tempérament sera fait après notification de la disponibilité du code client.
                </p>
            </div>
        </div>
        
        <div id="payment-section" class="bg-white p-6 rounded-xl card-container shadow-lg">
            <h2 class="text-xl font-semibold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-wallet mr-2 text-orange-500"></i>
                Choisissez votre moyen de paiement
            </h2>

            <form id="paymentForm">
                <div class="flex space-x-6 mb-6 justify-center" id="paymentOptions">
                    <button type="button" data-mode="OrangeMoney" class="payment-option-btn py-3 px-8 rounded-lg text-lg font-semibold flex items-center selected">
                        <img src="images/Photos/Orange.png" alt="Orange Money" class="w-6 h-6 mr-2">
                        ORANGE MONEY
                    </button>
                    <button type="button" data-mode="MTNMomo" class="payment-option-btn py-3 px-8 rounded-lg text-lg font-semibold flex items-center">
                        <img src="images/Photos/MTN.jpg" alt="MTN MoMo" class="w-6 h-6 mr-2">
                        MTN MOMO <i class="fas fa-check-circle ml-2 text-yellow-500 text-sm"></i>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <input type="text" id="payFirstName" placeholder="Prénom*" class="input-payment" required>
                    <input type="text" id="payLastName" placeholder="Nom*" class="input-payment" required>
                </div>
                
                <input type="tel" id="payPhone" placeholder="Numéro de téléphone portable*" class="input-payment w-full mb-6" required>

                <div class="flex justify-center">
                    <button type="submit" id="payNowButton" class="primary-orange text-white font-semibold py-3 px-12 rounded-lg transition duration-200 pay-now-btn" disabled>
                        PAYER MAINTENANT <span id="payAmount"><?php echo format_fcfa($tranche_1_amount); ?></span>
                    </button>
                </div>
            </form>
        </div>

        <footer class="text-center text-xs text-gray-500 mt-10">
            <p>
                <a href="#" class="hover:text-orange-500">À propos</a> |
                <a href="#" class="hover:text-orange-500">FAQ</a> |
                <a href="#" class="hover:text-orange-500">Comment ça marche</a> |
                <a href="#" class="hover:text-orange-500">Contact</a>
            </p>
            <p class="mt-2">&copy; 2025 WeBuy. Tous droits réservés.</p>
        </footer>

    </main>

    <script src="payment_recap.js" defer></script> 
</body>
</html>