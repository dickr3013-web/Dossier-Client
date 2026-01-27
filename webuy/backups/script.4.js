document.addEventListener('DOMContentLoaded', () => {
    // =========================================================================
    // I. INITIALISATION ET SÉLECTION DES ÉLÉMENTS
    // =========================================================================
    const productsGrid = document.getElementById('products-grid');
    if (!productsGrid) return;

    const selectedCountDisplay = document.getElementById('selected-count');
    const estimatedTotalDisplay = document.getElementById('estimated-total');
    const btnContinue = document.getElementById('submit-btn'); // ID corrigé pour correspondre au HTML
    const searchInput = document.getElementById('search-input');
    const productElements = productsGrid.querySelectorAll('.product-card');

    // Objet pour mémoriser le stock initial au chargement de la page
    // Utile pour restaurer le stock si la sélection est annulée
    const initialStocks = {};

    // =========================================================================
    // II. INITIALISATION DES DONNÉES ET ÉLÉMENTS DYNAMIQUES
    // =========================================================================
    productElements.forEach(card => {
        const productId = card.getAttribute('data-product-id') || card.querySelector('.quantity-input').name.match(/\[(\d+)\]/)[1];
        const input = card.querySelector('.quantity-input');
        const stockDisplay = card.querySelector('.available-status');

        // Extraction du stock initial depuis le texte (ex: "Disponible (15)")
        if (stockDisplay) {
            const stockMatch = stockDisplay.textContent.match(/\d+/);
            initialStocks[productId] = stockMatch ? parseInt(stockMatch[0]) : 0;
        }

        // Injection des boutons +/- si non présents
        const quantityControl = card.querySelector('.quantity-control');
        if (quantityControl && !quantityControl.querySelector('.btn-plus')) {
            const btnMinus = document.createElement('button');
            btnMinus.type = 'button';
            btnMinus.className = 'btn-qty-control btn-minus';
            btnMinus.textContent = '−';
            
            const btnPlus = document.createElement('button');
            btnPlus.type = 'button';
            btnPlus.className = 'btn-qty-control btn-plus';
            btnPlus.textContent = '+';

            quantityControl.prepend(btnMinus);
            quantityControl.appendChild(btnPlus);
        }
    });

    // =========================================================================
    // III. FONCTIONS CŒUR (LOGIQUE MÉTIER)
    // =========================================================================

    /**
     * Formate les nombres en FCFA (ex: 150 000)
     */
    const formatFCFA = (num) => new Intl.NumberFormat('fr-FR').format(num);

    /**
     * Met à jour les totaux et l'état du stock visuel
     */
    const updateUI = () => {
        let totalQty = 0;
        let totalPrice = 0;

        productElements.forEach(card => {
            const input = card.querySelector('.quantity-input');
            const qty = parseInt(input.value) || 0;
            const price = parseFloat(input.getAttribute('data-price')) || 0;
            const productId = input.name.match(/\[(\d+)\]/)[1];
            const stockDisplay = card.querySelector('.available-status');

            if (qty > 0) {
                totalQty += qty;
                totalPrice += (qty * price);
                card.classList.add('is-selected');
            } else {
                card.classList.remove('is-selected');
            }

            // --- GESTION DU STOCK EN TEMPS RÉEL ---
            if (stockDisplay) {
                const currentAvailable = initialStocks[productId] - qty;
                stockDisplay.innerHTML = `<i class="fas fa-check-circle"></i> Stock: ${currentAvailable}`;
                
                // Si stock épuisé visuellement
                if (currentAvailable <= 0) {
                    stockDisplay.style.color = 'red';
                } else {
                    stockDisplay.style.color = '';
                }
            }
        });

        // Mise à jour du footer (Photo 11)
        if (selectedCountDisplay) selectedCountDisplay.textContent = totalQty;
        if (estimatedTotalDisplay) estimatedTotalDisplay.textContent = formatFCFA(totalPrice);
        
        // Activation du bouton continuer (Photo 11)
        if (btnContinue) {
            btnContinue.disabled = (totalQty === 0);
        }

        // --- SIMULATION ADMIN ---
        // Ici, on pourrait envoyer une requête AJAX à l'admin 
        // pour dire que "X unités sont réservées dans un panier"
    };

    /**
     * En cas d'annulation : Remet tout à zéro
     */
    window.cancelSelection = () => {
        productElements.forEach(card => {
            const input = card.querySelector('.quantity-input');
            input.value = 0;
        });
        updateUI();
    };

    // =========================================================================
    // IV. GESTION DES ÉVÉNEMENTS
    // =========================================================================

    // Clic sur boutons + et -
    productsGrid.addEventListener('click', (e) => {
        const btn = e.target;
        if (!btn.classList.contains('btn-qty-control')) return;

        const container = btn.closest('.quantity-control');
        const input = container.querySelector('.quantity-input');
        const productId = input.name.match(/\[(\d+)\]/)[1];
        let val = parseInt(input.value) || 0;
        const maxStock = initialStocks[productId];

        if (btn.classList.contains('btn-plus')) {
            if (val < maxStock) val++;
            else alert("Stock maximum atteint !");
        } else {
            if (val > 0) val--;
        }

        input.value = val;
        updateUI();
    });

    // Saisie manuelle dans l'input
    productsGrid.addEventListener('input', (e) => {
        if (e.target.classList.contains('quantity-input')) {
            const input = e.target;
            const productId = input.name.match(/\[(\d+)\]/)[1];
            let val = parseInt(input.value) || 0;
            const maxStock = initialStocks[productId];

            if (val > maxStock) {
                alert(`Seulement ${maxStock} articles disponibles.`);
                val = maxStock;
            }
            if (val < 0 || isNaN(val)) val = 0;
            
            input.value = val;
            updateUI();
        }
    });

    // FILTRAGE EN TEMPS RÉEL (Recherche)
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const term = searchInput.value.toLowerCase().trim();

            productElements.forEach(card => {
                const name = card.getAttribute('data-name').toLowerCase();
                const code = card.getAttribute('data-code').toLowerCase();

                if (name.includes(term) || code.includes(term)) {
                    card.style.display = ""; // Utilise le display par défaut (flex/grid)
                } else {
                    card.style.display = "none";
                }
            });
        });
    }

    // Lancement initial pour vérifier si des articles sont déjà en session
    updateUI();
});