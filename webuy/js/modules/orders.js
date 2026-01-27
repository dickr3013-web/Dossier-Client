/**
 * Module de gestion des commandes
 */

import { TransportManager } from './transport.js';

export class OrderManager {
    constructor() {
        this.articles = [];
        this.transportManager = new TransportManager();
        this.init();
    }
    
    /**
     * Initialisation
     */
    init() {
        this.loadInitialData();
        this.transportManager.initTransportButtons();
        this.setupEventListeners();
    }
    
    /**
     * Charge les données initiales du PHP
     */
    loadInitialData() {
        const dataElement = document.querySelector('.initial-data-php');
        if (dataElement) {
            try {
                const dataString = dataElement.getAttribute('data-articles');
                if (dataString) {
                    this.articles = JSON.parse(dataString) || [];
                    console.log(`${this.articles.length} articles chargés`);
                }
            } catch (error) {
                console.error("Erreur lors du chargement des données:", error);
            }
            dataElement.remove();
        }
    }
    
    /**
     * Configure les écouteurs d'événements
     */
    setupEventListeners() {
        // Écouter les changements de mode de transport
        document.addEventListener('transportChanged', () => {
            this.updateOrderDisplay();
        });
        
        // Gérer la soumission du formulaire
        const orderForm = document.getElementById('order-form');
        if (orderForm) {
            orderForm.addEventListener('submit', (e) => {
                this.handleSubmit(e);
            });
        }
    }
    
    /**
     * Formate un montant en FCFA
     */
    formatFCFA(amount) {
        const roundedAmount = Math.round(amount);
        return roundedAmount.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }
    
    /**
     * Met à jour l'affichage de la commande
     */
    updateOrderDisplay() {
        let totalAmount = 0;
        let articlesCount = 0;
        const articlesToSubmit = [];
        
        // Filtrer les articles valides
        const validArticles = this.articles.filter(a => parseInt(a.quantity) > 0);
        
        // Mettre à jour l'affichage
        if (validArticles.length === 0) {
            this.showNoArticles();
            this.disableSubmit();
        } else {
            this.showArticlesList(validArticles);
            this.enableSubmit();
            
            // Calculer les totaux
            validArticles.forEach(article => {
                const priceChine = parseFloat(article.price_chine) || 0;
                const quantity = parseInt(article.quantity) || 0;
                const shippingPrice = this.transportManager.calculateShipping(article);
                
                const totalUnit = priceChine + shippingPrice;
                const totalItem = totalUnit * quantity;
                
                totalAmount += totalItem;
                articlesCount += quantity;
                
                articlesToSubmit.push({
                    id: article.id,
                    quantity: quantity,
                    price_chine: priceChine,
                    price_shipping: shippingPrice,
                    product_name: article.name
                });
            });
        }
        
        // Mettre à jour les totaux
        this.updateTotals(totalAmount, articlesCount);
        
        // Mettre à jour le champ caché
        this.updateHiddenInput(articlesToSubmit);
        
        console.log(`Total: ${this.formatFCFA(totalAmount)} FCFA, Articles: ${articlesCount}`);
    }
    
    /**
     * Affiche le message "Aucun article"
     */
    showNoArticles() {
        const articlesListDiv = document.getElementById('articles-list');
        if (articlesListDiv) {
            articlesListDiv.innerHTML = `
                <div class="no-articles">
                    <i class="fas fa-cube"></i>
                    <p>Aucun article sélectionné. <a href="select_articles.php">Modifier la sélection</a></p>
                </div>
            `;
        }
    }
    
    /**
     * Affiche la liste des articles
     */
    showArticlesList(articles) {
        const articlesListDiv = document.getElementById('articles-list');
        if (!articlesListDiv) return;
        
        let html = '<ul class="article-summary-list">';
        
        articles.forEach(article => {
            const priceChine = parseFloat(article.price_chine) || 0;
            const quantity = parseInt(article.quantity) || 0;
            const shippingPrice = this.transportManager.calculateShipping(article);
            const totalItem = (priceChine + shippingPrice) * quantity;
            
            html += `
                <li class="article-item">
                    <div class="article-details">
                        <span class="article-quantity">${quantity} x</span>
                        <strong>${article.name}</strong>
                        <span class="article-code">(Code: ${article.code || 'N/A'})</span>
                    </div>
                    <div class="article-prices">
                        <span class="total-item-price">${this.formatFCFA(totalItem)} FCFA</span>
                    </div>
                </li>
            `;
        });
        
        html += '</ul>';
        articlesListDiv.innerHTML = html;
    }
    
    /**
     * Met à jour les totaux affichés
     */
    updateTotals(totalAmount, articlesCount) {
        const totalDisplay = document.getElementById('total-amount-display');
        const countDisplay = document.getElementById('articles-count-display');
        
        if (totalDisplay) {
            totalDisplay.textContent = `${this.formatFCFA(totalAmount)} FCFA`;
        }
        
        if (countDisplay) {
            countDisplay.textContent = articlesCount;
        }
    }
    
    /**
     * Met à jour le champ caché pour la soumission
     */
    updateHiddenInput(articles) {
        const input = document.getElementById('articles_selectionnes_input');
        if (input) {
            input.value = JSON.stringify(articles);
        }
    }
    
    /**
     * Désactive le bouton de soumission
     */
    disableSubmit() {
        const submitBtn = document.querySelector('.btn-submit-order');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
    }
    
    /**
     * Active le bouton de soumission
     */
    enableSubmit() {
        const submitBtn = document.querySelector('.btn-submit-order');
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    }
    
    /**
     * Gère la soumission du formulaire
     */
    handleSubmit(e) {
        const articlesCount = parseInt(document.getElementById('articles-count-display')?.textContent || '0');
        
        if (articlesCount === 0) {
            e.preventDefault();
            alert("Veuillez sélectionner au moins un article");
            return false;
        }
        
        // Désactiver le bouton pendant le traitement
        const submitBtn = document.querySelector('.btn-submit-order');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
        }
        
        return true;
    }
}