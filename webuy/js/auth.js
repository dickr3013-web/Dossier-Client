/**
 * auth.js - Gestion de l'authentification WeBuy - VERSION SPLIT LAYOUT
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeAuth();
});

function initializeAuth() {
    // Initialisation pour la page de login
    if (document.getElementById('login-form')) {
        initLoginForm();
    }
    
    // Initialisation pour la page d'inscription
    if (document.getElementById('register-form')) {
        initRegisterForm();
    }
    
    // Initialisation des toggles de mot de passe
    initPasswordToggles();
}

// ==================== LOGIN ====================

function initLoginForm() {
    const loginForm = document.getElementById('login-form');
    const loginMessage = document.getElementById('login-message');
    
    if (!loginForm) return;
    
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitButton = loginForm.querySelector('button[type="submit"]');
        const btnText = submitButton.querySelector('.btn-text');
        const btnLoading = submitButton.querySelector('.btn-loading');
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value.trim();
        
        // Validation basique
        if (!email || !password) {
            showMessage(loginMessage, 'Veuillez remplir tous les champs', 'error');
            return;
        }
        
        // Afficher l'état de chargement
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline';
        submitButton.disabled = true;
        showMessage(loginMessage, 'Connexion en cours...', 'info');
        
        try {
            const response = await fetch('./php/auth/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
            });
            
            const responseText = await response.text();
            
            // Vérifier si c'est une erreur PHP
            if (responseText.includes('<b>Fatal error</b>') || responseText.includes('<br />')) {
                console.error('PHP Error:', responseText);
                showMessage(loginMessage, 'Erreur serveur. Veuillez réessayer.', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
                return;
            }
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Raw response:', responseText);
                showMessage(loginMessage, 'Erreur serveur (format invalide).', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
                return;
            }
            
            if (data.status === 'success') {
                showMessage(loginMessage, 'Connexion réussie ! Redirection...', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || 'dashboard.html';
                }, 1500);
            } else {
                showMessage(loginMessage, data.message || 'Email ou mot de passe incorrect', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
            }
        } catch (error) {
            console.error('Network error:', error);
            showMessage(loginMessage, 'Erreur de connexion au serveur', 'error');
            resetButtonState(btnText, btnLoading, submitButton);
        }
    });
}

// ==================== REGISTER ====================

function initRegisterForm() {
    const registerForm = document.getElementById('register-form');
    const registerMessage = document.getElementById('register-message');
    
    if (!registerForm) return;
    
    // Charger les villes
    loadCities();
    
    // Configurer la validation
    setupPasswordValidation();
    
    // Détection opérateur téléphonique
    setupPhoneOperatorDetection();
    
    // Soumission du formulaire
    registerForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitButton = registerForm.querySelector('button[type="submit"]');
        const btnText = submitButton.querySelector('.btn-text');
        const btnLoading = submitButton.querySelector('.btn-loading');
        
        // Validation
        const validation = validateRegistrationForm();
        if (!validation.valid) {
            showMessage(registerMessage, validation.message, 'error');
            return;
        }
        
        // Afficher l'état de chargement
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline';
        submitButton.disabled = true;
        showMessage(registerMessage, 'Création du compte en cours...', 'info');
        
        try {
            const formData = new FormData(registerForm);
            
            const response = await fetch('./php/auth/register.php', {
                method: 'POST',
                body: formData
            });
            
            const responseText = await response.text();
            
            // Vérifier si c'est une erreur PHP
            if (responseText.includes('<b>Fatal error</b>') || responseText.includes('<br />')) {
                console.error('PHP Error:', responseText);
                showMessage(registerMessage, 'Erreur serveur. Veuillez réessayer.', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
                return;
            }
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Raw response:', responseText);
                showMessage(registerMessage, 'Erreur serveur (format invalide).', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
                return;
            }
            
            if (data.status === 'success') {
                showMessage(registerMessage, data.message + ' Redirection...', 'success');
                setTimeout(() => {
                    window.location.href = 'login.html?reg=success&code=' + (data.unique_code || '');
                }, 2000);
            } else {
                showMessage(registerMessage, data.message || 'Erreur lors de l\'inscription', 'error');
                resetButtonState(btnText, btnLoading, submitButton);
            }
        } catch (error) {
            console.error('Network error:', error);
            showMessage(registerMessage, 'Erreur de connexion au serveur', 'error');
            resetButtonState(btnText, btnLoading, submitButton);
        }
    });
}

// ==================== UTILITY FUNCTIONS ====================

function showMessage(element, message, type = 'info') {
    if (!element) return;
    
    element.textContent = message;
    element.className = 'message-box';
    element.style.display = 'block';
    
    switch(type) {
        case 'error':
            element.style.backgroundColor = '#fee2e2';
            element.style.color = '#dc2626';
            element.style.border = '1px solid #fca5a5';
            break;
        case 'success':
            element.style.backgroundColor = '#f0fdf4';
            element.style.color = '#16a34a';
            element.style.border = '1px solid #bbf7d0';
            break;
        default:
            element.style.backgroundColor = '#eff6ff';
            element.style.color = '#1d4ed8';
            element.style.border = '1px solid #bfdbfe';
    }
}

function initPasswordToggles() {
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            if (input) {
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
                this.title = isPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
            }
        });
    });
}

async function loadCities() {
    const citySelect = document.getElementById('city');
    if (!citySelect) return;
    
    citySelect.disabled = true;
    citySelect.innerHTML = '<option value="">Chargement des villes...</option>';
    
    try {
        const response = await fetch('./php/api/get_cities.php');
        const data = await response.json();
        
        citySelect.innerHTML = '<option value="">Sélectionnez votre ville</option>';
        if (Array.isArray(data) && data.length > 0) {
            data.forEach(city => {
                const option = document.createElement('option');
                option.value = city.id || city.name;
                option.textContent = city.name;
                citySelect.appendChild(option);
            });
            citySelect.disabled = false;
        } else {
            citySelect.innerHTML = '<option value="">Aucune ville disponible</option>';
        }
    } catch (error) {
        console.error('Erreur chargement villes:', error);
        citySelect.innerHTML = '<option value="">Erreur de chargement</option>';
    }
}

function setupPasswordValidation() {
    const passwordInput = document.getElementById('reg-password');
    const confirmInput = document.getElementById('reg-confirm-password');
    const strengthDiv = document.getElementById('password-strength');
    const matchDiv = document.getElementById('password-match');
    
    if (!passwordInput || !confirmInput) return;
    
    passwordInput.addEventListener('input', function() {
        const password = this.value;
        const strength = checkPasswordStrength(password);
        
        strengthDiv.textContent = strength.message;
        strengthDiv.style.color = strength.color;
    });
    
    confirmInput.addEventListener('input', function() {
        const password = passwordInput.value;
        const confirm = this.value;
        
        if (!confirm) {
            matchDiv.textContent = '';
            return;
        }
        
        if (password === confirm) {
            matchDiv.textContent = '✓ Les mots de passe correspondent';
            matchDiv.style.color = '#16a34a';
        } else {
            matchDiv.textContent = '✗ Les mots de passe ne correspondent pas';
            matchDiv.style.color = '#dc2626';
        }
    });
}

function checkPasswordStrength(password) {
    const hasMinLength = password.length >= 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumbers = /\d/.test(password);
    const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    let score = 0;
    if (hasMinLength) score++;
    if (hasUpperCase) score++;
    if (hasLowerCase) score++;
    if (hasNumbers) score++;
    if (hasSpecial) score++;
    
    switch(score) {
        case 0:
        case 1:
            return { message: 'Très faible', color: '#dc2626' };
        case 2:
            return { message: 'Faible', color: '#ea580c' };
        case 3:
            return { message: 'Moyen', color: '#ca8a04' };
        case 4:
            return { message: 'Fort', color: '#16a34a' };
        case 5:
            return { message: 'Très fort', color: '#059669' };
        default:
            return { message: '', color: '#6b7280' };
    }
}

function setupPhoneOperatorDetection() {
    const phoneInput = document.getElementById('reg-phone');
    const operatorBadge = document.getElementById('operator-badge');
    
    if (!phoneInput || !operatorBadge) return;
    
    phoneInput.addEventListener('input', function() {
        const phone = this.value.replace(/\D/g, '');
        
        if (phone.length >= 2) {
            const prefix = phone.substring(0, 2);
            let operator = '';
            let color = '';
            
            // Détection des opérateurs camerounais
            if (prefix === '65' || prefix === '66' || prefix === '67' || prefix === '68') {
                operator = 'ORANGE';
                color = '#ff6600';
            } else if (prefix === '69') {
                operator = 'MTN';
                color = '#ffcc00';
            } else if (prefix === '62') {
                operator = 'NEXTTEL';
                color = '#0000ff';
            } else {
                operator = '';
                color = '';
            }
            
            if (operator) {
                operatorBadge.textContent = operator;
                operatorBadge.style.backgroundColor = color;
                operatorBadge.style.color = 'white';
            } else {
                operatorBadge.textContent = '';
                operatorBadge.style.backgroundColor = '';
            }
        } else {
            operatorBadge.textContent = '';
            operatorBadge.style.backgroundColor = '';
        }
    });
}

function validateRegistrationForm() {
    const fullname = document.getElementById('reg-fullname').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const phone = document.getElementById('reg-phone').value.trim();
    const city = document.getElementById('city').value;
    const password = document.getElementById('reg-password').value;
    const confirmPassword = document.getElementById('reg-confirm-password').value;
    
    if (!fullname || !email || !phone || !city || !password || !confirmPassword) {
        return { valid: false, message: 'Veuillez remplir tous les champs obligatoires' };
    }
    
    // Validation email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        return { valid: false, message: 'Adresse email invalide' };
    }
    
    // Validation téléphone
    const phoneRegex = /^[0-9]{9}$/;
    const cleanPhone = phone.replace(/\D/g, '');
    if (!phoneRegex.test(cleanPhone)) {
        return { valid: false, message: 'Numéro de téléphone invalide (9 chiffres requis)' };
    }
    
    // Validation mot de passe
    if (password.length < 8) {
        return { valid: false, message: 'Le mot de passe doit contenir au moins 8 caractères' };
    }
    
    if (password !== confirmPassword) {
        return { valid: false, message: 'Les mots de passe ne correspondent pas' };
    }
    
    return { valid: true, message: '' };
}

function resetButtonState(btnText, btnLoading, submitButton) {
    if (btnText) btnText.style.display = 'inline';
    if (btnLoading) btnLoading.style.display = 'none';
    if (submitButton) submitButton.disabled = false;
}