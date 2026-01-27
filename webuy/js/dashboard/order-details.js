/**
 * order-details.js
 * JavaScript pour la page des détails de commande
 */

// Initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page des détails de commande chargée');
    
    // Initialiser les composants
    initStatusBadge();
    initPrintFunctionality();
    initOrderActions();
    initTimeline();
    initPWA();
    initOfflineDetection();
    initAnimations();
    
    // Mettre à jour l'année dans le footer
    updateFooterYear();
});

// Initialisation du badge de statut
function initStatusBadge() {
    const statusBadge = document.querySelector('.status-badge');
    if (statusBadge) {
        statusBadge.addEventListener('click', function() {
            const status = this.querySelector('span').textContent;
            let message = '';
            
            switch(status) {
                case 'Préparation':
                    message = 'Votre commande est en cours de préparation en Chine. Durée estimée: 2-3 jours ouvrables.';
                    break;
                case 'En transit':
                    message = 'Votre commande est en route vers le Cameroun. Suivi disponible bientôt.';
                    break;
                case 'Livrée':
                    message = 'Votre commande a été livrée avec succès. Merci pour votre confiance !';
                    break;
                case 'Annulée':
                    message = 'Votre commande a été annulée. Contactez le support pour plus d\'informations.';
                    break;
                default:
                    message = `Statut: ${status}`;
            }
            
            showToast(message, 'info');
        });
    }
}

// Fonctionnalité d'impression
function initPrintFunctionality() {
    const printBtn = document.querySelector('.btn-info');
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.print();
        });
    }
}

// Actions de commande
function initOrderActions() {
    const cancelBtn = document.querySelector('.btn-danger');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const orderId = this.getAttribute('onclick').match(/\d+/)[0];
            confirmOrderCancellation(orderId);
        });
    }
}

// Confirmation d'annulation de commande
function confirmOrderCancellation(orderId) {
    currentOrderId = orderId;
    const modal = document.getElementById('cancelModal');
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    const modal = document.getElementById('cancelModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
    currentOrderId = null;
}

function cancelOrder() {
    if (!currentOrderId) return;
    
    showToast('Annulation en cours...', 'info');
    
    // Envoyer la requête d'annulation
    fetch(`../../php/orders/cancel-order.php?id=${currentOrderId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur réseau');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showToast('Commande annulée avec succès', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Erreur lors de l\'annulation', 'error');
        }
        closeModal();
    })
    .catch(error => {
        console.error('Erreur:', error);
        showToast('Erreur de connexion', 'error');
        closeModal();
    });
}

// Fermer le modal en cliquant en dehors
window.onclick = function(event) {
    const modal = document.getElementById('cancelModal');
    if (event.target == modal) {
        closeModal();
    }
}

// Fermer le modal avec la touche ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});

// Initialisation de la timeline
function initTimeline() {
    const timelineSteps = document.querySelectorAll('.timeline-step');
    
    timelineSteps.forEach((step, index) => {
        // Animation d'apparition
        step.style.opacity = '0';
        step.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            step.style.transition = 'all 0.5s ease';
            step.style.opacity = step.classList.contains('active') ? '1' : '0.6';
            step.style.transform = 'translateY(0)';
        }, 300 + (index * 200));
        
        // Animation au survol
        step.addEventListener('mouseenter', () => {
            if (step.classList.contains('active')) {
                step.style.transform = 'translateY(-5px)';
            }
        });
        
        step.addEventListener('mouseleave', () => {
            step.style.transform = 'translateY(0)';
        });
    });
}

// Initialisation PWA
function initPWA() {
    let deferredPrompt;
    
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        showInstallButton();
    });
    
    window.addEventListener('appinstalled', () => {
        console.log('PWA installé');
        showToast('Application installée avec succès !', 'success');
    });
}

// Bouton d'installation PWA
function showInstallButton() {
    if (window.matchMedia('(display-mode: standalone)').matches || 
        window.navigator.standalone === true) {
        return;
    }
    
    const installBtn = document.createElement('button');
    installBtn.id = 'install-pwa-btn';
    installBtn.className = 'install-pwa-btn';
    installBtn.innerHTML = '<i class="fas fa-download"></i> Installer l\'app';
    
    installBtn.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: var(--primary-orange, #f37021);
        color: white;
        border: none;
        padding: 14px 24px;
        border-radius: 12px;
        cursor: pointer;
        z-index: 1000;
        box-shadow: 0 4px 15px rgba(243, 112, 33, 0.4);
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        font-size: 0.95rem;
        animation: slideInRight 0.3s ease;
        transition: all 0.3s ease;
    `;
    
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
    
    installBtn.addEventListener('click', async () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            
            if (outcome === 'accepted') {
                console.log('Utilisateur a accepté l\'installation');
                installBtn.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => installBtn.remove(), 300);
            }
            deferredPrompt = null;
        }
    });
    
    document.body.appendChild(installBtn);
    
    setTimeout(() => {
        if (installBtn.parentNode) {
            installBtn.style.opacity = '0';
            installBtn.style.transform = 'translateY(20px)';
            installBtn.style.transition = 'opacity 0.5s, transform 0.5s';
            setTimeout(() => {
                if (installBtn.parentNode) {
                    installBtn.remove();
                }
            }, 500);
        }
    }, 10000);
}

