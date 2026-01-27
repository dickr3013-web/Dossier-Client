/**
 * my-account-without-order.js
 * JavaScript pour le tableau de bord utilisateur avec 0 ou 1 commande
 */

// Initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Tableau de bord chargé');
    
    // Initialiser les composants
    initNotifications();
    initReferralSection();
    initActionButtons();
    initPWA();
    initOfflineDetection();
    
    // Mettre à jour l'année dans le footer
    updateFooterYear();
});

// Gestion des notifications
function initNotifications() {
    const activateBtn = document.getElementById('activate-btn');
    const showBtn = document.getElementById('show-btn');
    
    if (activateBtn) {
        activateBtn.addEventListener('click', handleActivateNotifications);
    }
    
    if (showBtn) {
        showBtn.addEventListener('click', handleShowNotifications);
    }
}

function handleActivateNotifications() {
    const button = this;
    
    if (Notification.permission === 'default') {
        Notification.requestPermission().then(function(permission) {
            if (permission === 'granted') {
                // Mettre à jour le bouton
                updateNotificationButton(button, true);
                
                // Enregistrer la préférence
                saveNotificationPreference();
                
                // Afficher une notification de test
                showNotification('Notifications activées', 'Vous recevrez désormais des notifications pour vos commandes.');
                
                // Afficher un message toast
                showToast('Notifications activées avec succès', 'success');
            } else {
                showToast('Notifications refusées. Vous pouvez les activer dans les paramètres du navigateur.', 'warning');
            }
        });
    } else if (Notification.permission === 'granted') {
        showToast('Les notifications sont déjà activées', 'info');
    } else {
        showToast('Les notifications sont bloquées. Veuillez les autoriser dans les paramètres de votre navigateur.', 'error');
    }
}

function handleShowNotifications() {
    // Simuler l'affichage des notifications
    showToast('Cette fonctionnalité est en cours de développement', 'info');
    
    // Animation du bouton
    const button = this;
    const originalText = button.textContent;
    button.textContent = 'Chargement...';
    button.disabled = true;
    
    setTimeout(() => {
        button.textContent = originalText;
        button.disabled = false;
    }, 1500);
}

function updateNotificationButton(button, activated) {
    if (activated) {
        button.innerHTML = '<i class="fas fa-bell"></i> Activées';
        button.style.background = '#28a745';
        button.disabled = true;
    } else {
        button.innerHTML = '<i class="fas fa-bell"></i> Activer';
        button.style.background = '';
        button.disabled = false;
    }
}

function saveNotificationPreference() {
    fetch('../../php/update_notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notifications=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Préférence de notification enregistrée');
        }
    })
    .catch(error => {
        console.error('Erreur lors de l\'enregistrement:', error);
    });
}

function showNotification(title, body) {
    if (Notification.permission === 'granted') {
        new Notification(title, {
            body: body,
            icon: '../../images/Photos/Group 5.png',
            badge: '../../images/icons/client-72.png'
        });
    }
}

// Section parrainage
function initReferralSection() {
    const referralSection = document.getElementById('referral-section');
    if (referralSection) {
        // Animation d'apparition
        setTimeout(() => {
            referralSection.style.opacity = '0';
            referralSection.style.transform = 'translateY(20px)';
            referralSection.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            
            setTimeout(() => {
                referralSection.style.opacity = '1';
                referralSection.style.transform = 'translateY(0)';
            }, 100);
        }, 300);
    }
}

// Copier le lien de parrainage
function copyReferralLink() {
    const linkInput = document.getElementById('refLink');
    
    if (!linkInput) {
        showToast('Élément non trouvé', 'error');
        return;
    }
    
    // Sélectionner le texte
    linkInput.select();
    linkInput.setSelectionRange(0, 99999);
    
    // Copier dans le presse-papier
    navigator.clipboard.writeText(linkInput.value).then(() => {
        showToast('Lien de parrainage copié !', 'success');
        
        // Animation du bouton
        const copyBtn = document.querySelector('.copy-btn');
        if (copyBtn) {
            const originalText = copyBtn.innerHTML;
            copyBtn.innerHTML = '<i class="fas fa-check"></i> Copié';
            copyBtn.style.background = '#28a745';
            
            setTimeout(() => {
                copyBtn.innerHTML = originalText;
                copyBtn.style.background = '';
            }, 2000);
        }
    }).catch(err => {
        console.error('Erreur de copie:', err);
        showToast('Erreur lors de la copie', 'error');
    });
}

// Gestion des boutons d'action
function initActionButtons() {
    const actionCards = document.querySelectorAll('.action-card');
    
    actionCards.forEach((card, index) => {
        // Animation au survol pour les écrans non tactiles
        if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
            });
        }
        
        // Animation d'apparition
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = `opacity 0.5s ease ${index * 0.1}s, transform 0.5s ease ${index * 0.1}s`;
        
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 + (index * 100));
    });
}

