# Espace Agent (module Meryem)

Interface commune aux agents Scolarité et Stage. Le service est lu dans le compte authentifié (`AuthService::current()`), jamais depuis le navigateur.

| Route | Méthode | Rôle |
|---|---|---|
| `?page=agent` | GET | Tableau de bord du service (totaux, répartition par type) |
| `?page=agent-demandes` | GET | Liste, recherche (Apogée / référence / n°) et filtres statut, type, période |
| `?page=agent-demande&id=N` | GET | Détails d'une demande (404 si elle n'appartient pas au service) |
| `?page=agent-decision` | POST | Acceptation (`action=accept`) ou refus (`action=refuse` + `motif` obligatoire) |
| `?page=agent-historique` | GET | Demandes décidées (acceptées, refusées, traitées), mêmes filtres, lecture seule |

Pagination : 10 lignes par page, avec numéros de pages, info « Affichage x–y sur N » et filtres conservés.

Fichiers : `AgentController`, `Models/AgentDemande` (lecture), `Services/AgentDecisionService` (transaction), `Views/agent/*`, `public/assets/agent.css|js`, `tests/agent.py`.
Seul fichier partagé modifié : `app/Core/Application.php` (page POST `agent-decision` autorisée + aiguillage des 5 pages agent vers `AgentController`). Champs complémentaires : affichés s’ils sont obligatoires pour le type ou renseignés (anciens champs `legacy_*` inclus).

Décision : une transaction insère `decisions_demandes` (UNIQUE sur `id_demande`), met à jour `demandes.statut` et `date_decision` (valeur identique), puis trace `ACCEPTATION_DEMANDE` / `REFUS_DEMANDE` (`objet_type='DEMANDE'`) dans `historique_actions`.
Le statut TRAITEE n'est jamais produit ici (PDF et notification : autres modules) mais il est affiché et filtré.

Tests : `python3 tests/sqlite_bridge.py init`, lancer le serveur avec `tests/router.php`, puis `python3 tests/agent.py http://127.0.0.1:8019`. L'atomicité réelle (rollback) est à vérifier sur MySQL/XAMPP.
