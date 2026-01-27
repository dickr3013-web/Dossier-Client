/**
 * script.js - Gestion de l'authentification et de l'interface WeBuy
 */

document.addEventListener('DOMContentLoaded', () => {

    const PASSWORD_PATTERN = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d\s])[A-Za-z\d\W]{8,}$/;

    // --- 1. FONCTIONS UTILITAIRES ---
    function displayMessage(elementId, message, isError = false) {
        const messageElement = document.getElementById(elementId);
        if (messageElement) {
            messageElement.textContent = message;
            messageElement.className = 'message-box'; 
            messageElement.style.display = 'block';
            messageElement.style.padding = '12px';
            messageElement.style.borderRadius = '8px';
            messageElement.style.marginTop = '15px';
            messageElement.style.fontSize = '0.9rem';
            messageElement.style.textAlign = 'center';

            if (isError) {
                messageElement.style.backgroundColor = '#fee2e2';
                messageElement.style.color = '#dc2626';
                messageElement.style.border = '1px solid #fca5a5';
            } else {
                messageElement.style.backgroundColor = '#f0fdf4';
                messageElement.style.color = '#16a34a';
                messageElement.style.border = '1px solid #bbf7d0';
            }
        }
    }

    // --- 2. CHARGEMENT DYNAMIQUE DES VILLES ---
    const citySelect = document.getElementById('city');
    if (citySelect) {
        citySelect.disabled = true;
        fetch('get_cities.php')
            .then(response => response.json())
            .then(data => {
                citySelect.innerHTML = '<option value="">Sélectionnez votre ville</option>';
                if (Array.isArray(data) && data.length > 0) {
                    data.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.name;
                        option.textContent = city.name;
                        citySelect.appendChild(option);
                    });
                    citySelect.disabled = false;
                }
            })
            .catch(() => {
                citySelect.innerHTML = '<option value="">Ville (chargement...)</option>';
            });
    }

    // --- 3. DÉTECTION OPÉRATEUR ---
    const phoneInput = document.getElementById('reg-phone');
    const operatorBadge = document.getElementById('operator-badge');

    if (phoneInput && operatorBadge) {
        phoneInput.addEventListener('input', function() {
            let val = this.value.replace(/\s/g, '');
            if (val.startsWith('+237')) val = val.substring(4);
            else if (val.startsWith('237')) val = val.substring(3);

            if (val.length >= 3) {
                if (/^6(9|5[5-9])/.test(val)) {
                    operatorBadge.textContent = "ORANGE";
                    operatorBadge.style.color = "#FF7900";
                } else if (/^6(7|8|5[0-4])/.test(val)) {
                    operatorBadge.textContent = "MTN";
                    operatorBadge.style.color = "#FFCC00";
                } else if (/^66/.test(val)) {
                    operatorBadge.textContent = "NEXTTEL";
                    operatorBadge.style.color = "#FF0000";
                } else {
                    operatorBadge.textContent = "";
                }
            } else {
                operatorBadge.textContent = "";
            }
        });
    }

    // --- 4. GESTION DE L'INSCRIPTION ---
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitButton = this.querySelector('button[type="submit"]');
            const password = document.getElementById('reg-password').value;
            const confirmPassword = document.getElementById('reg-confirm-password').value;
            const city = document.getElementById('city').value;
            const msgId = 'register-message';

            if (city === "") {
                displayMessage(msgId, "Veuillez choisir une ville.", true);
                return;
            }

            if (password !== confirmPassword) {
                displayMessage(msgId, "Les mots de passe ne sont pas identiques.", true);
                return;
            }

            if (!PASSWORD_PATTERN.test(password)) {
                displayMessage(msgId, "Sécurité : 8 caractères, 1 Maj, 1 chiffre et 1 symbole.", true);
                return;
            }

            submitButton.disabled = true;
            displayMessage(msgId, "Création du compte...", false);

            try {
                const response = await fetch('register.php', {
                    method: 'POST',
                    body: new FormData(this)
                });

                const text = await response.text();
                // Nettoyage de la réponse au cas où PHP renvoie des espaces avant le JSON
                const cleanJson = text.substring(text.indexOf('{'), text.lastIndexOf('}') + 1);
                const data = JSON.parse(cleanJson);

                if (data.status === 'success') {
                    displayMessage(msgId, data.message + " Redirection...", false);
                    setTimeout(() => { window.location.href = 'login.html?reg=success'; }, 2000);
                } else {
                    displayMessage(msgId, data.message, true);
                    submitButton.disabled = false;
                }
            } catch (error) {
                console.error(error);
                displayMessage(msgId, "Erreur de communication avec le serveur.", true);
                submitButton.disabled = false;
            }
        });
    }

    // --- 5. GESTION DE LA CONNEXION ---
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const submitButton = this.querySelector('button[type="submit"]');
            const msgId = 'login-message';
            
            submitButton.disabled = true;
            displayMessage(msgId, "Vérification...", false);

            try {
                const response = await fetch('login.php', {
                    method: 'POST',
                    body: new FormData(this)
                });

                const text = await response.text();
                const cleanJson = text.substring(text.indexOf('{'), text.lastIndexOf('}') + 1);
                const data = JSON.parse(cleanJson);

                if (data.status === 'success') {
                    displayMessage(msgId, "Connexion réussie !", false);
                    setTimeout(() => {
                        // Redirection vers Admin.1.php si c'est un admin, sinon vers le compte client
                        window.location.href = data.redirect || 'Admin.1.php';
                    }, 1000);
                } else {
                    displayMessage(msgId, data.message, true);
                    submitButton.disabled = false;
                }
            } catch (error) {
                displayMessage(msgId, "Erreur lors de la connexion.", true);
                submitButton.disabled = false;
            }
        });
    }

    // --- 6. VISIBILITÉ DU MOT DE PASSE ---
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            if (input) {
                input.type = input.type === 'password' ? 'text' : 'password';
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            }
        });
    });
});