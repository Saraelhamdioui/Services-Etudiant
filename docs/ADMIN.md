# Module SuperAdmin : supervision globale (`feature/admin`)

Espace réservé au rôle `ADMIN`, en **lecture seule** pour les demandes et les réclamations (le traitement reste côté agent).
La gestion des comptes agents (création, modification, activation, désactivation, affectation au service) reste dans `AgentAccountController`.

## Pages

| Route | Contenu |
|---|---|
| `?page=admin` | Tableau de bord global : demandes par statut, réclamations, agents actifs/désactivés, e-mails en échec, vue par service, dernières activités |
| `?page=admin-demandes` | Demandes des deux services : recherche (référence, apogée, document, service), filtres statut et service, pagination |
| `?page=admin-demande&id=N` | Détail : étudiant (sans e-mail ni CIN), informations complémentaires, décision, document généré, notifications (adresse masquée), réclamations liées |
| `?page=admin-historique` | Décisions des agents (acceptation/refus, motif, agent, date), filtres décision, service, recherche |
| `?page=admin-reclamations` | Réclamations de tous les services : filtres statut, service, recherche |
| `?page=admin-reclamation&id=N` | Détail : description, réponse de l'administration, agent en charge, notifications |
| `?page=admin-activites` | Journal d'audit : filtres compte, action, période, libellés lisibles, pagination |
| `?page=admin-comptes` | Gestion des comptes agents (existant) |

## Fichiers

- `app/Controllers/AdminController.php` : lit les filtres, appelle le modèle, choisit la vue.
- `app/Models/Supervision.php` : toutes les requêtes (lecture seule, paramétrées ; LIMIT/OFFSET construits à partir d'entiers contrôlés).
- `app/Core/AdminUi.php` : libellés, pastilles de statut, dates, masquage d'e-mail, pagination.
- `app/Views/admin/*.php` : une vue par écran. `public/assets/admin.css` : styles ajoutés (aucun style en ligne, compatible avec la CSP).
- Modifications de fichiers partagés (minimes) : `Application.php` (routes `admin-demande` et `admin-reclamation`, aiguillage du rôle ADMIN vers `AdminController`), `shared/workspace.php` (branche `adminView`), `AuditService.php` (4e paramètre optionnel `$type`).

## Sécurité

Accès réservé à `ADMIN` par `AuthService::allowed` (inchangé) ; méthode POST refusée (405) ; saisies bornées à 60 caractères, caractères `%`, `_` et `!` échappés dans les recherches LIKE ; filtres vérifiés par liste blanche ; identifiants contrôlés (entiers) avec réponse 404 ; sorties échappées avec `e()` ; adresses e-mail des notifications masquées ; CIN et e-mail des étudiants jamais affichés.

## Pour les autres modules : alimenter l'historique des activités

```php
$audit->record($user['id_compte'], 'DECISION_ACCEPTEE', $idDemande, 'DEMANDE');
$audit->record($user['id_compte'], 'REPONSE_RECLAMATION', $idReclamation, 'RECLAMATION');
```
Les codes inconnus sont affichés de façon lisible. Pour un libellé précis, ajouter le code dans `AdminUi::ACTIONS`.

## Tests

```powershell
python tests/sqlite_bridge.py init
& C:\xampp\php\php.exe -S 127.0.0.1:8019 -t public tests/router.php
python tests/admin_supervision.py http://127.0.0.1:8019
```

## Donnees de demonstration

Tant que les modules decisions, PDF, reclamations et e-mails ne sont pas integres, les ecrans de supervision sont presque vides. Pour la demonstration :

```powershell
& C:\xampp\php\php.exe database/demo_supervision.php
```

Le script ajoute 2 decisions, 1 document genere, 2 notifications et 2 reclamations, et refuse de s'executer si la base contient deja des decisions ou des reclamations. A supprimer des que les autres modules produisent leurs propres donnees.
