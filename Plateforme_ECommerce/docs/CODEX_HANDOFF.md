# Transmission principale — Projet Helpz

Dernière analyse du code : 26 août 2026.

Ce document est le point d’entrée d’un nouveau Codex. Lire aussi `../AGENTS.md`, `current-state.md`, `architecture.md`, `decisions.md` et `todo.md` avant de modifier le projet.

## 1. Ce qu’est le projet

Helpz est une plateforme locale multi-boutique et multi-rôle destinée au commerce social. Une API Laravel unique partage une même base de données entre plusieurs interfaces React :

- Superadmin Helpz;
- administrateur de boutique;
- site client d’une boutique;
- vendeuse / sous-admin ventes;
- gestionnaire de stocks;
- livreur certifié;
- Landing Page publique.

Des maquettes existent aussi pour des rôles futurs liés au restaurant, à la comptabilité, à la livraison et aux fournisseurs. Leur présence ne signifie pas qu’un frontend fonctionnel existe.

## 2. Objectif du produit

Le produit doit permettre :

- l’inscription publique d’une boutique, d’un restaurant ou d’un livreur;
- la vérification manuelle des dossiers par le Superadmin;
- la création d’un sous-site par boutique avec branding et données propres;
- la gestion des produits, stocks, clients, commandes, dépenses, wallets et abonnements;
- la vente sociale : une vendeuse négocie et saisit manuellement le prix réellement convenu avec le client;
- l’affectation d’un livreur disponible selon quartier, micro-zone et tarif;
- le suivi public et le paiement d’une commande;
- le travail du livreur depuis une URL individuelle stable.

## 3. État actuel

Le socle applicatif est présent localement et sept frontends React sont configurés. Le backend Laravel central expose les routes des rôles actifs, les migrations locales sont toutes exécutées et une suite de tests métier existe.

Cependant, le transfert Git n’est pas encore complet :

- la racine Git est `Dossier Client/`, un niveau au-dessus de ce projet;
- aucun fichier applicatif de `Plateforme_ECommerce/` n’était suivi au début du handoff;
- `origin/master` ne contient aucun fichier Helpz;
- le projet voisin `../webuy` a de nombreuses modifications locales sans rapport;
- `master` était déjà en avance d’un commit indépendant contenant notamment des fichiers de session historiques.

Conséquence : pousser uniquement cette documentation ne suffit pas à reconstruire l’application depuis un clone. Le nouveau Codex peut reprendre sur la même copie locale, mais un transfert vers une autre machine nécessite la tâche P0 de sécurisation et d’indexation du code décrite dans `todo.md`.

## 4. Ce qui a déjà été réalisé

### Backend partagé

- Laravel 12 et Sanctum dans `backend/`.
- Middlewares de rôle, permission, certification, finance déléguée et identification de boutique.
- Isolation multi-boutique par `boutique_id` et résolution par sous-domaine/en-tête.
- Authentification : login, 2FA TOTP, mot de passe oublié/réinitialisé, profil, avatar, préférences, sessions, mot de passe et logout.
- Vérification email des admins boutique et sous-admins.
- Catalogue public, catégories, informations de boutique et suivi public de commande.
- Gestion Superadmin : dashboard, boutiques, demandes Boutique/Restaurant, admins, livreurs, abonnements, paiements, transactions, statistiques, comparaison, finances, logs, réglages, notifications et exports.
- Gestion ShopAdmin : produits/variantes, commandes, clients, stocks, transferts livreur, dépenses, livreurs certifiés, sous-admins, wallet, projections, rapports, abonnement, paiement, réglages et compte.
- Gestion vendeuse : dashboard, clients, commandes, détails/modification, renvoi du lien, rapports et consultation en lecture seule des stocks boutique/livreurs.
- Gestion stock : produits, ajustements, seuils, mouvements, stocks livreurs et exports.
- Gestion livreur : dashboard, livraisons, historique, démarrage/livraison/échec, statistiques, recommandations, zones/tarifs, établissements, disponibilité, wallet, abonnement, notifications et compte.
- Services transactionnels pour les commandes, stocks, commissions, wallets et journaux d’activité.

### Landing Page et validation

- Landing responsive avec sélection Boutique, Restaurant, Laverie et Autre, plus CTA Livreur.
- Formulaires Boutique et Restaurant en quatre étapes avec récapitulatif modifiable et acceptation des conditions.
- Formulaire Livreur en trois étapes avec documents, photo, zones, micro-zones et tarifs.
- Persistance de « Me prévenir » dans `landing_notifications`.
- Suivi public et resoumission des demandes rejetées.
- Notifications Superadmin à chaque nouvelle demande.
- Certification/rejet manuels avec consultation des documents.
- Conservation du mot de passe choisi lors de la certification.
- URL individuelle du livreur et boutons « Interface » côté Superadmin.

### Frontends

