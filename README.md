# Maison Héritage — Gestion hôtelière (PHP / MySQL)

Application web de gestion d'hôtel : site public de réservation + espace réceptionniste + espace responsable.

## Installation (XAMPP)

1. Copiez le dossier `hotel-management` dans `C:\xampp\htdocs\`.
2. Démarrez **Apache** et **MySQL** dans XAMPP.
3. Ouvrez phpMyAdmin → **Importer** → choisissez `database/hotel_management.sql` → Exécuter.
   - Si vous aviez déjà une ancienne base `hotel_management` : importez d'abord `database/migration_depuis_ancienne_base.sql`, puis `hotel_management.sql` (il ne supprime aucune donnée).
4. Ouvrez http://localhost/hotel-management/client/index.php

Si MySQL n'utilise pas `root` sans mot de passe, modifiez `config/database.php`.

## Comptes de démonstration (mot de passe : `12345678`)

| Rôle | E-mail |
|---|---|
| Réceptionniste | receptionniste@gmail.com |
| Responsable | responsable@gmail.com |
| Client | client@gmail.com |

⚠ Changez ces mots de passe et supprimez `creer_comptes.php` avant toute mise en ligne.

## Modules

**Site client** (`client/`) : accueil, catalogue avec recherche par dates / voyageurs / budget, fiche chambre avec calcul du prix en direct, réservation en ligne, « Mes réservations » (annulation), profil, inscription / connexion, lettre d'information, pages légales.

**Réceptionniste** (`receptionniste/`) : tableau de bord, gestion des chambres (CRUD + photo + mise hors service), réservations (création au comptoir, confirmation, annulation avec motif, détail), clients (CRUD + historique), arrivées / départs (check-in / check-out), paiements (encaissement partiel ou total), réservations annulées (réactivation).

**Responsable** (`responsable/`) : vue d'ensemble (KPI, graphiques), rapports par période avec export CSV, gestion de l'équipe (création de comptes, rôles, activation, mot de passe). Il a aussi accès à tous les écrans de la réception.

## Règles métier

- Une chambre ne peut pas être réservée deux fois sur des dates qui se chevauchent (vérifié côté serveur dans une transaction avec verrou).
- Une réservation faite en ligne est **En attente** ; la réception la **confirme**.
- Cycle : En attente → Confirmée → En séjour → Terminée (annulation possible avant l'arrivée ; réactivation si la chambre est libre).
- Le champ « En service / Hors service » d'une chambre bloque toute réservation (maintenance).
- Un paiement ne peut pas dépasser le solde restant ; aucun paiement en ligne n'est géré.

## Structure

```
config/        app.php (nom, devise, types de chambres) · database.php
includes/      bootstrap, helpers (sécurité, icônes), functions (accès BDD), gabarit admin
client/        site public        receptionniste/   espace réception
responsable/   espace direction   database/         scripts SQL
assets/css/    base.css (design system) · client.css · admin.css
assets/js/     main.js (transitions, animations, modales, interactions)
```

Personnalisation rapide : `config/app.php` (nom de l'hôtel, contacts, devise, types de chambres) ; couleurs et animations dans les variables `:root` de `assets/css/base.css`.

## Notes

- Les polices (Cormorant Garamond, Inter) sont chargées depuis Google Fonts ; sans connexion, des polices système équivalentes s'affichent.
- Les textes « Mentions légales » et « Confidentialité » sont des modèles à compléter (raison sociale, RC/ICE, hébergeur…).
