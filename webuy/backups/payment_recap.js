document.addEventListener('DOMContentLoaded', function() {
    // 1. Définitions et Sélection d'Éléments Clés

    const paymentOptions = document.querySelectorAll('.payment-option-btn');
    const paymentForm = document.getElementById('paymentForm');
    const payNowButton = document.getElementById('payNowButton'); // Bouton Payer
    const payAmountSpan = document.getElementById('payAmount'); // Span du montant sur le bouton
    const requiredInputs = paymentForm ? paymentForm.querySelectorAll('[required]') : [];

    // --- Récupération des données depuis le HTML généré par PHP ---

    // Récupérer le montant de la Tranche 1 (à payer maintenant) depuis l'attribut data-amount
    const tranche1AmountElement = document.getElementById('tranche1AmountDisplay');
    // Le PHP a mis la valeur numérique dans l'attribut data-amount
    const tranche1Amount = parseFloat(tranche1AmountElement ? tranche1AmountElement.dataset.amount : 0);

    // Mode de paiement par défaut (déjà sélectionné dans le HTML)
    let selectedPaymentMode = 'OrangeMoney';
    
    // --- Fonction d'utilité pour le formatage ---
    const formatter = (amount) => {
        if (amount === null || typeof amount === 'undefined' || isNaN(amount)) return '0 FCFA';
        // Utilisation de toLocaleString pour la mise en forme monétaire
        return `${Number(amount).toLocaleString('fr-FR')} FCFA`;
    };
    // ---------------------------------------------


    // --- 2. Validation du formulaire pour activer/désactiver le bouton PAYER ---

    function checkFormValidity() {
        if (!paymentForm) return;

        let allValid = true;
        requiredInputs.forEach(input => {
            if (!input.value.trim()) {
                allValid = false;
            }
        });
        // Active le bouton seulement si tous les champs requis sont remplis
        payNowButton.disabled = !allValid || isNaN(tranche1Amount) || tranche1Amount <= 0;
    }

    requiredInputs.forEach(input => {
        input.addEventListener('input', checkFormValidity);
    });
    
    // Vérification initiale du formulaire
    checkFormValidity();


    // --- 3. Gestion de la sélection du mode de paiement ---

    paymentOptions.forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Gestion visuelle de la sélection
            paymentOptions.forEach(btn => {
                btn.classList.remove('selected');
            });
            button.classList.add('selected');

            // Mise à jour du mode sélectionné (utilise data-mode qui est présent dans le HTML)
            selectedPaymentMode = button.dataset.mode;
        });
    });


    // --- 4. Soumission du paiement (Interaction avec le Backend) ---
    if (paymentForm) {
        paymentForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            
            const payFirstName = document.getElementById('payFirstName').value;
            const payLastName = document.getElementById('payLastName').value;
            const payPhone = document.getElementById('payPhone').value;
            const amountToPay = tranche1Amount;
            
            if (payNowButton) {
                payNowButton.disabled = true;
                payNowButton.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i> Paiement via ${selectedPaymentMode}...`;
            }

            if (!confirm(`Confirmez le paiement de la Tranche 1 : ${formatter(amountToPay)} via ${selectedPaymentMode} ?`)) {
                // Annulation par l'utilisateur
                if (payNowButton) {
                    payNowButton.innerHTML = `PAYER MAINTENANT ${formatter(amountToPay)}`;
                    checkFormValidity();
                }
                return;
            }

            // ÉTAPE 5: Envoi des données (mode paiement + client) à un script PHP de traitement
            try {
                // IMPORTANT : Vous devriez utiliser une requête AJAX/Fetch ici
                // vers un script PHP qui appellera votre API Mobile Money.
                
                // Exemple de requête (assurez-vous que process_payment.php existe) :
                // const response = await fetch('process_payment.php', {
                //     method: 'POST',
                //     headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                //     body: new URLSearchParams({
                //         payment_mode: selectedPaymentMode,
                //         phone: payPhone,
                //         amount: amountToPay,
                //         // Le PHP de process_payment.php peut récupérer le reste des détails (order_data, user_id) depuis $_SESSION
                //     })
                // });
                // const result = await response.json();

                // if (!result.success) {
                //     throw new Error(result.message || "Erreur de la passerelle de paiement.");
                // }

                // --- Simulation (à remplacer par la logique réelle) ---
                console.log("Envoi au serveur pour paiement:", { mode: selectedPaymentMode, amount: amountToPay, phone: payPhone });
                await new Promise(resolve => setTimeout(resolve, 3000));
                // --- Fin Simulation ---

                alert(`Paiement de la Tranche 1 (${formatter(amountToPay)}) réussi via ${selectedPaymentMode} ! Votre commande est soumise.`);

                // Redirection après succès
                // NOTE : Le PHP doit nettoyer la session (unset($_SESSION['current_order']); etc.)
                window.location.href = 'my-account-with-order.php'; 

            } catch (error) {
                console.error("Erreur de paiement ou de soumission finale:", error);
                alert("Erreur de paiement. Veuillez vérifier les logs ou réessayer. Détail : " + error.message);
                
                if (payNowButton) {
                    payNowButton.innerHTML = `PAYER MAINTENANT ${formatter(amountToPay)}`;
                    checkFormValidity();
                }
            }
        });
    }

    // Fonction de déconnexion (si elle n'est pas déjà gérée dans un autre script)
    window.deconnexion = function() {
        if (confirm("Voulez-vous vraiment vous déconnecter ?")) {
            // L'appel doit se faire vers un script PHP de déconnexion
            window.location.href = 'logout.php'; 
        }
    };
});