// Gestion PWA
function initPWA() {
    // Installation PWA
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', (e) => {
        // Empêcher le prompt automatique
        e.preventDefault();
        deferredPrompt = e;
        
        // Afficher le bouton d'installation
        showInstallButton();
    });
    
    // Service Worker
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.ready.then(registration => {
            console.log('Service Worker prêt');
            
            // Synchronisation en arrière-plan
            if ('sync' in registration) {
                console.log('Background Sync supporté');
            }
        });
    }
    
    // Installation hors ligne
    window.addEventListener('appinstalled', () => {
        console.log('PWA installé');
        showToast('Application installée avec succès !', 'success');
    });
}

function showInstallButton() {
    // Ne pas afficher le bouton si déjà installé
    if (window.matchMedia('(display-mode: standalone)').matches || 
        window.navigator.standalone === true) {
        return;
    }
    
    // Créer le bouton d'installation
    const installBtn = document.createElement('button');
    installBtn.id = 'install-pwa-btn';
    installBtn.className = 'install-pwa-btn';
    installBtn.innerHTML = '<i class="fas fa-download"></i> Installer l\'app';
    
    // Styles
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
    
    // Animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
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
    document.head.appendChild(style);
    
    // Gestion du clic
    installBtn.addEventListener('click', () => {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            
            deferredPrompt.userChoice.then((choiceResult) => {
                if (choiceResult.outcome === 'accepted') {
                    console.log('Utilisateur a accepté l\'installation');
                    installBtn.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => installBtn.remove(), 300);
                }
                deferredPrompt = null;
            });
        }
    });
    
    // Ajouter au DOM
    document.body.appendChild(installBtn);
    
    // Cacher automatiquement après 10 secondes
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
        showToast('Vous êtes hors ligne. Certaines fonctionnalités peuvent être limitées.', 'warning');
    });
    
    // Vérifier l'état initial
    if (!navigator.onLine) {
        setTimeout(() => {
            showToast('Vous êtes hors ligne. Certaines fonctionnalités peuvent être limitées.', 'warning');
        }, 1000);
    }
}

// Toasts
function showToast(message, type = 'info') {
    // Créer le toast
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    
    // Styles
    const typeColors = {
        'success': '#4CAF50',
        'error': '#f44336',
        'warning': '#ff9800',
        'info': '#2196F3'
    };
    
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
        gap: 10px;
    `;
    
    // Ajouter l'icône
    const icons = {
        'success': 'fa-check-circle',
        'error': 'fa-exclamation-circle',
        'warning': 'fa-exclamation-triangle',
        'info': 'fa-info-circle'
    };
    
    if (icons[type]) {
        const icon = document.createElement('i');
        icon.className = `fas ${icons[type]}`;
        toast.insertBefore(icon, toast.firstChild);
    }
    
    // Animation
    const toastStyle = document.createElement('style');
    toastStyle.textContent = `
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
    document.head.appendChild(toastStyle);
    
    // Ajouter au DOM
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

// Chargement paresseux des images
function lazyLoadImages() {
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    observer.unobserve(img);
                }
            });
        });
        
        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }
}

// Optimisation des performances
function optimizePerformance() {
    // Événements de défilement passifs
    document.addEventListener('touchstart', onTouchStart, { passive: true });
    document.addEventListener('touchmove', onTouchMove, { passive: true });
    
    // Préchargement des pages fréquemment visitées
    if ('connection' in navigator && navigator.connection.saveData === false) {
        const pagesToPrefetch = [
            '../../php/orders/new-order.php',
            'my-order-list.php',
            'account-settings.php'
        ];
        
        pagesToPrefetch.forEach(url => {
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = url;
            document.head.appendChild(link);
        });
    }
}

// Gestionnaires d'événements tactiles
function onTouchStart(e) {
    // Gestion du toucher
}

function onTouchMove(e) {
    // Gestion du défilement
}

// Support des gestes tactiles
function initTouchGestures() {
    let startX, startY;
    
    document.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
    }, { passive: true });
    
    document.addEventListener('touchend', (e) => {
        if (!startX || !startY) return;
        
        const endX = e.changedTouches[0].clientX;
        const endY = e.changedTouches[0].clientY;
        
        const diffX = endX - startX;
        const diffY = endY - startY;
        
        // Balayage horizontal (navigation)
        if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
            if (diffX > 0) {
                // Balayage vers la droite
                console.log('Balayage droit détecté');
            } else {
                // Balayage vers la gauche
                console.log('Balayage gauche détecté');
            }
        }
    }, { passive: true });
}

// Export des fonctions pour utilisation externe
window.dashboard = {
    copyReferralLink,
    showToast,
    initNotifications,
    initPWA
};

// Prévenir la fermeture accidentelle lors de la soumission
let formSubmitted = false;
window.addEventListener('beforeunload', (e) => {
    if (formSubmitted) {
        return;
    }
    
    // Vérifier si des formulaires ont des données non sauvegardées
    const forms = document.querySelectorAll('form');
    let hasUnsavedData = false;
    
    forms.forEach(form => {
        if (form.checkValidity && !form.checkValidity()) {
            hasUnsavedData = true;
        }
    });
    
    if (hasUnsavedData) {
        e.preventDefault();
        e.returnValue = 'Vous avez des modifications non sauvegardées. Voulez-vous vraiment quitter ?';
    }
});

// Initialiser le chargement paresseux et les performances
setTimeout(() => {
    lazyLoadImages();
    optimizePerformance();
    initTouchGestures();
}, 1000);