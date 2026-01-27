/**
 * order-history.js - Gestion de l'historique des commandes
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('Order History page loaded');
    
    // Éléments DOM
    const refreshBtn = document.getElementById('refreshBtn');
    const filtersForm = document.getElementById('filtersForm');
    const resetFiltersBtn = document.getElementById('resetFilters');
    const statusFilter = document.getElementById('statusFilter');
    const searchInput = document.getElementById('searchInput');
    const orderCards = document.querySelectorAll('.order-card');
    const viewDetailsBtns = document.querySelectorAll('.btn-view-details');
    const trackBtns = document.querySelectorAll('.btn-track');
    const orderDetailsModal = document.getElementById('orderDetailsModal');
    const trackingModal = document.getElementById('trackingModal');
    const modalCloseBtns = document.querySelectorAll('.modal-close, .modal-close-btn');
    const printOrderBtn = document.getElementById('printOrderBtn');
    
    // Initialiser les modales
    initializeModals();
    
    // Gestion du rafraîchissement
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            refreshBtn.classList.add('refreshing');
            refreshBtn.disabled = true;
            
            // Simuler le chargement
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        });
    }
    
    // Gestion du formulaire de filtres
    if (filtersForm) {
        // Auto-submit sur changement de filtre statut
        statusFilter.addEventListener('change', function() {
            filtersForm.submit();
        });
        
        // Auto-submit sur recherche avec délai (debounce)
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                filtersForm.submit();
            }, 500);
        });
    }
    
    // Réinitialisation des filtres
    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', function() {
            window.location.href = 'order-history.php';
        });
    }
    
    // Animation des cartes de commande
    animateOrderCards();
    
    // Gestion des clics sur les boutons "Détails"
    viewDetailsBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            showOrderDetails(orderId);
        });
    });
    
    // Gestion des clics sur les boutons "Suivre"
    trackBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderCode = this.getAttribute('data-order-code');
            showTrackingDetails(orderCode);
        });
    });
    
    // Initialiser les modales
    function initializeModals() {
        // Fermer les modales
        modalCloseBtns.forEach(btn => {
            btn.addEventListener('click', closeAllModals);
        });
        
        // Fermer en cliquant en dehors
        window.addEventListener('click', function(event) {
            if (event.target === orderDetailsModal) {
                closeAllModals();
            }
            if (event.target === trackingModal) {
                closeAllModals();
            }
        });
        
        // Fermer avec la touche Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAllModals();
            }
        });
    }
    
    // Afficher les détails d'une commande
    function showOrderDetails(orderId) {
        // Afficher l'indicateur de chargement
        const modalBody = document.getElementById('modalOrderDetails');
        modalBody.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement des détails...</p>
            </div>
        `;
        
        // Mettre à jour le code de commande dans le header
        const orderCard = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
        if (orderCard) {
            const orderCode = orderCard.querySelector('.order-code strong').textContent;
            document.getElementById('modalOrderCode').textContent = `Commande ${orderCode}`;
        }
        
        // Simuler le chargement des données
        setTimeout(() => {
            // Ici, normalement vous feriez une requête AJAX pour récupérer les détails
            // Pour l'exemple, nous allons simuler des données
            const orderDetails = getMockOrderDetails(orderId);
            modalBody.innerHTML = orderDetails;
            
            // Mettre à jour le bouton d'impression
            printOrderBtn.setAttribute('data-order-id', orderId);
        }, 800);
        
        orderDetailsModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    // Afficher le suivi d'une commande
    function showTrackingDetails(orderCode) {
        const trackingBody = document.getElementById('trackingDetails');
        trackingBody.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Chargement du suivi...</p>
            </div>
        `;
        
        // Simuler le chargement des données de suivi
        setTimeout(() => {
            const trackingData = getMockTrackingData(orderCode);
            trackingBody.innerHTML = trackingData;
        }, 800);
        
        trackingModal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    // Fermer toutes les modales
    function closeAllModals() {
        orderDetailsModal.style.display = 'none';
        trackingModal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Données de démonstration pour les détails de commande
    function getMockOrderDetails(orderId) {
        return `
            <div class="order-details-content">
                <div class="detail-section">
                    <h3><i class="fas fa-info-circle"></i> Informations générales</h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Numéro de commande:</span>
                            <span class="detail-value">CMD20250123123456</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Date de commande:</span>
                            <span class="detail-value">23 Jan. 2025</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Statut:</span>
                            <span class="status-badge status-preparation">En préparation</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Mode de transport:</span>
                            <span class="detail-value"><i class="fas fa-plane"></i> Avion Express</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Livraison estimée:</span>
                            <span class="detail-value">30 Jan. 2025</span>
                        </div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h3><i class="fas fa-boxes"></i> Produits commandés</h3>
                    <div class="products-list">
                        <div class="product-item">
                            <div class="product-info">
                                <h4>Aspirateur sans fil</h4>
                                <div class="product-meta">
                                    <span class="quantity">Quantité: 1</span>
                                    <span class="price">45 000 FCFA</span>
                                </div>
                            </div>
                            <div class="product-total">45 000 FCFA</div>
                        </div>
                        <div class="product-item">
                            <div class="product-info">
                                <h4>Sac pour aspirateur</h4>
                                <div class="product-meta">
                                    <span class="quantity">Quantité: 2</span>
                                    <span class="price">5 000 FCFA</span>
                                </div>
                            </div>
                            <div class="product-total">10 000 FCFA</div>
                        </div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h3><i class="fas fa-money-bill-wave"></i> Détails financiers</h3>
                    <div class="financial-details">
                        <div class="amount-row">
                            <span>Prix Chine:</span>
                            <strong>55 000 FCFA</strong>
                        </div>
                        <div class="amount-row">
                            <span>Transport (Avion Express):</span>
                            <strong>16 500 FCFA</strong>
                        </div>
                        <div class="amount-row total">
                            <span>Total global:</span>
                            <strong>71 500 FCFA</strong>
                        </div>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h3><i class="fas fa-truck"></i> Livraison</h3>
                    <div class="shipping-details">
                        <div class="address-info">
                            <p><strong>Adresse de livraison:</strong></p>
                            <p>123 Avenue des Champs, Douala</p>
                            <p>Bonabéri, Cameroun</p>
                        </div>
                        <div class="contact-info">
                            <p><strong>Contact:</strong> +237 6 12 34 56 78</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    
    // Données de démonstration pour le suivi
    function getMockTrackingData(orderCode) {
        return `
            <div class="tracking-content">
                <div class="tracking-header">
                    <h3>Commande: ${orderCode}</h3>
                    <p class="tracking-estimated">Livraison estimée: <strong>30 Jan. 2025</strong></p>
                </div>
                
                <div class="tracking-timeline">
                    <div class="tracking-step active">
                        <div class="step-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="step-content">
                            <h4>Commande confirmée</h4>
                            <p>23 Jan. 2025 - 10:30</p>
                            <p>Votre commande a été confirmée</p>
                        </div>
                    </div>
                    
                    <div class="tracking-step active">
                        <div class="step-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="step-content">
                            <h4>En préparation</h4>
                            <p>24 Jan. 2025 - 09:15</p>
                            <p>Vos produits sont en cours de préparation en Chine</p>
                        </div>
                    </div>
                    
                    <div class="tracking-step current">
                        <div class="step-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="step-content">
                            <h4>En transit</h4>
                            <p>25 Jan. 2025 - En attente</p>
                            <p>Vos produits seront expédiés prochainement</p>
                        </div>
                    </div>
                    
                    <div class="tracking-step">
                        <div class="step-icon">
                            <i class="far fa-circle"></i>
                        </div>
                        <div class="step-content">
                            <h4>En douane</h4>
                            <p>À venir</p>
                            <p>Déclaration en douane au Cameroun</p>
                        </div>
                    </div>
                    
                    <div class="tracking-step">
                        <div class="step-icon">
                            <i class="far fa-circle"></i>
                        </div>
                        <div class="step-content">
                            <h4>Livraison</h4>
                            <p>30 Jan. 2025 - Estimé</p>
                            <p>Livraison à votre adresse</p>
                        </div>
                    </div>
                </div>
                
                <div class="tracking-info">
                    <p><i class="fas fa-info-circle"></i> <strong>Informations de suivi:</strong></p>
                    <p>Numéro de suivi: TRK-${orderCode.substring(3)}</p>
                    <p>Transporteur: WeBuy Express</p>
                    <p>Pour toute question: <a href="tel:+237677777777">+237 6 77 77 77 77</a></p>
                </div>
            </div>
        `;
    }
    
    // Animer les cartes de commande
    function animateOrderCards() {
        orderCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100 * index);
        });
    }
    
    // Gestion de l'impression
    if (printOrderBtn) {
        printOrderBtn.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            printOrderReceipt(orderId);
        });
    }
    
    // Fonction d'impression
    function printOrderReceipt(orderId) {
        // Récupérer les données de la commande
        const orderCard = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
        if (!orderCard) return;
        
        const orderCode = orderCard.querySelector('.order-code strong').textContent;
        const orderDate = orderCard.querySelector('.order-date').textContent;
        const orderTotal = orderCard.querySelector('.detail-row .detail-value').textContent;
        
        // Créer une fenêtre d'impression
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Reçu de commande - ${orderCode}</title>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        line-height: 1.6;
                        color: #333;
                        max-width: 800px;
                        margin: 0 auto;
                        padding: 20px;
                    }
                    
                    .receipt-header {
                        text-align: center;
                        margin-bottom: 30px;
                        border-bottom: 2px solid #4a6cf7;
                        padding-bottom: 20px;
                    }
                    
                    .receipt-header h1 {
                        color: #4a6cf7;
                        margin-bottom: 10px;
                    }
                    
                    .receipt-info {
                        margin-bottom: 30px;
                        padding: 20px;
                        background: #f8f9fa;
                        border-radius: 8px;
                    }
                    
                    .info-row {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 10px;
                    }
                    
                    .info-label {
                        font-weight: bold;
                        color: #6c757d;
                    }
                    
                    .receipt-footer {
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 1px solid #dee2e6;
                        text-align: center;
                        color: #6c757d;
                        font-size: 14px;
                    }
                    
                    @media print {
                        body {
                            padding: 0;
                        }
                        
                        .receipt-header {
                            border-bottom: none;
                        }
                        
                        @page {
                            margin: 20px;
                        }
                    }
                </style>
            </head>
            <body>
                <div class="receipt-header">
                    <h1>WeBuy</h1>
                    <p>Votre partenaire d'achat en Chine</p>
                </div>
                
                <div class="receipt-info">
                    <div class="info-row">
                        <span class="info-label">Numéro de commande:</span>
                        <span>${orderCode}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date de commande:</span>
                        <span>${orderDate}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Montant total:</span>
                        <span><strong>${orderTotal}</strong></span>
                    </div>
                </div>
                
                <p style="text-align: center; font-style: italic;">
                    Merci pour votre confiance !<br>
                    Ce document fait foi de votre commande.
                </p>
                
                <div class="receipt-footer">
                    <p>WeBuy - Simple, Rapide, Fiable</p>
                    <p>Contact: +237 6 77 77 77 77 | support@webuy.cm</p>
                    <p>Document généré le: ${new Date().toLocaleDateString('fr-FR')}</p>
                </div>
                
                <script>
                    window.onload = function() {
                        window.print();
                        setTimeout(function() {
                            window.close();
                        }, 1000);
                    }
                </script>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
    
    // Sauvegarder les préférences de filtre dans localStorage
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            localStorage.setItem('orderHistoryStatusFilter', this.value);
        });
        
        // Restaurer les préférences au chargement
        const savedFilter = localStorage.getItem('orderHistoryStatusFilter');
        if (savedFilter && statusFilter.querySelector(`option[value="${savedFilter}"]`)) {
            statusFilter.value = savedFilter;
        }
    }
    
    // Ajouter des raccourcis clavier
    document.addEventListener('keydown', function(event) {
        // Ctrl + F pour focus la recherche
        if ((event.ctrlKey || event.metaKey) && event.key === 'f') {
            event.preventDefault();
            if (searchInput) {
                searchInput.focus();
            }
        }
        
        // F5 pour rafraîchir
        if (event.key === 'F5') {
            event.preventDefault();
            if (refreshBtn) {
                refreshBtn.click();
            }
        }
    });
});