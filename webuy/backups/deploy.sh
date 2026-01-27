#!/bin/bash

# Script de déploiement pour WeBuy

echo "=== Déploiement WeBuy ==="

# 1. Vérifier les dépendances
echo "1. Vérification des dépendances..."
if ! command -v php &> /dev/null; then
    echo "Erreur: PHP n'est pas installé"
    exit 1
fi

# 2. Créer la structure de dossiers
echo "2. Création de la structure..."
mkdir -p _sessions
mkdir -p images/Photos
mkdir -p css
mkdir -p js/modules
mkdir -p php/{auth,orders,api,config,includes}
mkdir -p pages/{dashboard,orders,account,includes}

# 3. Définir les permissions
echo "3. Configuration des permissions..."
chmod 755 _sessions
chmod 644 *.html *.php

# 4. Vérifier la base de données
echo "4. Vérification de la base de données..."
if mysql -u root -e "USE cgepolde_webuy_db" 2>/dev/null; then
    echo "✓ Base de données existante"
else
    echo "⚠ Base de données non trouvée"
    echo "Exécutez le script SQL pour créer la base de données"
fi

# 5. Démarrage du serveur
echo "5. Démarrage du serveur de développement..."
echo "Le site est accessible à: http://localhost:8000"
echo "Appuyez sur Ctrl+C pour arrêter"
php -S localhost:8000