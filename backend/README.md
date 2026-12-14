# Backend — API FGC Manager (Symfony)

API REST du FGC Manager : Symfony 8.2, PHP 8.4, PostgreSQL 16. Le frontend
React et l'application mobile l'appellent via Nginx sur `/api/`.

- Documentation interactive de l'API (OpenAPI) : `/api/doc`, et `/api/doc.json`
  pour le fichier brut.
- Sonde de disponibilité : `GET /api/v1/health`.

## Démarrer en local

Prérequis : PHP 8.4 avec les extensions `intl`, `bcmath` et `pdo_pgsql`,
Composer et Docker.

```bash
# 1. Base PostgreSQL. Le fichier docker-compose.override.yaml l'expose sur le port 55432.
docker compose up -d database

# 2. Dépendances, schéma et données de démonstration
cd backend
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction

# 3. Serveur de développement (http://127.0.0.1:8000/api/doc)
composer serve
```

`composer serve` lance le serveur PHP intégré avec le cache OPcache activé
(sans lui, chaque requête prend plus d'une seconde). `symfony serve` fonctionne aussi.

En développement (`.env.dev`), les tâches de fond (emails, génération des PDF)
sont exécutées immédiatement, sans worker. Ailleurs, lancer
`php bin/console messenger:consume async -vv`.

Les comptes de démonstration ont tous le mot de passe `FgcDemo2026!` :

| Rôle | Email |
|---|---|
| Administrateur | mc.tchoumi@family-green.org |
| Chef de projet | jp.ndom@family-green.org |
| Animateur terrain | e.manka@family-green.org, h.ngu@family-green.org |
| Financier / Comptable | a.fopa@family-green.org |
| Bailleur (Green Climate Fund) | a.mvondo@gcf.example |

**Double authentification.** Les comptes Administrateur et Financier doivent
saisir un code envoyé par email. En local, `MAILER_DSN=null://null` n'envoie
aucun email : la double authentification est donc désactivée dans `.env.dev`
(`TWO_FACTOR_ENABLED=0`). Pour la tester, la réactiver dans `.env.local` et
configurer un serveur SMTP de test (par exemple Mailpit).

**Emails.** Pour la même raison, les mots de passe temporaires (nouveau membre,
accès bailleur, réinitialisation) ne sont pas lisibles en local sans serveur
SMTP de test.

## Tests

```bash
php bin/phpunit
```

Le premier lancement recrée la base `fgds_test` et charge les données de
démonstration. Ensuite, chaque test s'exécute dans une transaction annulée à
la fin. Pour ne pas recréer la base : `SKIP_TEST_DB_RESET=1 php bin/phpunit`.

Les tests couvrent les règles critiques demandées au § 9 :
- le parcours projet → activité → dépense → validation → rapport ;
- les écarts budgétaires et le contrôle du stock ;
- les permissions par rôle ;
- le dédoublonnage des bénéficiaires ;
- la synchronisation hors connexion ;
- la double authentification.

## Organisation du code

Le code est découpé par module métier. Chaque module contient les mêmes
sous-dossiers : `Controller/`, `Dto/`, `Entity/`, `Repository/`, `Service/` et
`Security/`. Ce dernier contient les voters, qui appliquent la matrice des rôles.

| Module | Contenu |
|---|---|
| `Identity/` | utilisateurs, 5 rôles, connexion par jeton, 2FA par email, mots de passe temporaires |
| `Project/` | projets (code `FGC-AAAA-NNN`), bailleurs, axes stratégiques, indicateurs, périmètre visible par rôle |
| `Activity/` | activités, sessions de terrain, présences |
| `Beneficiary/` | bénéficiaires, dédoublonnage, statistiques des personnes touchées |
| `Finance/` | lignes budgétaires, dépenses (workflow), recettes, écarts prévu / réalisé |
| `Agr/` | produits AGR génériques, stock, productions, ventes, indicateurs économiques |
| `Reporting/` | tableau de bord, rapports PDF, exports CSV, export comptable |
| `Shared/` | journal d'audit, pièces jointes, notifications, synchronisation mobile, erreurs JSON, langue |

## Règles du cahier des charges et où elles sont codées

| Règle | Emplacement |
|---|---|
| Code projet généré, non modifiable | `Project/Service/ProjectCodeGenerator` |
| Somme des lignes ≤ budget total, bloquant ou simple avertissement selon `BUDGET_LINES_STRICT` | `Finance/Service/BudgetService` |
| Projet « Terminé » seulement si toutes les activités sont clôturées | `Project/Service/ProjectService` |
| Suppression impossible avec des dépenses validées (archivage à la place) | `Project/Service/ProjectService` |
| Justificatif obligatoire avant soumission ; motif obligatoire en cas de rejet | `Finance/Service/ExpenseService` |
| Validation par le Financier ou l'Administrateur uniquement, tracée | `Finance/Security/ExpenseVoter`, `config/packages/workflow.yaml` |
| Écart = prévu − réalisé, dépenses validées uniquement, calculé en temps réel | `Finance/Service/BudgetService::summary` |
| Vente ≤ stock disponible ; alerte quand le seuil est franchi | `Agr/Service/StockService` |
| Bénéficiaire identifié par nom + téléphone ou nom + village | `Beneficiary/Service/BeneficiaryRegistry` |
| Personnes touchées comptées une seule fois | `Beneficiary/Service/ReachStatistics` |
| Bailleur en lecture seule, limité à ses projets et à ses rapports validés ; connexions et téléchargements tracés | `Project/Security/ProjectAccess`, `Reporting/Security/ReportVoter` |
| Compte bailleur créé automatiquement lors de son rattachement à un projet | `Project/Service/DonorAccountProvisioner` |
| Conflit hors connexion : les deux versions sont conservées et l'Administrateur arbitre | `Shared/Sync/Service/SyncService` |

## Points d'adaptation

- **Langue.** Elle est choisie par chaque utilisateur (`PATCH /api/v1/auth/me`,
  `locale: fr|en`). Les messages sont dans `translations/`.
- **Stockage des fichiers.** Il est local aujourd'hui (`var/storage`). Pour
  passer à S3, il suffit d'écrire une autre implémentation de
  `Shared/Attachment/Service/FileStorage`.
- **Exports.** Ils sont au format CSV (UTF-8, séparateur `;`), qui s'ouvre
  directement dans Excel. Un vrai fichier `.xlsx` demanderait la bibliothèque
  `phpoffice/phpspreadsheet`.
- **Notifications SMS et WhatsApp (phase 5).** Les canaux sont déjà prévus dans
  l'entité `Notification`. Il reste à brancher une passerelle une fois le
  fournisseur choisi.
- **Axes stratégiques.** Les six libellés des données de démonstration sont
  provisoires. L'Administrateur peut les modifier via `/api/v1/strategic-axes`.