// Détection hors ligne
function initOfflineDetection() {
    window.addEventListener('online', () => {
        showToast('Vous êtes de nouveau en ligne', 'success');
    });
    
    window.addEventListener('offline', () => {
        showToast('Vous êtes hors ligne. Les données peuvent ne pas être à jour.', 'warning');
    });
    
    if (!navigator.onLine) {
        setTimeout(() => {
            showToast('Vous êtes hors ligne. Les données peuvent ne pas être à jour.', 'warning');
        }, 1000);
    }
}

// Initialisation des animations
function initAnimations() {
    // Animation des éléments d'information
    const infoItems = document.querySelectorAll('.info-item');
    infoItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
    });
    
    // Animation des cartes
    const cards = document.querySelectorAll('.section-card, .info-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 300 + (index * 100));
    });
}

// Toasts
function showToast(message, type = 'info') {
    // Créer le toast
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    const typeColors = {
        'success': '#4CAF50',
        'error': '#f44336',
        'warning': '#ff9800',
        'info': '#2196F3'
    };
    
    const icons = {
        'success': 'fa-check-circle',
        'error': 'fa-exclamation-circle',
        'warning': 'fa-exclamation-triangle',
        'info': 'fa-info-circle'
    };
    
    toast.innerHTML = `
        <i class="fas ${icons[type] || 'fa-info-circle'}"></i>
        <span>${message}</span>
    `;
    
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 25px;
        border-radius: 8px;
        background: ${typeColors[type] || '#2196F3'};
        color: white;
        z-index: 9999;
        animation: slideIn 0.3s ease;
        max-width: 350px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 12px;
    `;
    
    // Animation
    const toastStyle = document.createElement('style');
    toastStyle.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(toastStyle);
    
    document.body.appendChild(toast);
    
    // Supprimer après 4 secondes
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 300);
    }, 4000);
    
    // Fermer au clic
    toast.addEventListener('click', () => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 300);
    });
}

// Mettre à jour l'année du footer
function updateFooterYear() {
    const copyrightElement = document.querySelector('.footer-copyright');
    if (copyrightElement) {
        const currentYear = new Date().getFullYear();
        copyrightElement.textContent = copyrightElement.textContent.replace(/\d{4}/, currentYear);
    }
}

// Simulation de suivi en temps réel (pour démonstration)
function initLiveTracking() {
    const transitStatus = document.querySelector('.status-transit');
    if (transitStatus) {
        // Simuler des mises à jour périodiques
        setInterval(() => {
            const now = new Date();
            const updateTime = now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
            
            // Mettre à jour l'affichage (simulation)
            console.log(`[${updateTime}] Suivi de commande: en transit`);
        }, 300000); // Toutes les 5 minutes
    }
}

// Pré-remplir les données pour le formulaire de contact
function initContactForm() {
    const contactLink = document.querySelector('a[href*="contact"]');
    if (contactLink) {
        contactLink.addEventListener('click', function(e) {
            if (this.href.includes('contact.html')) {
                e.preventDefault();
                
                // Stocker les informations de commande pour le formulaire de contact
                const orderData = {
                    orderId: '<?php echo $order_id; ?>',
                    orderCode: '<?php echo $order["order_code"] ?? ""; ?>',
                    product: '<?php echo $order["product_name"] ?? ""; ?>'
                };
                
                localStorage.setItem('orderContactData', JSON.stringify(orderData));
                window.location.href = this.href;
            }
        });
    }
}

// Export des fonctions pour utilisation externe
window.orderDetails = {
    confirmOrderCancellation,
    showToast,
    initLiveTracking
};

// Initialisation finale
setTimeout(() => {
    initLiveTracking();
    initContactForm();
    
    // Vérifier la taille de l'écran
    checkScreenSize();
    
    // Ajouter un gestionnaire pour le redimensionnement
    window.addEventListener('resize', checkScreenSize);
}, 1000);

function checkScreenSize() {
    const isMobile = window.innerWidth <= 768;
    
    // Ajuster les animations pour mobile
    const elements = document.querySelectorAll('.info-item, .section-card');
    elements.forEach(el => {
        if (isMobile) {
            el.style.transition = 'none';
        } else {
            el.style.transition = 'all 0.5s ease';
        }
    });
}

// Prévenir la fermeture accidentelle pendant l'annulation
let isCancelling = false;
window.addEventListener('beforeunload', (e) => {
    if (isCancelling) {
        e.preventDefault();
        e.returnValue = 'L\'annulation de la commande est en cours. Voulez-vous vraiment quitter ?';
        return e.returnValue;
    }
});