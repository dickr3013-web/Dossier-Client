document.addEventListener('DOMContentLoaded', function() {
    const settingsForm = document.querySelector('.settings-form');
    
    if (settingsForm) {
        // --- GESTION DU CHANGEMENT DE MOT DE PASSE ---
        
        settingsForm.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('password_new').value;
            const confirmPassword = document.getElementById('password_confirm').value;
            const oldPassword = document.getElementById('password_old').value;
            
            // Si l'utilisateur a rempli un champ de mot de passe, il doit remplir les trois
            if (newPassword || confirmPassword || oldPassword) {
                let error = false;
                
                // 1. Vérification de l'ancien mot de passe
                if (oldPassword.length === 0) {
                    alert("Veuillez saisir votre Ancien mot de passe pour effectuer un changement.");
                    document.getElementById('password_old').focus();
                    error = true;
                }
                
                // 2. Vérification des nouveaux mots de passe
                if (!error && newPassword.length < 6) {
                    alert("Le nouveau mot de passe doit contenir au moins 6 caractères.");
                    document.getElementById('password_new').focus();
                    error = true;
                }
                
                // 3. Vérification de la confirmation
                if (!error && newPassword !== confirmPassword) {
                    alert("Le Nouveau mot de passe et la Confirmation ne correspondent pas.");
                    document.getElementById('password_confirm').focus();
                    error = true;
                }
                
                if (error) {
                    e.preventDefault(); // Empêche l'envoi du formulaire s'il y a une erreur
                }
            }
            
            // Note: La validation côté serveur est essentielle pour la sécurité,
            // y compris la vérification de l'ancien mot de passe.
        });

        // --- GESTION DU LIEN RETOUR (Annuler dans les actions) ---
        // Ajout d'un écouteur pour s'assurer que le bouton Annuler fonctionne bien
        const cancelButton = document.querySelector('.btn-cancel-action');
        if (cancelButton) {
            cancelButton.addEventListener('click', function(e) {
                // Cette action est gérée par href="javascript:history.back()"
                // mais si le formulaire est modifié, on pourrait demander confirmation
                /*
                if (confirm("Voulez-vous vraiment annuler les modifications non sauvegardées ?")) {
                    // history.back()
                } else {
                    e.preventDefault();
                }
                */
            });
        }
    }
});