/**
 * Script principal pour la page de nouvelle commande
 */

import { OrderManager } from './modules/orders.js';

document.addEventListener('DOMContentLoaded', () => {
    // Initialiser le gestionnaire de commandes
    const orderManager = new OrderManager();
    
    // Mettre à jour l'affichage initial
    orderManager.updateOrderDisplay();
    
    // Configurer les boutons de transport
    document.querySelectorAll('.btn-transport').forEach(button => {
        button.addEventListener('click', function() {
            // Mettre à jour la sélection visuelle
            document.querySelectorAll('.btn-transport').forEach(btn => {
                btn.classList.remove('selected');
            });
            this.classList.add('selected');
            
            // Mettre à jour le temps de livraison
            const time = this.getAttribute('data-delivery-time');
            const timeDisplay = document.querySelector('.delivery-time-display span');
            if (timeDisplay) {
                timeDisplay.textContent = time;
            }
            
            // Mettre à jour le mode de transport
            const mode = this.getAttribute('data-mode');
            const modeInput = document.getElementById('transport_mode_input');
            if (modeInput) {
                modeInput.value = mode;
            }
            
            // Recalculer les totaux
            orderManager.updateOrderDisplay();
        });
    });
    
    // Validation du formulaire
    const orderForm = document.getElementById('order-form');
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            // Validation des champs requis
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e74c3c';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert("Veuillez remplir tous les champs obligatoires");
                return false;
            }
            
            // Vérifier qu'il y a des articles
            const articlesCount = document.getElementById('articles-count-display')?.textContent || '0';
            if (parseInt(articlesCount) === 0) {
                e.preventDefault();
                alert("Veuillez sélectionner au moins un article");
                return false;
            }
            
            return true;
        });
    }
});