/**
 * account-settings.js
 * JavaScript pour la page des paramètres du compte
 */

// Initialisation quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Page des paramètres du compte chargée');
    
    // Initialiser les composants
    initFormValidation();
    initPasswordToggle();
    initPasswordStrength();
    initFormSubmission();
    initPWA();
    initOfflineDetection();
    initAnimations();
    
    // Mettre à jour l'année dans le footer
    updateFooterYear();
});

// Initialisation de la validation du formulaire
function initFormValidation() {
    const form = document.getElementById('settingsForm');
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        // Validation en temps réel
        field.addEventListener('blur', function() {
            validateField(this);
        });
        
        // Validation à la saisie
        field.addEventListener('input', function() {
            if (this.checkValidity()) {
                this.classList.add('valid');
                this.classList.remove('invalid');
            }
        });
    });
    
    // Validation spécifique pour le téléphone
    const phoneField = document.getElementById('phone');
    if (phoneField) {
        phoneField.addEventListener('input', function() {
            // N'autoriser que les chiffres
            this.value = this.value.replace(/\D/g, '');
            validatePhoneField(this);
        });
    }
}

// Validation d'un champ individuel
function validateField(field) {
    if (field.checkValidity()) {
        field.classList.add('valid');
        field.classList.remove('invalid');
        return true;
    } else {
        field.classList.add('invalid');
        field.classList.remove('valid');
        
        // Message d'erreur personnalisé
        let errorMessage = '';
        if (field.validity.valueMissing) {
            errorMessage = 'Ce champ est requis';
        } else if (field.validity.typeMismatch) {
            errorMessage = 'Veuillez entrer une valeur valide';
        } else if (field.validity.patternMismatch) {
            errorMessage = 'Format invalide';
        } else if (field.validity.tooShort) {
            errorMessage = `Minimum ${field.minLength} caractères`;
        }
        
        showFieldError(field, errorMessage);
        return false;
    }
}

// Validation spécifique pour le téléphone
function validatePhoneField(field) {
    const phoneRegex = /^[0-9]{9}$/;
    if (phoneRegex.test(field.value)) {
        field.classList.add('valid');
        field.classList.remove('invalid');
        return true;
    } else if (field.value) {
        field.classList.add('invalid');
        field.classList.remove('valid');
        showFieldError(field, 'Numéro invalide (9 chiffres requis)');
        return false;
    }
    return true;
}

// Afficher une erreur de champ
function showFieldError(field, message) {
    // Supprimer les messages d'erreur existants
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
    
    if (message) {
        const errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.textContent = message;
        errorElement.style.cssText = `
            color: var(--error-color);
            font-size: 0.85rem;
            margin-top: 5px;
            padding: 4px 8px;
            background: rgba(220, 53, 69, 0.1);
            border-radius: 4px;
        `;
        field.parentNode.appendChild(errorElement);
    }
}

// Initialisation du basculement de visibilité des mots de passe
function initPasswordToggle() {
    const passwordToggles = document.querySelectorAll('.password-toggle');
    
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (targetInput.type === 'password') {
                targetInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.setAttribute('aria-label', 'Masquer le mot de passe');
            } else {
                targetInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.setAttribute('aria-label', 'Afficher le mot de passe');
            }
        });
    });
}

// Initialisation de la vérification de la force du mot de passe
function initPasswordStrength() {
    const newPasswordField = document.getElementById('new_password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    if (newPasswordField) {
        newPasswordField.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
    }
    
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('input', checkPasswordMatch);
    }
}

