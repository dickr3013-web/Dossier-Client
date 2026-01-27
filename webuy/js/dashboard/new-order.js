// Gestion du panier avec AJAX
document.addEventListener('DOMContentLoaded', function() {
    console.log('Script new-order.js chargé');
    
    const cartLink = document.querySelector('.cart-link');
    const cartSidebar = document.querySelector('.cart-sidebar');
    const closeCart = document.querySelector('.close-cart');
    const cartOverlay = document.querySelector('.cart-overlay');
    
    // Fonction pour ouvrir le panier
    function openCart() {
        cartSidebar.classList.add('active');
        if (cartOverlay) {
            cartOverlay.style.display = 'block';
        }
        document.body.style.overflow = 'hidden';
    }
    
    // Fonction pour fermer le panier
    function closeCartSidebar() {
        cartSidebar.classList.remove('active');
        if (cartOverlay) {
            cartOverlay.style.display = 'none';
        }
        document.body.style.overflow = 'auto';
    }
    
    // Ouvrir le panier
    if (cartLink) {
        cartLink.addEventListener('click', function(e) {
            e.preventDefault();
            openCart();
        });
    }
    
    // Fermer le panier
    if (closeCart) {
        closeCart.addEventListener('click', closeCartSidebar);
    }
    
    if (cartOverlay) {
        cartOverlay.addEventListener('click', closeCartSidebar);
    }
    
    // Fermer avec la touche Échap
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && cartSidebar.classList.contains('active')) {
            closeCartSidebar();
        }
    });
    
    // Fonction pour envoyer une requête AJAX
    function sendAjaxRequest(action, data, callback) {
        const formData = new FormData();
        formData.append('action', action);
        
        for (const key in data) {
            formData.append(key, data[key]);
        }
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(result => {
            if (callback) callback(result);
            if (result.success) {
                updateCartDisplay();
            }
        })
        .catch(error => {
            console.error('Erreur AJAX:', error);
            showModal('Erreur', 'Une erreur est survenue. Veuillez réessayer.');
        });
    }
    
    // Fonction pour formater le prix
    function formatPrice(amount) {
        return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Fonction pour mettre à jour l'affichage du panier
    function updateCartDisplay() {
        // Recharger la page pour mettre à jour les données depuis la session
        location.reload();
    }
    
    // Fonction pour mettre à jour le bouton d'ajout au panier
    function updateAddToCartButton(productId, quantity) {
        const button = document.querySelector(`.btn-add-to-cart[data-product-id="${productId}"]`);
        if (button) {
            if (quantity > 0) {
                button.classList.add('in-cart');
                button.innerHTML = `<i class="fas fa-check"></i> Déjà ${quantity} au panier`;
            } else {
                button.classList.remove('in-cart');
                button.innerHTML = `<i class="fas fa-cart-plus"></i> Ajouter`;
            }
        }
    }
    
    // Fonction pour afficher le modal
    function showModal(title, message) {
        const modal = document.getElementById('successModal');
        if (modal) {
            document.getElementById('modal-title').textContent = title;
            document.getElementById('modal-message').textContent = message;
            modal.style.display = 'flex';
            
            setTimeout(() => {
                if (modal.style.display === 'flex') {
                    modal.style.display = 'none';
                }
            }, 3000);
        }
    }
    
    // Gestion des boutons de quantité sur les produits
    document.addEventListener('click', function(e) {
        // Boutons +/- sur les produits
        if (e.target.closest('.product-actions .qty-btn')) {
            const button = e.target.closest('.qty-btn');
            const productId = button.dataset.productId;
            const input = document.querySelector(`#qty-${productId}`);
            
            if (input) {
                let value = parseInt(input.value) || 1;
                
                if (button.classList.contains('plus')) {
                    value++;
                } else if (button.classList.contains('minus') && value > 1) {
                    value--;
                }
                
                input.value = value;
            }
        }
        
        // Boutons d'ajout au panier sur les produits
        if (e.target.closest('.btn-add-to-cart') && !e.target.closest('.btn-add-to-cart').classList.contains('in-cart')) {
            const button = e.target.closest('.btn-add-to-cart');
            const productId = button.dataset.productId;
            const productName = button.dataset.productName;
            const productPrice = button.dataset.productPrice;
            const productImage = button.dataset.productImage;
            const quantityInput = document.querySelector(`#qty-${productId}`);
            const quantity = parseInt(quantityInput.value) || 1;
            
            // Désactiver le bouton pendant l'ajout
            button.disabled = true;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ajout...';
            
            // Envoyer la requête AJAX
            sendAjaxRequest('add_to_cart', {
                product_id: productId,
                quantity: quantity
            }, function(result) {
                if (result.success) {
                    // Mettre à jour le bouton
                    updateAddToCartButton(productId, quantity);
                    showModal('Succès', 'Produit ajouté au panier');
                    
                    // Réinitialiser la quantité à 1
                    if (quantityInput) {
                        quantityInput.value = 1;
                    }
                } else {
                    button.disabled = false;
                    button.innerHTML = originalText;
                    showModal('Erreur', result.message || 'Erreur lors de l\'ajout au panier');
                }
            });
        }
    });
    
    // Gestion des actions dans le panier
    document.addEventListener('click', function(e) {
        // Boutons de quantité dans le panier
        if (e.target.closest('.cart-item-quantity .qty-btn')) {
            const button = e.target.closest('.qty-btn');
            const cartItem = button.closest('.cart-item');
            const productId = cartItem.dataset.productId;
            const input = cartItem.querySelector('.qty-input');
            let quantity = parseInt(input.value) || 1;
            
            if (button.dataset.action === 'increase') {
                quantity++;
            } else if (button.dataset.action === 'decrease' && quantity > 1) {
                quantity--;
            }
            
            input.value = quantity;
            
            // Mettre à jour via AJAX
            sendAjaxRequest('update_cart', {
                product_id: productId,
                quantity: quantity
            }, function(result) {
                if (result.success) {
                    // Mettre à jour l'affichage du total de l'article
                    const priceElement = cartItem.querySelector('.cart-item-price');
                    if (priceElement) {
                        const priceText = priceElement.textContent.replace(/[^0-9]/g, '');
                        const price = parseInt(priceText) || 0;
                        const itemTotal = price * quantity;
                        const totalElement = cartItem.querySelector('.item-total');
                        if (totalElement) {
                            totalElement.textContent = formatPrice(itemTotal) + ' FCFA';
                        }
                    }
                    
                    // Mettre à jour le bouton sur le produit
                    updateAddToCartButton(productId, quantity);
                }
            });
        }
        
        // Boutons de suppression dans le panier
        if (e.target.closest('.remove-item')) {
            const button = e.target.closest('.remove-item');
            const productId = button.dataset.productId;
            
            if (confirm('Voulez-vous vraiment retirer ce produit du panier?')) {
                sendAjaxRequest('remove_from_cart', {
                    product_id: productId
                }, function(result) {
                    if (result.success) {
                        // Mettre à jour le bouton sur le produit
                        updateAddToCartButton(productId, 0);
                        showModal('Succès', 'Produit retiré du panier');
                    }
                });
            }
        }
    });
    
    // Gestion des changements d'input dans le panier
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('qty-input') && e.target.closest('.cart-item')) {
            const input = e.target;
            const cartItem = input.closest('.cart-item');
            const productId = cartItem.dataset.productId;
            const quantity = parseInt(input.value) || 1;
            
            if (quantity < 1) {
                input.value = 1;
                return;
            }
            
            sendAjaxRequest('update_cart', {
                product_id: productId,
                quantity: quantity
            }, function(result) {
                if (result.success) {
                    // Mettre à jour l'affichage du total de l'article
                    const priceElement = cartItem.querySelector('.cart-item-price');
                    if (priceElement) {
                        const priceText = priceElement.textContent.replace(/[^0-9]/g, '');
                        const price = parseInt(priceText) || 0;
                        const itemTotal = price * quantity;
                        const totalElement = cartItem.querySelector('.item-total');
                        if (totalElement) {
                            totalElement.textContent = formatPrice(itemTotal) + ' FCFA';
                        }
                    }
                    
                    // Mettre à jour le bouton sur le produit
                    updateAddToCartButton(productId, quantity);
                }
            });
        }
    });
    
    // Animation des cartes produit
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * index);
    });
    
    console.log('Panier initialisé');
});