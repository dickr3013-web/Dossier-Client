// my-order-list.js - JavaScript pour la page des commandes

// Activer les notifications
document.getElementById('activate-notifications').addEventListener('click', function() {
    const button = this;
    
    if (Notification.permission === 'default') {
        Notification.requestPermission().then(function(permission) {
            if (permission === 'granted') {
                button.textContent = 'Notifications activées';
                button.style.background = '#28a745';
                button.disabled = true;
                
                fetch('../../php/update_notification.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'notifications=1'
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        new Notification('WeBuy', {
                            body: 'Les notifications sont maintenant activées !',
                            icon: '../../images/Photos/Group 5.png'
                        });
                    } else {
                        console.error('Erreur serveur:', data.message);
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    alert('Erreur lors de l\'activation des notifications');
                });
            } else {
                alert('Vous avez bloqué les notifications. Veuillez les autoriser dans les paramètres de votre navigateur.');
            }
        });
    } else if (Notification.permission === 'granted') {
        alert('Les notifications sont déjà activées.');
    } else {
        alert('Les notifications sont bloquées. Veuillez les autoriser dans les paramètres de votre navigateur.');
    }
});

// Gestion des statuts de commande
document.querySelectorAll('.status-badge').forEach(function(badge) {
    badge.addEventListener('click', function() {
        const status = this.getAttribute('data-status');
        let message = '';
        
        switch(status) {
            case 'Préparation':
                message = 'Votre commande est en cours de préparation en Chine. Vous pouvez encore la modifier ou l\'annuler.';
                break;
            case 'En transit':
                message = 'Votre commande est en route vers le Cameroun.';
                break;
            case 'Livrée':
                message = 'Votre commande a été livrée avec succès.';
                break;
            case 'Annulée':
                message = 'Votre commande a été annulée.';
                break;
            default:
                message = 'Statut: ' + status;
        }
        
        alert(message);
    });
});

// Copier le lien de parrainage
function copyReferralLink() {
    const linkInput = document.getElementById('refLink');
    linkInput.select();
    linkInput.setSelectionRange(0, 99999);
    
    navigator.clipboard.writeText(linkInput.value).then(() => {
        // Montrer une notification au lieu d'une alert
        showToast('Lien de parrainage copié !', 'success');
    }).catch(err => {
        console.error('Erreur de copie:', err);
        showToast('Erreur lors de la copie', 'error');
    });
}

// Fonction pour afficher des toasts
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 8px;
        background: ${type === 'success' ? '#4CAF50' : '#f44336'};
        color: white;
        z-index: 9999;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Modal functions
const editModal = document.getElementById('editModal');
const editOrderForm = document.getElementById('editOrderForm');

function openEditModal(orderId) {
    console.log('Ouverture du modal pour la commande ID:', orderId);
    
    // Montrer un indicateur de chargement
    showLoading(true);
    
    // Récupérer les données de la commande via AJAX
    fetch(`../../php/orders/get-order-details.php?id=${orderId}`)
        .then(response => {
            // Vérifier si la réponse est du JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return response.text().then(text => {
                    console.error('Réponse non-JSON:', text.substring(0, 200));
                    throw new Error('Le serveur a retourné du HTML au lieu du JSON. Vérifiez le fichier get-order-details.php');
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Données reçues:', data);
            
            if (data.success && data.order) {
                const order = data.order;
                
                // Remplir le formulaire
                document.getElementById('edit_order_id').value = order.id;
                document.getElementById('edit_order_code').value = order.order_code;
                document.getElementById('edit_product').value = order.product_id || '';
                document.getElementById('edit_quantity').value = order.quantity;
                document.getElementById('edit_code').value = order.order_code;
                document.getElementById('edit_date').value = order.order_date;
                document.getElementById('edit_arrival').value = order.estimated_arrival;
                document.getElementById('edit_status').value = order.status;
                
                // Ouvrir le modal
                editModal.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Empêcher le défilement en arrière-plan
                
                // Scroller vers le haut du modal
                const modalBody = editModal.querySelector('.modal-body');
                if (modalBody) {
                    modalBody.scrollTop = 0;
                }
            } else {
                const errorMsg = data.message || 'Impossible de charger les données de la commande';
                console.error('Erreur:', errorMsg);
                showToast(errorMsg, 'error');
            }
        })
        .catch(error => {
            console.error('Erreur détaillée:', error);
            showToast('Erreur lors du chargement des données. Vérifiez la console (F12) pour plus de détails.', 'error');
        })
        .finally(() => {
            showLoading(false);
        });
}

function closeEditModal() {
    editModal.style.display = 'none';
    document.body.style.overflow = 'auto'; // Rétablir le défilement
}

