// script.2.js (Réécrit avec format JSON corrigé et robustesse accrue)

document.addEventListener('DOMContentLoaded', () => {
    
    // =========================================================================
    // I. SÉLECTION DES ÉLÉMENTS DU DOM ET INITIALISATION GLOBALE
    // =========================================================================
    const articlesListDiv = document.getElementById('articles-list');
    const transportModeInput = document.getElementById('transport_mode_input');
    const totalAmountDisplay = document.getElementById('total-amount-display');
    const articlesSelectionnesInput = document.getElementById('articles_selectionnes_input');
    const deliveryTimeDisplay = document.querySelector('.delivery-time-display span');
    const orderForm = document.getElementById('order-form');
    
    const articlesCountDisplay = document.getElementById('articles-count-display');
    const btnConfirmOrder = orderForm ? orderForm.querySelector('.btn-submit-order') : null;
    
    let articlesData = []; // Contient tous les articles sélectionnés avec leurs détails (du PHP)
    
    // Récupérer les données initiales du PHP (articles sélectionnés et quantités)
    const initialDataElement = document.querySelector('.initial-data-php');
    if (initialDataElement) {
        try {
            const dataString = initialDataElement.getAttribute('data-articles');
            if (dataString) {
                // Parsez les données. Assurez-vous que le PHP encode bien ces données.
                articlesData = JSON.parse(dataString) || [];
                console.log(`Données initiales chargées pour ${articlesData.length} articles.`);
            }
        } catch (error) {
            console.error("Erreur critique lors du parsing des données initiales PHP:", error);
            // Empêcher la soumission si les données de base sont corrompues
            if (btnConfirmOrder) btnConfirmOrder.disabled = true;
        }
        initialDataElement.remove(); // Retirer l'élément
    }
    
    // Initialiser le mode de transport
    let currentTransportMode = 'Avion Express'; 
    if (transportModeInput && transportModeInput.value) {
        currentTransportMode = transportModeInput.value;
    }


    // =========================================================================
    // II. FONCTIONS UTILITAIRES
    // =========================================================================

    /**
     * Formate un montant en chaîne avec séparateur de milliers et AUCUNE décimale (FCFA).
     * @param {number} amount Le montant à formater.
     * @returns {string} Le montant formaté.
     */
    const formatFCFA = (amount) => {
        const roundedAmount = Math.round(amount);
        return roundedAmount.toLocaleString('fr-FR', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    };
    
    /**
     * Calcule le coût de transport unitaire pour un article donné et un mode de transport.
     * @param {object} article L'objet article contenant les prix (chaînes ou nombres).
     * @param {string} mode Le mode de transport.
     * @returns {number} Le coût de transport unitaire (nombre).
     */
    function getShippingPrice(article, mode) {
        let priceKey;
        switch (mode) {
            case 'Avion Express':
                priceKey = 'price_shipping_express';
                break;
            case 'Avion Normal':
                priceKey = 'price_shipping_normal';
                break;
            case 'Bateau':
                priceKey = 'price_shipping_boat';
                break;
            default:
                return 0;
        }
        // Conversion sécurisée en flottant
        const price = parseFloat(article[priceKey]);
        return isNaN(price) ? 0 : price;
    }

    /**
     * Met à jour l'affichage des articles, recalcule le total estimé
     * et met à jour les champs cachés pour la soumission.
     */
    function updateOrderDisplay() {
        let totalAmount = 0;
        let articlesCount = 0;
        let htmlList = '';
        let articlesToSubmit = []; // Tableau d'objets simplifié pour le PHP
        
        // Filtrer les articles avec une quantité valide
        const validArticles = articlesData.filter(a => parseInt(a.quantity) > 0);
        
        // 1. Définir le contenu HTML en cas d'absence d'articles
        if (validArticles.length === 0) {
            htmlList = `
                <div class="no-articles" style="text-align: center; padding: 20px; color: #777;">
                    <i class="fas fa-cube" aria-hidden="true" style="font-size: 2em; display: block; margin-bottom: 10px;"></i>
                    <p>Aucun article sélectionné. Veuillez <a href="select_articles.php">modifier votre sélection</a>.</p>
                </div>
            `;
            if (btnConfirmOrder) {
                btnConfirmOrder.disabled = true;
            }
        } else {
            // 2. Calcul des totaux et génération du HTML pour chaque article
            htmlList += '<ul class="article-summary-list">';

            validArticles.forEach(article => {
                // Rendre robuste la lecture des prix/quantités
                const priceChine = parseFloat(article.price_chine || article.price_china) || 0; 
                const quantity = parseInt(article.quantity) || 0;
                
                const shippingPriceUnit = getShippingPrice(article, currentTransportMode);
                
                const totalUnit = priceChine + shippingPriceUnit;
                const totalItem = totalUnit * quantity;
                
                totalAmount += totalItem;
                articlesCount += quantity;
                
                // Préparer les données minimales et propres pour l'envoi au serveur
                articlesToSubmit.push({
                    id: article.id,
                    quantity: quantity,
                    // Note: Le PHP recalcule et vérifie les prix depuis la DB.
                    // Ces valeurs sont un "miroir" de ce que le JS a utilisé.
                    price_chine: priceChine, 
                    price_shipping: shippingPriceUnit,
                    product_name: article.name
                });

                // Générer le HTML pour l'affichage de l'article
                htmlList += `
                    <li data-article-id="${article.id}" class="article-item">
                        <div class="article-details">
                            <span class="article-quantity">${quantity} x</span>
                            <strong>${article.name}</strong> 
                            <span class="article-code">(Code: ${article.code || 'N/A'})</span>
                        </div>
                        <div class="article-prices">
                            <span class="total-item-price">${formatFCFA(totalItem)} FCFA</span>
                            <small class="price-breakdown">
                                (Prix Chine: ${formatFCFA(priceChine)} + Transport ${currentTransportMode}: ${formatFCFA(shippingPriceUnit)} l'unité)
                            </small>
                        </div>
                    </li>
                `;
            });
            
            htmlList += '</ul>';

            // Réactiver le bouton
            if (btnConfirmOrder) {
                btnConfirmOrder.disabled = false;
            }
        }
        
        // 3. Mise à jour du DOM
        if (articlesListDiv) {
            articlesListDiv.innerHTML = htmlList;
        }
        if (articlesCountDisplay) {
            articlesCountDisplay.textContent = articlesCount;
        }
        if (totalAmountDisplay) {
            totalAmountDisplay.textContent = formatFCFA(totalAmount) + " FCFA";
        }
        
        // 4. Mise à jour du champ caché pour la soumission PHP
        // CORRECTION CRITIQUE : Envoyer le tableau d'articles directement, sans l'objet enveloppant {items: [...]}.
        if (articlesSelectionnesInput) {
            // On envoie le tableau d'objets d'articles (articlesToSubmit) directement,
            // pour que le PHP puisse décoder directement un tableau pour la boucle.
            articlesSelectionnesInput.value = JSON.stringify(articlesToSubmit);
            console.log("JSON soumis mis à jour. Taille du tableau :", articlesToSubmit.length);
        }
        
        console.log(`Affichage mis à jour. Total estimé: ${formatFCFA(totalAmount)} FCFA, Articles totaux: ${articlesCount}`);
    }
    
    // =========================================================================
    // III. GESTION DES ÉVÉNEMENTS DU MODE DE TRANSPORT
    // =========================================================================

    /**
     * Gère le changement de mode de transport au clic sur un bouton.
     */
    document.querySelectorAll('.btn-transport').forEach(button => {
        button.addEventListener('click', function() {
            const newMode = this.getAttribute('data-mode');
            const newDeliveryTime = this.getAttribute('data-delivery-time');

            // Mise à jour de la classe CSS pour l'état sélectionné
            document.querySelectorAll('.btn-transport').forEach(btn => btn.classList.remove('selected'));
            this.classList.add('selected');
            
            // Mise à jour des variables globales et des champs cachés
            currentTransportMode = newMode;
            if (transportModeInput) {
                transportModeInput.value = currentTransportMode;
            }
            if (deliveryTimeDisplay) {
                deliveryTimeDisplay.textContent = newDeliveryTime;
            }
            
            // Recalculer les prix en fonction du nouveau mode sélectionné
            updateOrderDisplay();
            
            console.log(`Mode de transport sélectionné: ${currentTransportMode}`);
        });
    });
    
    // S'assurer que le mode initial est marqué et que l'heure de livraison est affichée
    const initialButton = document.querySelector(`.btn-transport[data-mode="${currentTransportMode}"]`);
    if (initialButton) {
        initialButton.classList.add('selected');
        if (deliveryTimeDisplay) {
            deliveryTimeDisplay.textContent = initialButton.getAttribute('data-delivery-time');
        }
    }


    // =========================================================================
    // IV. GESTION DE LA SOUMISSION DU FORMULAIRE
    // =========================================================================

    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            
            // Effectue une dernière mise à jour des données avant soumission
            // Ceci est critique pour s'assurer que l'input caché est à jour si rien n'a bougé
            updateOrderDisplay();

            const count = parseInt(articlesCountDisplay ? articlesCountDisplay.textContent : '0') || 0;
            
            if (count === 0) {
                e.preventDefault();
                alert("Erreur: Veuillez sélectionner au moins un article avant de confirmer la commande.");
                
                const articlesSection = document.querySelector('.articles-section');
                if(articlesSection) articlesSection.scrollIntoView({ behavior: 'smooth' });

                return false;
            }
            
            // Désactiver le bouton pour éviter les doubles clics
            if (btnConfirmOrder) {
                btnConfirmOrder.disabled = true;
                btnConfirmOrder.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
            }

            // Laissez le formulaire se soumettre.
            return true; 
        });
    }

    // =========================================================================
    // V. INITIALISATION
    // =========================================================================
    
    // Calcule et affiche les totaux au chargement de la page avec le mode par défaut
    updateOrderDisplay();
});