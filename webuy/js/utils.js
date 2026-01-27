/**
 * utils.js - Fonctions utilitaires pour WeBuy
 */

/**
 * Affiche un message dans l'interface
 * @param {string} elementId - ID de l'élément HTML
 * @param {string} message - Message à afficher
 * @param {boolean} isError - Si true, style d'erreur
 */
function displayMessage(elementId, message, isError = false) {
    const element = document.getElementById(elementId);
    if (!element) {
        console.warn(`Élément ${elementId} non trouvé`);
        return;
    }

    element.textContent = message;
    element.className = 'message-box';
    element.style.display = 'block';
    element.style.padding = '12px';
    element.style.borderRadius = '8px';
    element.style.marginTop = '15px';
    element.style.fontSize = '0.9rem';
    element.style.textAlign = 'center';

    if (isError) {
        element.style.backgroundColor = '#fee2e2';
        element.style.color = '#dc2626';
        element.style.border = '1px solid #fca5a5';
    } else {
        element.style.backgroundColor = '#f0fdf4';
        element.style.color = '#16a34a';
        element.style.border = '1px solid #bbf7d0';
    }
}

/**
 * Formate un numéro de téléphone camerounais
 * @param {string} phone - Numéro de téléphone
 * @returns {string} Numéro formaté
 */
function formatPhoneNumber(phone) {
    let cleaned = phone.replace(/\D/g, '');
    
    // Si le numéro commence par +237 ou 237
    if (cleaned.startsWith('237')) {
        cleaned = cleaned.substring(3);
    }
    
    // Ajoute le préfixe 6 si nécessaire
    if (!cleaned.startsWith('6') && cleaned.length === 8) {
        cleaned = '6' + cleaned;
    }
    
    // Format: 6XX XX XX XX
    if (cleaned.length === 9) {
        return cleaned.replace(/(\d{2})(\d{3})(\d{2})(\d{2})/, '$1 $2 $3 $4');
    }
    
    return phone;
}

/**
 * Détecte l'opérateur téléphonique camerounais
 * @param {string} phone - Numéro de téléphone
 * @returns {Object} {operator: string, color: string}
 */
function detectOperator(phone) {
    let cleaned = phone.replace(/\D/g, '');
    
    if (cleaned.startsWith('237')) {
        cleaned = cleaned.substring(3);
    }
    
    if (cleaned.startsWith('6')) {
        const prefix = cleaned.substring(0, 3);
        
        // Orange: 69, 655-659
        if (prefix.startsWith('69') || /^65[5-9]/.test(prefix)) {
            return {
                operator: 'ORANGE',
                color: '#FF7900'
            };
        }
        
        // MTN: 67, 68, 650-654
        if (prefix.startsWith('67') || prefix.startsWith('68') || /^65[0-4]/.test(prefix)) {
            return {
                operator: 'MTN',
                color: '#FFCC00'
            };
        }
        
        // Nexttel: 66
        if (prefix.startsWith('66')) {
            return {
                operator: 'NEXTTEL',
                color: '#FF0000'
            };
        }
    }
    
    return {
        operator: '',
        color: '#666'
    };
}

/**
 * Valide une adresse email
 * @param {string} email - Adresse email à valider
 * @returns {boolean} True si l'email est valide
 */
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Valide un mot de passe selon les critères de sécurité
 * @param {string} password - Mot de passe à valider
 * @returns {Object} {valid: boolean, message: string}
 */
function validatePassword(password) {
    const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])[A-Za-z\d\W]{8,}$/;
    
    if (password.length < 8) {
        return {
            valid: false,
            message: 'Le mot de passe doit contenir au moins 8 caractères'
        };
    }
    
    if (!/[A-Z]/.test(password)) {
        return {
            valid: false,
            message: 'Le mot de passe doit contenir au moins une majuscule'
        };
    }
    
    if (!/\d/.test(password)) {
        return {
            valid: false,
            message: 'Le mot de passe doit contenir au moins un chiffre'
        };
    }
    
    if (!/[^A-Za-z0-9]/.test(password)) {
        return {
            valid: false,
            message: 'Le mot de passe doit contenir au moins un symbole'
        };
    }
    
    return {
        valid: true,
        message: 'Mot de passe valide'
    };
}