// Indicateur de chargement
function showLoading(show) {
    let loader = document.getElementById('modal-loader');
    
    if (show && !loader) {
        loader = document.createElement('div');
        loader.id = 'modal-loader';
        loader.innerHTML = '<div class="spinner"></div>';
        loader.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255,255,255,0.9);
            padding: 20px;
            border-radius: 10px;
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        `;
        
        const spinner = loader.querySelector('.spinner');
        spinner.style.cssText = `
            border: 4px solid #f3f3f3;
            border-top: 4px solid #f37021;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        `;
        
        document.body.appendChild(loader);
        
        // Ajouter l'animation spin
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    } else if (!show && loader) {
        loader.remove();
    }
}

// Fermer le modal en cliquant en dehors
window.onclick = function(event) {
    if (event.target == editModal) {
        closeEditModal();
    }
}

// Fermer le modal avec la touche ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' && editModal.style.display === 'block') {
        closeEditModal();
    }
});

// Gestion de la soumission du formulaire
editOrderForm.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const orderId = formData.get('order_id');
    
    // Validation
    const quantity = formData.get('quantity');
    if (quantity < 1 || quantity > 100) {
        showToast('La quantité doit être entre 1 et 100', 'error');
        return;
    }
    
    // Afficher un indicateur de chargement
    const submitBtn = editOrderForm.querySelector('.btn-save');
    const originalText = submitBtn.textContent;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
    submitBtn.disabled = true;
    
    fetch('../../php/orders/update-order.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Vérifier si la réponse est du JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('Réponse non-JSON:', text.substring(0, 200));
                throw new Error('Le serveur a retourné du HTML au lieu du JSON. Vérifiez le fichier update-order.php');
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('Réponse de mise à jour:', data);
        
        if (data.success) {
            showToast('Commande modifiée avec succès !', 'success');
            closeEditModal();
            
            // Recharger la page après un court délai
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            const errorMsg = data.message || 'Impossible de modifier la commande';
            console.error('Erreur:', errorMsg);
            showToast(errorMsg, 'error');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        showToast('Erreur lors de la modification. Vérifiez la console (F12) pour plus de détails.', 'error');
    })
    .finally(() => {
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
});

// Confirmation de suppression
function confirmDelete(orderId) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette commande ? Cette action est irréversible.')) {
        // Redirection vers le script de suppression
        window.location.href = `../../php/orders/cancel-order.php?id=${orderId}`;
    }
}

// Mettre à jour le nombre de commandes dans le titre
if (typeof ORDER_COUNT !== 'undefined' && ORDER_COUNT > 0) {
    document.title = `Mes Commandes (${ORDER_COUNT}) - WeBuy`;
}

// Ajout des styles pour les animations de toast
const toastStyles = document.createElement('style');
toastStyles.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(toastStyles);

// Offline detection
window.addEventListener('online', () => {
    showToast('Vous êtes de nouveau en ligne', 'success');
});

window.addEventListener('offline', () => {
    showToast('Vous êtes hors ligne. Certaines fonctionnalités peuvent être limitées.', 'error');
});

// Amélioration du PWA: Ajouter à l'écran d'accueil
let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    // Empêcher le prompt automatique
    e.preventDefault();
    deferredPrompt = e;
    
    // Montrer un bouton d'installation
    showInstallButton();
});

function showInstallButton() {
    const installBtn = document.createElement('button');
    installBtn.id = 'install-pwa-btn';
    installBtn.innerHTML = '<i class="fas fa-download"></i> Installer l\'app';
    installBtn.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: #f37021;
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 8px;
        cursor: pointer;
        z-index: 1000;
        box-shadow: 0 4px 12px rgba(243, 112, 33, 0.3);
        display: flex;
        align-items: center;
        gap: 8px;
    `;
    
    installBtn.addEventListener('click', () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choiceResult) => {
                if (choiceResult.outcome === 'accepted') {
                    console.log('Utilisateur a accepté l\'installation');
                }
                deferredPrompt = null;
                installBtn.remove();
            });
        }
    });
    
    document.body.appendChild(installBtn);
    
    // Cacher après 10 secondes
    setTimeout(() => {
        if (installBtn.parentNode) {
            installBtn.style.opacity = '0';
            installBtn.style.transition = 'opacity 0.5s';
            setTimeout(() => installBtn.remove(), 500);
        }
    }, 10000);
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page des commandes chargée');
    
    // Vérifier la connexion internet
    if (!navigator.onLine) {
        showToast('Vous êtes hors ligne. Certaines fonctionnalités peuvent être limitées.', 'error');
    }
    
    // Mettre à jour l'année dans le footer
    const currentYear = new Date().getFullYear();
    const yearElement = document.querySelector('.footer-note p:last-child');
    if (yearElement) {
        yearElement.textContent = yearElement.textContent.replace('2025', currentYear);
    }
});