// Vérifier la force du mot de passe
function checkPasswordStrength(password) {
    const strengthElement = document.getElementById('password-strength');
    if (!strengthElement) return;
    
    if (!password) {
        strengthElement.className = 'password-strength';
        strengthElement.textContent = '';
        return;
    }
    
    let strength = 0;
    let message = '';
    let className = '';
    
    // Vérifications
    if (password.length >= 8) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    switch(strength) {
        case 0:
        case 1:
            message = 'Faible';
            className = 'weak';
            break;
        case 2:
        case 3:
            message = 'Moyen';
            className = 'medium';
            break;
        case 4:
        case 5:
            message = 'Fort';
            className = 'strong';
            break;
    }
    
    strengthElement.textContent = `Force du mot de passe: ${message}`;
    strengthElement.className = `password-strength ${className} show`;
}

// Vérifier la correspondance des mots de passe
function checkPasswordMatch() {
    const newPassword = document.getElementById('new_password')?.value;
    const confirmPassword = document.getElementById('confirm_password')?.value;
    const matchElement = document.getElementById('password-match');
    
    if (!matchElement || !newPassword || !confirmPassword) return;
    
    if (newPassword === confirmPassword) {
        matchElement.textContent = 'Les mots de passe correspondent';
        matchElement.className = 'password-match match show';
    } else {
        matchElement.textContent = 'Les mots de passe ne correspondent pas';
        matchElement.className = 'password-match mismatch show';
    }
}

// Initialisation de la soumission du formulaire
function initFormSubmission() {
    const form = document.getElementById('settingsForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (!form || !submitBtn) return;
    
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Valider tous les champs
        const isValid = validateAllFields();
        if (!isValid) {
            showToast('Veuillez corriger les erreurs dans le formulaire', 'error');
            return;
        }
        
        // Validation spécifique des mots de passe
        const passwordValidation = validatePasswords();
        if (passwordValidation !== true) {
            showToast(passwordValidation, 'error');
            return;
        }
        
        // Confirmation avant envoi
        if (!await confirmChanges()) {
            return;
        }
        
        // Soumettre le formulaire
        submitForm();
    });
}

// Valider tous les champs
function validateAllFields() {
    const form = document.getElementById('settingsForm');
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
            if (field.id === 'phone' && !validatePhoneField(field)) {
                isValid = false;
            }
        }
    });
    
    return isValid;
}

// Validation spécifique des mots de passe
function validatePasswords() {
    const oldPassword = document.getElementById('old_password').value;
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Si un mot de passe est fourni, tous doivent être remplis
    if (oldPassword || newPassword || confirmPassword) {
        if (!oldPassword) {
            return 'Veuillez entrer votre ancien mot de passe';
        }
        
        if (!newPassword) {
            return 'Veuillez entrer le nouveau mot de passe';
        }
        
        if (!confirmPassword) {
            return 'Veuillez confirmer le nouveau mot de passe';
        }
        
        if (newPassword !== confirmPassword) {
            return 'Les mots de passe ne correspondent pas';
        }
        
        if (newPassword.length < 6) {
            return 'Le mot de passe doit contenir au moins 6 caractères';
        }
    }
    
    return true;
}

// Confirmation avant envoi
async function confirmChanges() {
    const fullname = document.getElementById('fullname').value;
    const phone = document.getElementById('phone').value;
    const city = document.getElementById('city').value;
    const hasPasswordChange = document.getElementById('old_password').value !== '';
    
    const confirmationMessage = `
        Confirmez-vous la mise à jour de vos informations ?
        
        📝 Informations personnelles:
        • Nom: ${fullname}
        • Téléphone: ${phone}
        • Ville: ${city}
        
        ${hasPasswordChange ? '🔑 Mot de passe: Oui (sera changé)' : '🔒 Mot de passe: Non (inchangé)'}
        
        ⚠️ Cette action ne peut pas être annulée.
    `;
    
    return confirm(confirmationMessage.trim());
}

// Soumission du formulaire
function submitForm() {
    const form = document.getElementById('settingsForm');
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    
    // Afficher un indicateur de chargement
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';
    submitBtn.disabled = true;
    
    // Désactiver temporairement la validation HTML5
    form.noValidate = true;
    
    // Soumettre le formulaire
    setTimeout(() => {
        form.submit();
    }, 1000);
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
        showToast('Vous êtes hors ligne. Les modifications seront synchronisées plus tard.', 'warning');
    });
    
    if (!navigator.onLine) {
        setTimeout(() => {
            showToast('Vous êtes hors ligne. Les modifications seront synchronisées plus tard.', 'warning');
        }, 1000);
    }
}

