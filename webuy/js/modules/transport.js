/**
 * Module de gestion du transport
 */

export class TransportManager {
    constructor() {
        this.currentMode = 'Avion Express';
        this.modes = {
            'Avion Express': { time: '3 - 5 Jours', key: 'price_shipping_express' },
            'Avion Normal': { time: '15 - 20 Jours', key: 'price_shipping_normal' },
            'Bateau': { time: '45 - 50 Jours', key: 'price_shipping_boat' }
        };
    }
    
    /**
     * Initialise les boutons de transport
     */
    initTransportButtons() {
        document.querySelectorAll('.btn-transport').forEach(button => {
            button.addEventListener('click', (e) => {
                this.selectTransportMode(e.target);
            });
        });
    }
    
    /**
     * Sélectionne un mode de transport
     */
    selectTransportMode(button) {
        const mode = button.getAttribute('data-mode');
        
        // Mettre à jour l'interface
        document.querySelectorAll('.btn-transport').forEach(btn => {
            btn.classList.remove('selected');
        });
        button.classList.add('selected');
        
        // Mettre à jour le temps de livraison
        const timeDisplay = document.querySelector('.delivery-time-display span');
        if (timeDisplay) {
            timeDisplay.textContent = this.modes[mode].time;
        }
        
        // Mettre à jour le champ caché
        const modeInput = document.getElementById('transport_mode_input');
        if (modeInput) {
            modeInput.value = mode;
        }
        
        this.currentMode = mode;
        
        // Déclencher un événement personnalisé
        document.dispatchEvent(new CustomEvent('transportChanged', {
            detail: { mode: mode }
        }));
        
        console.log(`Mode de transport sélectionné: ${mode}`);
    }
    
    /**
     * Calcule le prix de transport pour un article
     */
    calculateShipping(article) {
        const mode = this.modes[this.currentMode];
        if (!mode) return 0;
        
        const price = parseFloat(article[mode.key]);
        return isNaN(price) ? 0 : price;
    }
    
    /**
     * Récupère le mode actuel
     */
    getCurrentMode() {
        return this.currentMode;
    }
    
    /**
     * Récupère la clé de prix pour le mode actuel
     */
    getPriceKey() {
        return this.modes[this.currentMode]?.key || 'price_shipping_express';
    }
}