- Superadmin : routes et écrans métiers listés dans `architecture.md`.
- ShopAdmin : back-office complet et quelques anciens écrans client encore présents dans le même source.
- Client : catalogue, fiche produit, panier, contact et suivi.
- Sales Manager : dashboard, commandes, clients, rapports, stocks et compte.
- Stock Manager : dashboard, produits, mouvements, stocks livreurs, rapports et compte.
- Landing Page : accueil, activités, authentification, formulaires, confirmations, suivi et pages légales.
- Delivery : interface active sous `src/delivery/`; les copies historiques `src/pages/shopadmin/` ne sont pas routées.
- Branding boutique chargé depuis l’API pour ShopAdmin, Sales et Stock; manifeste ShopAdmin fourni dynamiquement par Laravel.

## 5. Ce qui est actuellement en cours

Aucune branche fonctionnelle dédiée n’est détectable, car le projet n’est pas suivi. Les chantiers visibles dans le code et non complètement clos sont :

- validation visuelle écran par écran face aux maquettes;
- remplacement des données synthétiques restantes du module Abonnements;
- intégration réelle des opérateurs Mobile Money;
- préparation Git sécurisée du code et des assets partageables;
- clarification du périmètre des rôles Restaurant et Comptabilité, actuellement surtout au stade de maquettes.

Tout autre chantier en cours : **À vérifier** avec le propriétaire.

## 6. Ce qui reste à faire

La liste priorisée complète est dans `todo.md`. Les points majeurs sont :

1. sécuriser le périmètre Git et versionner réellement le code Helpz sans données locales ni secrets;
2. corriger les `.gitignore` avant l’indexation du code;
3. remplacer les paiements d’abonnement simulés et les séries/notifications synthétiques;
4. configurer un fournisseur email et Mobile Money réels;
5. faire une recette visuelle et interactive systématique contre les maquettes;
6. nettoyer ou isoler le code historique non routé et mettre à jour les scripts de démarrage;
7. décider puis construire les interfaces Restaurant/Comptabilité et autres rôles si elles font partie du prochain lot;
8. ajouter CI/CD, tests sur le SGBD cible, sauvegardes et déploiement HTTPS.

## 7. Décisions importantes

Les décisions détaillées sont dans `decisions.md`. À préserver :

- un seul backend Laravel;
- une base et une API partagées avec isolation stricte par boutique;
- URLs stables par rôle, pas par nom d’employé;
- Bearer token Sanctum et `withCredentials: false`;
- onboarding public via Landing puis certification Superadmin;
- prix unitaire saisi par la vendeuse;
- choix logistique quartier → micro-zone → livreurs disponibles triés par prix;
- lecture seule des stocks pour la vendeuse;
- branding boutique issu de la BDD;
- maquettes `Photos` prioritaires pour le visuel;
- aucune donnée simulée dans les écrans de production.

## 8. Architecture

Résumé :

```text
React/Vite par rôle
        |
        | HTTP JSON + Bearer token + X-Shop-Subdomain si nécessaire
        v
Laravel 12 /api
        |
        +-- middlewares rôle / permission / certification / tenant
        +-- services commande / stock / commission / wallet / journal
        v
SQLite locale partagée (chemin configuré par environnement)
```

Le détail des ports, routes, répertoires, tables et flux est dans `architecture.md`.

## 9. Règles de développement

- Lire et respecter `../AGENTS.md`.
- Ne jamais recréer de backend par interface.
- Ne jamais contourner un contrôle serveur par un simple contrôle UI.
- Toute donnée métier visible doit venir de l’API/BDD.
- Utiliser des transactions pour stock/commande/finance.
- Ajouter une migration additive pour faire évoluer le schéma.
- Tester l’isolation entre boutiques pour tout accès tenant.
- Ne pas modifier ni supprimer les données de démonstration utiles au propriétaire.
- Ne pas toucher aux projets voisins ou aux changements non liés.

## 10. Règles UI/UX

- Référence Superadmin : `superadmin/Photos`, pas `superadmin/Photos.1`.
- Références des autres rôles : leur dossier `Photos` respectif.
- Reproduire desktop et mobile ainsi que toutes les interactions visibles.
- Respecter les logos, polices, tailles, couleurs, icônes, bordures, espacements, tableaux, badges, modales et états.
- Landing : bleu Boutique, orange Restaurant, violet Livreur.
- Branding par boutique : nom, logo, couleur de fond et couleur d’accent dynamiques.
- Une validation build n’est pas une validation visuelle. Comparer des captures réelles aux maquettes.

## 11. Problèmes connus

- Le projet Helpz complet est non suivi et absent du remote.
- La branche `master` contient déjà un commit local indépendant non poussé.
- Le dépôt parent contient un autre projet sale (`webuy`).
- Les `.env` de Superadmin, ShopAdmin et Delivery existent localement; les `.gitignore` frontend n’ignorent pas explicitement `.env`.
- Les bases SQLite racine, leur sauvegarde et les uploads sont locaux et contiennent des données; aucun mécanisme de migration sécurisé vers une autre machine n’est défini.
- La commande `npm` de cette machine échoue actuellement car son `npm-cli.js` global est introuvable; `node` fonctionne. C’est un problème d’environnement local.
- Les lockfiles sont incohérents : certains frontends utilisent `package-lock.json`, Landing utilise `pnpm-lock.yaml`, Superadmin possède les deux, Delivery n’a pas de lockfile détecté.
- `start_all.bat`, `start_delivery.bat`, `BACKEND_UNIFICATION.md` et une partie des README sont obsolètes.
- Le serveur passerelle Superadmin peut servir ShopAdmin/Client sur 5173, tandis que les URLs canoniques pointent vers leurs serveurs isolés 5174/5175; choisir un mode et le documenter lors du démarrage.
- Le mail réel dépend de la configuration locale; en mode `log`, aucun email externe n’est délivré.

