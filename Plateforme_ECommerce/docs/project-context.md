# Contexte produit et métier

## Vision

Helpz centralise la gestion d’activités commerciales locales tout en fournissant à chaque boutique son propre sous-site, son branding et ses interfaces de travail. Le modèle actuel privilégie le commerce social : la relation vendeuse-client peut conduire à un prix différent du catalogue.

## Acteurs

| Acteur | Responsabilité actuelle | Interface |
|---|---|---|
| Superadmin | Gouvernance de la plateforme, certification, finances, abonnements, statistiques | `superadmin/frontend` |
| Admin boutique | Gestion complète de sa boutique | `shopadmin/frontend` |
| Client | Consultation du catalogue, panier, contact, suivi | `client/frontend` |
| Vendeuse | Clients, commandes, prix négociés, choix livraison, lecture des stocks | `Sales Manager/frontend` |
| Gestionnaire de stocks | Ajustements, seuils, mouvements, transferts livreurs | `Stock Manager/frontend` |
| Livreur certifié | Livraisons, disponibilité, tarifs, établissements, wallet, abonnement | `delivery/frontend` |
| Visiteur | Dépose un dossier Boutique/Restaurant/Livreur ou rejoint une liste d’attente | `Landing page/frontend` |
| Comptable boutique | API de dépenses/projections/wallet/exports disponible | Frontend dédié absent; maquettes seulement |
| Comptable plateforme | API de commissions/dépenses/prévisions/exports disponible | Frontend dédié absent; maquettes seulement |

## Flux métier centraux

### Onboarding Boutique ou Restaurant

1. Le candidat remplit le formulaire Landing.
2. Les informations structurées, documents, hash du mot de passe et acceptation des conditions sont stockés.
3. Le candidat reçoit une confirmation selon la configuration mail.
4. Le Superadmin reçoit une notification et ouvre le dossier détaillé.
5. Le Superadmin certifie ou rejette avec motif et option de resoumission.
6. Une certification crée la boutique et son administrateur, conserve le mot de passe choisi et génère les URLs admin/client.

### Onboarding Livreur

1. Le candidat saisit identité, coordonnées, transport, documents, photo, zones et tarifs.
2. Le compte est créé avec rôle `livreur`, non certifié et indisponible.
3. Les tarifs structurés sont écrits dans `driver_fees`.
4. Le Superadmin vérifie le dossier puis certifie ou rejette.
5. Une certification active le compte et fournit une URL individuelle `livreur-{id}`.
6. Le livreur peut gérer disponibilité, tarifs et établissements depuis Delivery.

### Commande vendeuse

1. La vendeuse choisit uniquement des produits actifs de sa boutique.
2. Elle voit le stock boutique et le stock détenu par chaque livreur sans pouvoir les modifier.
3. Elle saisit quantité et prix unitaire négocié pour chaque article.
4. Elle choisit quartier puis micro-zone.
5. L’API propose les livreurs disponibles, triés par tarif croissant.
6. Elle choisit un livreur; le tarif de la ligne sélectionnée devient le tarif livraison.
7. La création est transactionnelle et vérifie le stock disponible à l’emplacement pertinent.
8. Un lien public de suivi peut être envoyé ou copié.

### Livraison et finance

1. Le livreur démarre une commande qui lui est affectée.
2. Il la marque livrée ou échouée avec les informations prévues.
3. À la livraison, le stock est consommé une seule fois.
4. La commission plateforme est enregistrée de façon idempotente.
5. Les wallets boutique et livreur sont crédités avec des références uniques.

## Principes produit confirmés

- Les données métier doivent venir de la BDD; les valeurs fictives ne servent pas à remplir un écran de production.
- Les données locales de démonstration doivent être préservées tant qu’une suppression n’est pas explicitement demandée.
- Chaque boutique partage les mêmes frontends, mais reçoit ses données et son branding par tenant.
- Les sous-domaines restent structurés par rôle, pas par nom humain.
- La création d’entités publiques se fait depuis la Landing Page, puis par validation Superadmin.
- La vendeuse consulte les stocks; elle ne les corrige pas.
- Le prix social est saisi manuellement par la vendeuse.
- Les maquettes sont la source de vérité visuelle.

## Périmètre non confirmé

- Déploiement final, nom de domaine public, hébergeur et SGBD de production : **À vérifier**.
- Fournisseur email et opérateur Mobile Money retenus : **À vérifier**.
- Priorité et périmètre exact des rôles Restaurateur, Cuisinier, Serveur, Caissier, Fournisseur et Admin Livraison : **À vérifier**.
- Politique d’abonnement définitive et tarifs de production : **À vérifier**.
- Politique de sauvegarde, rétention des documents et conformité données personnelles : **À vérifier**.