/**
 * Formate un montant en FCFA
 * @param {number} amount - Montant à formater
 * @returns {string} Montant formaté
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0
    }).format(amount);
}

/**
 * Génère un identifiant unique
 * @param {number} length - Longueur de l'ID
 * @returns {string} ID unique
 */
function generateUniqueId(length = 8) {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let result = '';
    
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    
    return result;
}

/**
 * Redirige vers une URL avec un délai
 * @param {string} url - URL de destination
 * @param {number} delay - Délai en millisecondes
 */
function redirectWithDelay(url, delay = 1000) {
    setTimeout(() => {
        window.location.href = url;
    }, delay);
}

/**
 * Affiche une notification temporaire
 * @param {string} message - Message à afficher
 * @param {string} type - Type de notification (success, error, warning, info)
 * @param {number} duration - Durée d'affichage en ms
 */
function showNotification(message, type = 'info', duration = 3000) {
    // Crée l'élément de notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)}"></i>
        <span>${message}</span>
    `;
    
    // Styles de base
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.padding = '15px 20px';
    notification.style.borderRadius = '8px';
    notification.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    notification.style.zIndex = '9999';
    notification.style.display = 'flex';
    notification.style.alignItems = 'center';
    notification.style.gap = '10px';
    notification.style.fontSize = '0.9rem';
    notification.style.fontWeight = '500';
    notification.style.animation = 'slideIn 0.3s ease-out';
    
    // Styles selon le type
    const styles = {
        success: {
            backgroundColor: '#f0fdf4',
            color: '#16a34a',
            border: '1px solid #bbf7d0'
        },
        error: {
            backgroundColor: '#fee2e2',
            color: '#dc2626',
            border: '1px solid #fca5a5'
        },
        warning: {
            backgroundColor: '#fef3c7',
            color: '#d97706',
            border: '1px solid #fde68a'
        },
        info: {
            backgroundColor: '#dbeafe',
            color: '#1d4ed8',
            border: '1px solid #bfdbfe'
        }
    };
    
    Object.assign(notification.style, styles[type] || styles.info);
    
    // Ajoute l'animation CSS si elle n'existe pas
    if (!document.getElementById('notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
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
        document.head.appendChild(style);
    }
    
    // Ajoute la notification au DOM
    document.body.appendChild(notification);
    
    // Supprime la notification après la durée spécifiée
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, duration);
}

/**
 * Retourne l'icône appropriée selon le type de notification
 */
function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

/**
 * Stocke un élément dans le localStorage avec expiration
 * @param {string} key - Clé de stockage
 * @param {any} value - Valeur à stocker
 * @param {number} ttl - Temps de vie en millisecondes
 */
function setWithExpiry(key, value, ttl) {
    const now = new Date();
    const item = {
        value: value,
        expiry: now.getTime() + ttl
    };
    localStorage.setItem(key, JSON.stringify(item));
}

/**
 * Récupère un élément du localStorage avec expiration
 * @param {string} key - Clé de récupération
 * @returns {any|null} Valeur stockée ou null si expirée
 */
function getWithExpiry(key) {
    const itemStr = localStorage.getItem(key);
    
    if (!itemStr) {
        return null;
    }
    
    const item = JSON.parse(itemStr);
    const now = new Date();
    
    if (now.getTime() > item.expiry) {
        localStorage.removeItem(key);
        return null;
    }
    
    return item.value;
}

/**
 * Débogueur simplifié pour le développement
 * @param {string} module - Nom du module
 * @param {string} message - Message de debug
 * @param {any} data - Données à afficher
 */
function debug(module, message, data = null) {
    if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
        console.log(`[${module}] ${message}`, data || '');
    }
}

// Export pour les modules (si utilisation avec modules ES6)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        displayMessage,
        formatPhoneNumber,
        detectOperator,
        validateEmail,
        validatePassword,
        formatCurrency,
        generateUniqueId,
        redirectWithDelay,
        showNotification,
        setWithExpiry,
        getWithExpiry,
        debug
    };
}