# Décisions d’architecture et de produit

## D-001 — Backend unique

**Décision :** `backend/` est le seul backend Laravel actif.

**Raison :** toutes les interfaces partagent les mêmes entités et la même BDD. Les anciennes copies par interface ont été supprimées.

**Conséquence :** toute nouvelle route, migration ou logique métier va dans `backend/`. Ne pas recréer `*/backend`.

## D-002 — Isolation multi-boutique côté serveur

**Décision :** l’accès métier est limité par `boutique_id`; le sous-domaine sert à identifier le tenant mais ne remplace pas le contrôle d’autorisation.

**Conséquence :** toute requête nouvelle sur produits, clients, commandes, stocks, dépenses ou réglages doit filtrer la boutique authentifiée et être testée avec deux tenants.

## D-003 — Authentification Bearer Sanctum

**Décision :** les frontends utilisent des jetons personnels Sanctum dans le header Authorization et `withCredentials: false`.

**Raison :** éviter les problèmes CORS des cookies credentialed entre les nombreux sous-domaines locaux.

**Conséquence :** ne pas réactiver arbitrairement les cookies de session ou `withCredentials: true`.

## D-004 — URLs stables par rôle

**Décision :** les URLs contiennent le rôle et le tenant, pas le nom de l’employé.

- Admin boutique : `admin.{shop}`.
- Vendeuse : `sales.{shop}`.
- Stock : `stock.{shop}`.
- Livreur : `livreur-{id}`.

**Raison :** éviter qu’un changement de personne casse les liens; permettre à tous les comptes d’un rôle d’utiliser le même frontend.

## D-005 — Onboarding centralisé sur la Landing Page

**Décision :** Boutique, Restaurant et Livreur déposent leur dossier depuis la Landing Page. Le Superadmin vérifie et certifie depuis la fiche détaillée.

**Conséquence :** les boutons de création rapide ont été retirés des interfaces, même si certaines routes backend historiques existent encore. Ne pas réintroduire une validation rapide sans lecture du dossier.

## D-006 — Conservation du mot de passe candidat

**Décision :** le mot de passe choisi à l’inscription est hashé et conservé lors de la certification; il n’est pas remplacé par un mot de passe aléatoire.

**Conséquence :** ne jamais inclure le hash ou une valeur en clair dans une réponse API, un log ou la documentation.

## D-007 — Prix social saisi par la vendeuse

**Décision :** `items.*.prix_unitaire` est obligatoire pour le rôle vendeuse.

**Raison :** le prix discuté avec le client peut différer du catalogue.

**Conséquence :** le total doit être calculé côté serveur à partir du prix saisi et de la quantité, plus le tarif livraison. Ne pas préremplir un prix de façon à empêcher sa modification.

## D-008 — Logistique structurée et tarif automatique

**Décision :** la sélection suit quartier → micro-zone → livreurs disponibles, triés par tarif croissant.

**Conséquence :** le tarif de livraison doit provenir de `driver_fees` pour le livreur et la zone choisis. Le serveur revalide cette combinaison.

## D-009 — Stocks vendeuse en lecture seule

**Décision :** la vendeuse voit le stock principal et le stock par livreur afin de préparer une commande, mais ne peut pas effectuer d’ajustement ou transfert.

**Conséquence :** garder les mutations sous les permissions ShopAdmin/gestionnaire de stocks.

## D-010 — Branding tenant issu de la BDD

**Décision :** le nom, logo, arrière-plan et accent d’une boutique sont chargés depuis l’API.

**Conséquence :** aucune règle CSS ou composant ne doit cibler en dur une boutique comme Flexi. Le PWA ShopAdmin utilise un manifeste dynamique Laravel.

## D-011 — Maquettes comme référence visuelle

**Décision :** les fichiers `Photos` priment pour la forme; le cahier des charges prime pour les comportements non visibles.

**Spécificité :** Superadmin utilise `superadmin/Photos`, pas `Photos.1`.

**Conséquence :** toute recette UI doit vérifier desktop, mobile et interactions, pas seulement la compilation.

## D-012 — Couleurs des parcours Landing

**Décision :** bleu pour Boutique, orange pour Restaurant, violet pour Livreur.

**Raison :** alignement sur les maquettes même si le cahier initial utilisait une palette plus limitée.

## D-013 — Pas de données simulées en production

**Décision :** les écrans affichent la BDD; les données locales existantes servent à tester.

**Écart connu :** le module Abonnements contient encore des séries et notifications synthétiques et un paiement immédiatement réussi. Cet écart est à corriger, pas à généraliser.

## D-014 — Email local selon configuration

**Décision :** les workflows appellent le mailer Laravel. En local, un mailer `log` est acceptable pour le développement.

**Conséquence :** la vérification métier peut être testée par lien signé, mais une délivrabilité réelle exige un SMTP/fournisseur configuré. Fournisseur cible : **À vérifier**.

## D-015 — Données locales préservées mais non versionnées

**Décision :** conserver la BDD et les données locales utiles, mais ne pas les mettre dans Git.

**Conséquence :** un transfert de machine doit utiliser un canal sécurisé distinct après rotation des sessions/tokens et validation du propriétaire.

## D-016 — Rôles Restaurant futurs non supposés terminés

**Décision :** les nombreux dossiers de captures ne sont pas des applications.

**Conséquence :** ne pas déclarer Restaurateur, Cuisinier, Serveur, Caissier, Fournisseur, Admin Livraison ou les comptables comme terminés sans code, routes et tests correspondants.
