document.addEventListener('DOMContentLoaded', function() {
    console.log('order-summary.js loaded');
    
    // Gestion des options de transport
    const transportOptions = document.querySelectorAll('.transport-option');
    const transportModeInput = document.getElementById('transport_mode');
    const shippingTotalSpan = document.getElementById('shipping-total');
    const grandTotalSpan = document.getElementById('grand-total');
    const transportLabel = document.getElementById('transport-label');
    
    // CORRECTION : Récupérer les prix correctement
    const chinaTotalElement = document.getElementById('china-total');
    const chinaTotal = chinaTotalElement ? parseFloat(chinaTotalElement.dataset.total) : 0;
    
    // CORRECTION : Récupérer les prix de transport depuis les data attributes
    let shippingPrices = {};
    transportOptions.forEach(option => {
        const mode = option.getAttribute('data-mode');
        const price = option.getAttribute('data-price');
        shippingPrices[mode] = parseFloat(price) || 0;
    });
    
    console.log('China Total:', chinaTotal);
    console.log('Shipping Prices:', shippingPrices);
    
    transportOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Désélectionner toutes les options
            transportOptions.forEach(opt => opt.classList.remove('selected'));
            
            // Sélectionner l'option cliquée
            this.classList.add('selected');
            
            // Mettre à jour le champ caché
            const selectedMode = this.getAttribute('data-mode');
            transportModeInput.value = selectedMode;
            
            // Mettre à jour les totaux
            updateTotals(selectedMode);
        });
    });
    
    function updateTotals(mode) {
        const shippingPrice = shippingPrices[mode] || 0;
        const grandTotal = chinaTotal + shippingPrice;
        
        console.log('Updating totals:', { mode, shippingPrice, chinaTotal, grandTotal });
        
        if (shippingTotalSpan) {
            shippingTotalSpan.textContent = formatPrice(shippingPrice) + ' FCFA';
        }
        
        if (grandTotalSpan) {
            grandTotalSpan.textContent = formatPrice(grandTotal) + ' FCFA';
        }
        
        if (transportLabel) {
            transportLabel.textContent = mode;
        }
    }
    
    // Gestion des options de paiement
    const paymentOptions = document.querySelectorAll('.payment-option');
    const paymentMethodInput = document.getElementById('payment_method');
    const mobilePaymentOptions = document.getElementById('mobile_payment_options');
    const cashPaymentOptions = document.getElementById('cash_payment_options');
    
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Désélectionner toutes les options
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            
            // Sélectionner l'option cliquée
            this.classList.add('selected');
            
            // Mettre à jour le champ caché
            const selectedMethod = this.getAttribute('data-method');
            paymentMethodInput.value = selectedMethod;
            
            // Afficher/masquer les options spécifiques
            if (selectedMethod === 'telephone') {
                mobilePaymentOptions.classList.remove('hidden');
                cashPaymentOptions.classList.add('hidden');
            } else if (selectedMethod === 'cash') {
                mobilePaymentOptions.classList.add('hidden');
                cashPaymentOptions.classList.remove('hidden');
            }
        });
    });
    
    // Gestion des opérateurs mobiles
    const operatorOptions = document.querySelectorAll('.operator-option');
    const mobileOperatorInput = document.getElementById('mobile_operator');
    
    operatorOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Désélectionner toutes les options
            operatorOptions.forEach(opt => opt.classList.remove('selected'));
            
            // Sélectionner l'option cliquée
            this.classList.add('selected');
            
            // Mettre à jour le champ caché
            const selectedOperator = this.getAttribute('data-operator');
            mobileOperatorInput.value = selectedOperator;
        });
    });
    
    // Validation du formulaire
    const orderForm = document.getElementById('orderSummaryForm');
    
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validation de base
            const deliveryCity = document.getElementById('delivery_city').value.trim();
            const deliveryAddress = document.getElementById('delivery_address').value.trim();
            const paymentMethod = paymentMethodInput.value;
            const mobileOperator = mobileOperatorInput.value;
            const paymentPhone = document.getElementById('payment_phone') ? document.getElementById('payment_phone').value.trim() : '';
            
            if (!deliveryCity) {
                alert('Veuillez renseigner la ville de livraison');
                document.getElementById('delivery_city').focus();
                return;
            }
            
            if (!deliveryAddress) {
                alert('Veuillez renseigner l\'adresse de livraison');
                document.getElementById('delivery_address').focus();
                return;
            }
            
            if (paymentMethod === 'telephone') {
                if (!paymentPhone) {
                    alert('Veuillez renseigner votre numéro de téléphone');
                    document.getElementById('payment_phone').focus();
                    return;
                }
                
                if (!/^[0-9]{9}$/.test(paymentPhone)) {
                    alert('Le numéro de téléphone doit contenir 9 chiffres (sans indicatif)');
                    document.getElementById('payment_phone').focus();
                    return;
                }
                
                // Demander confirmation pour paiement mobile
                const operatorName = mobileOperator === 'mtn' ? 'MTN Mobile Money' : 'Orange Money';
                const confirmMessage = 
                    `Confirmez-vous les détails de paiement ?\n\n` +
                    `Opérateur: ${operatorName}\n` +
                    `Numéro: ${paymentPhone}\n` +
                    `Montant: ${formatPrice(chinaTotal)} FCFA\n\n` +
                    `Vous serez redirigé vers le paiement sécurisé.`;
                
                if (!confirm(confirmMessage)) {
                    return;
                }
            } else if (paymentMethod === 'cash') {
                if (!confirm('Confirmez-vous le paiement en espèces à nos bureaux ?')) {
                    return;
                }
            }
            
            // Désactiver le bouton pendant l'envoi
            const submitBtn = orderForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
            }
            
            // Soumettre le formulaire
            setTimeout(() => {
                orderForm.submit();
            }, 500);
        });
    }
    
    // Formatage des prix
    function formatPrice(amount) {
        if (isNaN(amount)) return '0';
        return amount.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }
    
    // Animation des sections
    const formSections = document.querySelectorAll('.form-section');
    formSections.forEach((section, index) => {
        section.style.opacity = '0';
        section.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            section.style.transition = 'all 0.5s ease';
            section.style.opacity = '1';
            section.style.transform = 'translateY(0)';
        }, 200 * index);
    });
    
    // CORRECTION : Initialiser les totaux au chargement
    updateTotals(transportModeInput.value);
});