# Tâches restantes priorisées

## P0 — Rendre le transfert Git réellement sûr et complet

- [ ] Choisir avec le propriétaire si Helpz doit devenir un dépôt autonome ou rester dans `Dossier Client`.
- [ ] Auditer le commit local `707d611` avant tout push; il contient des fichiers de session historiques et n’est pas lié à Helpz.
- [ ] Ne pas publier le projet voisin `webuy` ou ses changements avec Helpz.
- [ ] Ajouter des exclusions Git adaptées avant de versionner le code : `.env`, bases SQLite, sauvegardes, uploads, logs, sessions, tokens, `node_modules`, `vendor`, `dist`, `.pnpm-store`, caches et exports de conversations.
- [ ] Lancer une analyse de secrets sur tous les fichiers destinés au premier commit applicatif.
- [ ] Revoir les seeders et remplacer tout identifiant local sensible par des variables ou valeurs explicitement de démonstration avant publication.
- [ ] Créer un commit applicatif séparé contenant le code, migrations, tests, manifests, lockfiles retenus, assets nécessaires et maquettes autorisées.
- [ ] Vérifier depuis un clone propre que le projet se reconstruit sans la BDD locale.
- [ ] Définir une procédure distincte et sécurisée si les données locales doivent aussi être transférées.

Tant que ces tâches ne sont pas faites, le remote ne permet pas à lui seul de reprendre l’application.

## P1 — Corriger les données simulées et les intégrations réelles

- [ ] Remplacer l’évolution synthétique de `SuperAdmin/SubscriptionController::getStats()` par des agrégats datés réels.
- [ ] Remplacer les notifications synthétiques de `getEnterpriseDetails()` par une table/collection réelle.
- [ ] Supprimer la réussite automatique du paiement d’abonnement ShopAdmin.
- [ ] Brancher les abonnements ShopAdmin et Delivery sur un fournisseur Mobile Money réel avec statuts `en_attente`, `reussi`, `echoue` et webhook idempotent.
- [ ] Configurer et documenter le secret de webhook sans le committer.
- [ ] Configurer un fournisseur email réel pour les confirmations, vérifications et URLs d’interface.
- [ ] Ajouter la gestion des échecs, relances et remboursements de paiement. Règles produit : **À vérifier**.
- [ ] Clarifier puis harmoniser le statut initial de commande `en_attente` ou `en_cours` dans schéma, service, filtres et UI.

## P1 — Vérification fonctionnelle des modules existants

- [x] Rejouer tous les tests backend sur la copie locale : 35 tests, 217 assertions, succès le 26 août 2026.
- [ ] Rejouer les tests backend et les sept builds depuis un clone propre après le premier commit applicatif.
- [ ] Ajouter des tests pour les abonnements et leurs paiements réels.
- [ ] Ajouter un test serveur garantissant que le tarif envoyé correspond au livreur/quartier/micro-zone choisi.
- [ ] Tester le parcours complet Boutique : dépôt → rejet → resoumission → certification → login admin → site client.
- [ ] Tester le parcours complet Livreur : dépôt → certification → URL individuelle → login → disponibilité → tarif → livraison.
- [ ] Tester deux boutiques simultanément sur les interfaces Admin, Client, Sales et Stock.
- [ ] Vérifier la rotation/révocation des jetons et sessions lors des suspensions et changements de mot de passe.

## P1 — Recette UI/UX contre les maquettes

- [ ] Établir une matrice écran ↔ fichier maquette pour chaque interface.
- [ ] Comparer Superadmin à `superadmin/Photos` uniquement.
- [ ] Comparer ShopAdmin aux 54 maquettes desktop/mobile.
- [ ] Comparer Client, Sales, Stock, Landing et Delivery à leurs dossiers `Photos`.
- [ ] Vérifier boutons, onglets, modales, états vides, erreurs, chargements, responsive et navigation clavier.
- [ ] Vérifier le branding dynamique sur au moins deux boutiques : logo, nom, fond, accent et manifeste PWA.
- [ ] Vérifier le PWA du frontend Client isolé; il n’emploie pas actuellement `vite-plugin-pwa`.
- [ ] Ajouter si possible des captures de référence ou tests de régression visuelle.
- [ ] Découper ou configurer les gros bundles signalés par Vite pour Superadmin, ShopAdmin, Stock Manager et Delivery.
- [ ] Mettre à jour Browserslist/caniuse-lite après stabilisation du gestionnaire de paquets.

## P2 — Nettoyage sans changement métier

- [ ] Mettre à jour `start_all.bat` pour les ports 5173–5179 et tous les frontends actifs.
- [ ] Corriger `start_delivery.bat`, qui annonce encore 5176 au lieu de 5179.
- [ ] Mettre à jour ou archiver explicitement `BACKEND_UNIFICATION.md` et les README obsolètes.
- [ ] Choisir un gestionnaire de paquets par frontend et conserver un seul lockfile cohérent.
- [ ] Ajouter un lockfile Delivery.
- [ ] Réparer l’installation globale npm de la machine ou fournir une chaîne Node reproductible.
- [ ] Retirer ou déplacer les copies ShopAdmin/Client non routées dans `delivery/frontend/src` après vérification qu’aucun import actif ne les utilise.
- [ ] Centraliser les helpers d’URL d’assets encore codés sur `http://localhost:8000`.
- [ ] Ajouter une page 404 explicite aux interfaces qui redirigent actuellement tout chemin inconnu.

## P2 — Rôles et modules futurs

- [ ] Confirmer le prochain lot avec le propriétaire.
- [ ] Restaurateur : transformer les 90 maquettes en spécification puis frontend/backend.
- [ ] Cuisinier, Serveur, Caissier et Fournisseur : définir permissions, contrats API et flux avant de coder.
- [ ] Admin Livraison : obtenir les maquettes; le dossier actuel est vide.
- [ ] Comptable boutique : construire le frontend à partir de l’API `/api/comptable` et des maquettes.
- [ ] Comptable plateforme : construire le frontend à partir de `/api/comptable-plateforme` et des maquettes.
- [ ] Laverie et Autre : remplacer la liste d’attente quand le périmètre fonctionnel sera approuvé.

## P2 — Production et exploitation

- [ ] Décider du SGBD de production et tester toutes les migrations sur celui-ci.
- [ ] Mettre en place CI : Composer, PHPUnit, builds et lint frontend, analyse de secrets.
- [ ] Configurer queue worker, scheduler, logs structurés et supervision.
- [ ] Implémenter les jobs d’agrégation/prévision réellement alimentés; les tables analytiques sont prêtes mais peu ou pas utilisées.
- [ ] Définir sauvegardes, restauration, chiffrement et rétention des documents.
- [ ] Déployer derrière HTTPS avec domaines, CORS, CSP et stockage public correctement configurés.
- [ ] Documenter les variables d’environnement attendues uniquement par nom, jamais avec leurs valeurs réelles.

## Points à vérifier avec le propriétaire

- [ ] Dépôt et branche cibles du code Helpz.
- [ ] Données locales à conserver lors d’un transfert de machine.
- [ ] Fournisseurs email et Mobile Money.
- [ ] Statut initial d’une commande.
- [ ] Tarifs et règles d’abonnement définitifs.
- [ ] Priorité des interfaces Restaurant et Comptabilité.
- [ ] Niveau exact d’acceptation visuelle et résolutions de référence.
