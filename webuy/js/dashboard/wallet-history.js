// Copier le lien de parrainage
function copyReferralLink() {
    const linkInput = document.getElementById('refLink');
    if (linkInput) {
        linkInput.select();
        linkInput.setSelectionRange(0, 99999);
        
        navigator.clipboard.writeText(linkInput.value).then(() => {
            // Afficher une notification stylée
            showNotification('Lien de parrainage copié avec succès!', 'success');
        }).catch(err => {
            showNotification('Erreur lors de la copie', 'error');
        });
    } else {
        showNotification('Le lien de parrainage n\'est pas disponible.', 'error');
    }
}

// Partager le lien de parrainage
function shareReferralLink() {
    const linkInput = document.getElementById('refLink');
    if (linkInput && navigator.share) {
        navigator.share({
            title: 'Rejoins-moi sur WeBuy',
            text: 'Commandez vos produits de Chine avec mon lien de parrainage et bénéficiez d\'avantages exclusifs!',
            url: linkInput.value
        }).then(() => {
            showNotification('Lien partagé avec succès!', 'success');
        }).catch(err => {
            copyReferralLink();
        });
    } else {
        copyReferralLink();
    }
}

// Afficher une notification stylée
function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        animation: slideIn 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 90%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    
    if (type === 'success') {
        notification.style.background = 'var(--success-color)';
        notification.innerHTML = `<i class="fas fa-check-circle"></i> ${message}`;
    } else {
        notification.style.background = 'var(--danger-color)';
        notification.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    }
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Animation pour les montants et statistiques au chargement
document.addEventListener('DOMContentLoaded', function() {
    // Animation pour les montants
    const amountCells = document.querySelectorAll('.amount-positive, .amount-negative');
    amountCells.forEach(cell => {
        cell.style.opacity = '0';
        cell.style.transform = 'translateX(-20px)';
        
        setTimeout(() => {
            cell.style.transition = 'all 0.5s ease';
            cell.style.opacity = '1';
            cell.style.transform = 'translateX(0)';
        }, 100);
    });
    
    // Animation pour les cartes de statistiques
    const statBoxes = document.querySelectorAll('.stat-box');
    statBoxes.forEach((box, index) => {
        box.style.opacity = '0';
        box.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            box.style.transition = 'all 0.5s ease';
            box.style.opacity = '1';
            box.style.transform = 'translateY(0)';
        }, 200 * index);
    });
    
    // Animation pour les lignes du tableau
    const tableRows = document.querySelectorAll('.history-table tbody tr');
    tableRows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateY(10px)';
        
        setTimeout(() => {
            row.style.transition = 'all 0.4s ease';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 100 * index);
    });
    
    // PWA Support - Install prompt
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        // Optionnel: Afficher un bouton d'installation
        const installButton = document.createElement('button');
        installButton.innerHTML = '<i class="fas fa-download"></i> Installer l\'app';
        installButton.className = 'btn-primary';
        installButton.style.margin = '10px auto';
        installButton.style.display = 'block';
        
        installButton.addEventListener('click', () => {
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choiceResult) => {
                if (choiceResult.outcome === 'accepted') {
                    showNotification('Application installée avec succès!', 'success');
                }
                deferredPrompt = null;
            });
        });
        
        const mainElement = document.querySelector('.dashboard-main');
        mainElement.appendChild(installButton);
    });
});