// Initialisation des animations
function initAnimations() {
    // Animation des groupes de formulaire
    const formGroups = document.querySelectorAll('.form-group');
    formGroups.forEach((group, index) => {
        group.style.animationDelay = `${index * 0.1}s`;
    });
    
    // Animation des statistiques
    const statItems = document.querySelectorAll('.stat-item');
    statItems.forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            item.style.transition = 'all 0.5s ease';
            item.style.opacity = '1';
            item.style.transform = 'translateY(0)';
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

// Sauvegarde automatique (facultatif)
function initAutoSave() {
    const form = document.getElementById('settingsForm');
    const fields = form.querySelectorAll('input:not([readonly]):not([type="password"])');
    
    let autoSaveTimer;
    
    fields.forEach(field => {
        field.addEventListener('input', () => {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(() => {
                saveDraft();
            }, 2000);
        });
    });
    
    // Restaurer le brouillon au chargement
    restoreDraft();
}

function saveDraft() {
    const form = document.getElementById('settingsForm');
    const formData = new FormData(form);
    const data = {};
    
    formData.forEach((value, key) => {
        if (key !== 'old_password' && key !== 'new_password' && key !== 'confirm_password') {
            data[key] = value;
        }
    });
    
    localStorage.setItem('accountSettingsDraft', JSON.stringify(data));
}

function restoreDraft() {
    const draft = localStorage.getItem('accountSettingsDraft');
    if (draft) {
        const data = JSON.parse(draft);
        Object.keys(data).forEach(key => {
            const field = document.querySelector(`[name="${key}"]`);
            if (field && !field.readOnly && field.type !== 'password') {
                field.value = data[key];
            }
        });
        
        // Supprimer le brouillon après restauration
        localStorage.removeItem('accountSettingsDraft');
    }
}

// Export des fonctions pour utilisation externe
window.accountSettings = {
    validateAllFields,
    showToast,
    initAutoSave
};

// Prévenir la fermeture accidentelle
window.addEventListener('beforeunload', (e) => {
    const form = document.getElementById('settingsForm');
    let hasUnsavedChanges = false;
    
    // Vérifier si des champs ont été modifiés
    const originalValues = {
        fullname: '<?php echo addslashes($fullname); ?>',
        phone: '<?php echo addslashes($phone); ?>',
        city: '<?php echo addslashes($city); ?>'
    };
    
    if (form) {
        const currentFullname = form.fullname.value;
        const currentPhone = form.phone.value;
        const currentCity = form.city.value;
        
        if (currentFullname !== originalValues.fullname ||
            currentPhone !== originalValues.phone ||
            currentCity !== originalValues.city ||
            form.old_password.value ||
            form.new_password.value ||
            form.confirm_password.value) {
            hasUnsavedChanges = true;
        }
    }
    
    if (hasUnsavedChanges) {
        e.preventDefault();
        e.returnValue = 'Vous avez des modifications non sauvegardées. Voulez-vous vraiment quitter ?';
        return e.returnValue;
    }
});

// Initialisation finale
setTimeout(() => {
    initAutoSave();
    
    // Vérifier la taille de l'écran
    checkScreenSize();
    
    // Ajouter un gestionnaire pour le redimensionnement
    window.addEventListener('resize', checkScreenSize);
}, 1000);

function checkScreenSize() {
    const isMobile = window.innerWidth <= 768;
    const formControls = document.querySelectorAll('.form-control');
    
    formControls.forEach(control => {
        if (isMobile) {
            control.style.fontSize = '16px'; // Évite le zoom sur iOS
        } else {
            control.style.fontSize = '';
        }
    });
}