## 12. Bugs connus

- `SuperAdmin/SubscriptionController::getStats()` fabrique une évolution sur sept jours à partir des totaux courants.
- `getEnterpriseDetails()` renvoie trois notifications synthétiques, avec dates de secours codées en dur.
- Le paiement d’abonnement ShopAdmin est marqué immédiatement `reussi` et active l’abonnement sans confirmation opérateur.
- `shopadmin/frontend/src/pages/shopadmin/Payment.jsx` simule une latence opérateur.
- Le webhook de paiement de commande est générique; sans secret/fournisseur configuré il répond 503 et aucun encaissement Mobile Money réel n’est réalisé.
- Les scripts racine annoncent un ancien port Delivery (5176) alors que `delivery/frontend/vite.config.js` fixe 5179.
- `start_all.bat` ne démarre pas Sales Manager, Stock Manager ni Landing Page.
- La conformité visuelle exacte n’a pas de test de régression automatisé : **À vérifier** écran par écran.
- Le statut initial d’une commande est créé comme `en_cours` dans `OrderService`, alors que le schéma et certains filtres connaissent aussi `en_attente` : règle produit à confirmer.

## 13. Fichiers importants

### Backend

- `backend/routes/api.php` — contrat HTTP principal.
- `backend/bootstrap/app.php` — middlewares Laravel.
- `backend/config/helpz.php` — patrons d’URL par rôle.
- `backend/config/cors.php` — stratégie CORS.
- `backend/app/Http/Controllers/Api/AuthController.php` — authentification et inscription livreur.
- `backend/app/Http/Controllers/Api/ShopRequestController.php` — demandes Boutique/Restaurant.
- `backend/app/Http/Controllers/Api/ShopAdmin/OrderController.php` — commandes.
- `backend/app/Http/Controllers/Api/ShopAdmin/DeliveryOptionController.php` — zones/micro-zones/tarifs.
- `backend/app/Http/Controllers/Api/DeliveryController.php` — interface livreur.
- `backend/app/Services/OrderService.php`, `StockService.php`, `WalletService.php`, `CommissionService.php` — logique transactionnelle.
- `backend/app/Support/TenantDomain.php` et `UserInterfaceUrl.php` — sous-domaines et URLs.
- `backend/database/migrations/` — source de vérité du schéma.
- `backend/tests/` — tests métier et multi-tenant.

### Frontends

- `*/frontend/src/App.jsx` — routes de chaque interface.
- `*/frontend/src/services/api.js` — configuration HTTP/token/tenant.
- `superadmin/frontend/src/pages/superadmin/` — écrans Superadmin.
- `shopadmin/frontend/src/pages/shopadmin/` — écrans boutique.
- `Sales Manager/frontend/src/` — vendeuse.
- `Stock Manager/frontend/src/` — stock.
- `Landing page/frontend/src/pages/formulaire/` — inscriptions publiques.
- `delivery/frontend/src/delivery/` — interface Delivery active.
- `*/Photos/` — maquettes de référence.

## 14. Prochaines tâches recommandées

Ordre conseillé :

1. lire `current-state.md` et exécuter les vérifications sans modifier les données;
2. résoudre le choix de dépôt/branche et la présence du commit local indépendant;
3. créer des exclusions Git racine complètes et lancer une analyse de secrets sur tous les fichiers destinés au versionnage;
4. préparer un commit applicatif séparé, revu et sans BDD/uploads/env, après accord du propriétaire;
5. réparer l’environnement npm ou utiliser un runtime Node sain, puis revalider les sept builds;
6. traiter les fausses données du module Abonnements et l’intégration de paiement;
7. mener la recette visuelle par interface et enregistrer les écarts précis;
8. choisir le prochain rôle à implémenter parmi les maquettes non codées.

## 15. Points d’attention

- Ne pas publier la base SQLite locale comme moyen de transférer les comptes : elle contient des données personnelles, sessions et jetons.
- Ne pas copier de mot de passe ou d’email de test dans la documentation.
- Ne pas confondre les copies historiques de Delivery avec son interface active.
- Ne pas considérer `BACKEND_UNIFICATION.md` comme actuel sans le confronter à ce handoff.
- Ne pas lancer `git add .` depuis `Dossier Client` ou `Plateforme_ECommerce`.
- Le push de `master` publierait aussi le commit local indépendant déjà en avance; inspecter et assainir ce point avant tout push.
- Pour reprendre exactement sur la même machine, ouvrir `C:\xampp\htdocs\Dossier Client\Plateforme_ECommerce` comme workspace. Pour reprendre depuis Git uniquement, accomplir d’abord le P0 « versionner le code réel ».
