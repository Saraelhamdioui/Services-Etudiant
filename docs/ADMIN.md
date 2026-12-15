# Module SuperAdmin : supervision globale

Espace reserve au role `ADMIN`, en **lecture seule** pour les demandes et les reclamations (le SuperAdmin ne traite jamais une demande ni une reclamation : c'est le role des agents).
La gestion des comptes agents (creation, modification, activation, desactivation, affectation au service) reste dans `AgentAccountController`.

## Pages

| Route | Contenu |
|---|---|
| `?page=admin` | Tableau de bord global : demandes par statut, reclamations, agents actifs/desactives, e-mails en echec, repartition en barres, vue par service, dernieres activites et dernieres notifications |
| `?page=admin-demandes` | Demandes des deux services : recherche (reference, apogee, document, service), filtres statut et service, pagination |
| `?page=admin-demande&id=N` | Detail : etudiant (sans e-mail ni CIN), informations complementaires, decision, document genere, notifications (adresse masquee), reclamations liees |
| `?page=admin-historique` | Decisions des agents (acceptation/refus, motif, agent, date), filtres decision, service, recherche |
| `?page=admin-reclamations` | Reclamations de tous les services : filtres statut, service, recherche |
| `?page=admin-reclamation&id=N` | Detail : description, reponse de l'administration, agent en charge, notifications |
| `?page=admin-activites` | Journal d'audit : filtres compte, action, periode, libelles lisibles, pagination |
| `?page=admin-comptes` | Gestion des comptes agents (existant) |

Les references affichees sont celles des e-mails et de l'espace etudiant : `DEM-12`, `REC-3`.

## Fichiers

- `app/Controllers/AdminController.php` : lit les filtres, appelle le modele, choisit la vue.
- `app/Models/Supervision.php` : toutes les requetes (lecture seule, parametrees ; LIMIT/OFFSET construits a partir d'entiers controles).
- `app/Core/AdminUi.php` : libelles (actions, categories de notification, motifs), pastilles de statut, dates, references, masquage d'e-mail, pagination.
- `app/Views/admin/*.php` : une vue par ecran. `public/assets/admin.css` : styles ajoutes (aucun style en ligne, compatible avec la CSP).

Modifications minimes de fichiers partages :

- `app/Core/Application.php` : import de `AdminController`, routes `admin-demande` et `admin-reclamation`, aiguillage du role ADMIN vers `AdminController`, et retrait de `admin-reclamations` de la liste geree par `ComplementController` (la supervision des reclamations est desormais dans `AdminController`; la branche admin de `ComplementController::staffList` n'est plus utilisee).
- `app/Views/shared/workspace.php` : une branche `adminView` qui affiche les vues SuperAdmin.
- `app/Services/AuditService.php` : 4e parametre optionnel `$type` (par defaut `COMPTE`, donc rien ne change pour les appels existants).
- `tests/router.php` : autorise `admin.css` pendant les tests.

## Securite

Acces reserve a `ADMIN` par `AuthService::allowed` (inchange) ; methode POST refusee (405) ; saisies bornees a 60 caracteres ; caracteres `%`, `_` et `!` echappes dans les recherches LIKE ; filtres verifies par liste blanche ; identifiants controles (entiers) avec reponse 404 ; sorties echappees avec `e()` ; adresses e-mail des notifications masquees ; CIN et e-mail des etudiants jamais affiches.

## Journal des activites

Les actions des autres modules apparaissent deja avec un libelle lisible : `DEPOT_DEMANDE`, `ACCEPTATION_DEMANDE`, `REFUS_DEMANDE`, `DEPOT_RECLAMATION`, `REPONSE_RECLAMATION`. Une action faite par un etudiant (sans compte interne) est affichee « Etudiant (sans compte) ». Pour un nouveau code, ajouter son libelle dans `AdminUi::ACTIONS` ; sans cela, il est affiche sous une forme lisible generique.

## Donnees de demonstration

Les ecrans de supervision sont plus parlants avec quelques donnees :

```powershell
& C:\xampp\php\php.exe database/demo_supervision.php
```

Le script ajoute 2 decisions (une acceptee, une refusee), 2 notifications (dont une en echec), 2 reclamations (dont une traitee avec reponse) et 4 traces d'audit. Il ne cree aucun PDF (ils sont generes par le module PDF) et refuse de s'executer si la base contient deja des decisions ou des reclamations. A utiliser uniquement sur une base de demonstration.

## Tests

```powershell
python tests/sqlite_bridge.py init
& C:\xampp\php\php.exe -S 127.0.0.1:8019 -t public tests/router.php
python tests/admin_supervision.py http://127.0.0.1:8019
```

Ne jamais lancer `admin_supervision.py` contre MySQL : il ecrit dans la base de test SQLite.
