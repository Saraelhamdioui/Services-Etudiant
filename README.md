# ENSA Services | GI2 2026/2027

Version 2 / MVC réalisé pour Houda Rabih : base de données, authentification interne, contrôle des rôles, vérification ponctuelle des étudiants et design partagé. Application de démonstration uniquement, aucune donnée institutionnelle réelle et aucun e-mail envoyé.

## Installation Windows (XAMPP + VS Code)

1. Extraire le ZIP dans un dossier de travail, **hors htdocs** (par exemple Documents). Ouvrir le dossier `ENSA-Services` dans VS Code.
2. Dans XAMPP Control Panel, démarrer MySQL. Apache est inutile pour le serveur PHP local.
3. Dans le terminal PowerShell de VS Code :

```powershell
Copy-Item config/database.example.php config/database.php
& C:\xampp\php\php.exe -v
& C:\xampp\php\php.exe database/install.php
& C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

Si MySQL utilise un port ou un mot de passe différent, modifier `config/database.php` avant l'installation. La base `ensa_services` doit être vide ; le script ne supprime aucune donnée existante. PHP 8.1+ avec PDO MySQL, MySQL 8.0.16+ ou MariaDB avec CHECK et SIGNAL. Aucun Composer, npm, React ou CDN requis. Ne pas exposer le serveur PHP local publiquement.

Ouvrir http://127.0.0.1:8000/ . Arrêter le serveur avec Ctrl+C.

## Mise à jour des formulaires (V4)

Sur une base déjà installée, exécuter depuis le dossier du projet : `php database/upgrade_v4.php`. Cette migration configure les cinq années universitaires (2026-2027 à 2022-2023), met 2026-2027 comme année courante et ajoute les nouveaux champs des demandes sans supprimer les demandes ni leurs anciennes valeurs. Après toute mise à jour du référentiel des années, relancer cette migration. Les nouvelles installations intègrent directement ces changements via `database/install.php`.

## Comptes de démonstration

| Profil | Login | Mot de passe |
|---|---|---|
| SuperAdmin | admin | admin1234 |
| Agent Scolarité | agent | agent1234 |
| Agent Stage | stage | stage1234 |

Les mots de passe sont hachés avec bcrypt. Ces identifiants faibles ne doivent jamais être utilisés en production.

Étudiants fictifs (40 étudiantes, 61 étudiants, 101 adresses conservées) : de `etudiant0@etu.uae.ac.ma` à `etudiant100@etu.uae.ac.ma`, Apogée de `26000000` à `26000100`, CIN de `DEMO000` à `DEMO100`. Pas de mot de passe étudiant selon la conception. Ces adresses sont des données de test uniquement : ne pas envoyer de courrier vers celles-ci. Utiliser un collecteur local d'e-mails lors du développement du module notifications.

## Organisation MVC

- `app/Core` : routeur, connexion PDO, helpers, protection contre les tentatives répétées.
- `app/Models` : requêtes liées aux comptes internes et aux étudiants.
- `app/Services` : authentification, vérification et journalisation.
- `app/Controllers` : gestion des requêtes HTTP.
- `app/Views` : vues PHP et layout commun.
- `public` : seul dossier exposé au navigateur, CSS et JS autonomes.
- `database` : schéma, deux triggers de protection du journal, données fictives et installateur.
- `tests` : tests HTTP et schéma SQLite de test (adaptateur Python réservé aux tests).
- `docs` : indications pour l'intégration et bilan des vérifications.

## Périmètre

Fonctionnel : connexion et déconnexion des comptes internes, sessions, CSRF, hachage, requêtes paramétrées, contrôle des droits côté serveur, contrôle du compte actif, vérification des trois données étudiant, tableau de bord et listes en lecture seule avec isolation par service, journal de connexion/déconnexion, gestion des agents (création, modification, désactivation, réactivation, suppression logique), cartes cliquables, filtres par statut et consultation étudiant après vérification. Le schéma comprend les 14 tables et 4 vues de la conception ; cinq demandes fictives en attente sont fournies pour les essais. Les noms des vues et champs complémentaires de la convention sont des choix d'implémentation.

À intégrer par l'équipe : soumission des demandes, décisions et vérification des transitions de statuts, PDF, réclamations, envoi local d'e-mails, filtres avancés. Les modèles PDF et les règles précises de leurs champs doivent être validés avant génération. Les écrans de lecture ne simulent pas des actions métier terminées. Pour chaque future opération, appliquer les vérifications d'identité, de rôle, de service et de propriété côté serveur ; ne pas faire confiance aux champs envoyés par le navigateur. Le statut TRAITEE exige le PDF et la notification enregistrée ; la décision unique et le motif obligatoire sont des règles à appliquer aussi dans la transaction métier. Ne pas utiliser les identifiants faibles ni la vérification par trois identifiants seuls pour un déploiement réel.

## Tests

Les tests HTTP peuvent aussi s'exécuter contre MySQL après installation (Python 3 facultatif) : `python tests/smoke.py http://127.0.0.1:8000`. Exécuter sur une base de démonstration neuve et sans tentatives récentes, car la limitation par IP s'applique. Les tests de désactivation optionnels `--sqlite` ne doivent être exécutés que sur l'adaptateur de test SQLite. Voir `docs/TESTS.md`.

## Mise à jour de la version 1 (sans réinstallation)

Arrêter PHP, extraire la version 2 dans un nouveau dossier, copier l’ancien `config/database.php` dans le nouveau projet puis exécuter :

```powershell
& C:\xampp\php\php.exe database/upgrade_v2.php
& C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

Le script conserve les clés, les demandes, les comptes et l’historique existants. Il ajoute `archive_le` et remplace uniquement les noms des anciens étudiants de démonstration dont les identifiants correspondent exactement. Il ne faut pas relancer install.php sur la base existante. Sauvegarder la base avant toute migration.

### Logo ENSA

Le layout utilise `public/assets/ensa-logo.jpg` si ce fichier existe. Le logo peut être téléchargé sur Windows depuis la référence IEEE Morocco :

```powershell
Invoke-WebRequest -Uri "https://skillup.ieee-morocco.org/images/2023/04/03/ensa-logo-23-800.jpg" -OutFile "public/assets/ensa-logo.jpg"
```

Si le téléchargement échoue, enregistrer manuellement l’image à cet emplacement. Le pictogramme académique reste affiché en attendant.

### Filières

GI, GC, GSTR, GM, SCM, BDIA, CSSE, avec niveaux 1 à 3. Les sept intitulés correspondent à la liste de l’ADE (https://www.thephoenix-ade.com/espace-etudiant/cours) ; la brochure institutionnelle 2024 distingue six filières et des options. Confirmer la nomenclature officielle actuelle avant usage institutionnel.

### Comptes agents

La suppression est logique : le compte disparaît de la liste, est désactivé et reste dans la base pour préserver les décisions et le journal. Les identifiants/e-mails archivés ne peuvent pas être réutilisés. La création, l’édition et la suppression sont réservées à l’administrateur.

## Module Espace étudiant (dépôt de demande)

Routes : `?page=student` (accueil, bouton « Déposer une demande »), `?page=student-depot` (formulaire GET / enregistrement POST), `?page=student-depot-confirmation` (numéro et date de dépôt).

- Les quatre documents et les champs complémentaires viennent des tables `types_documents` et `champs_types_documents` : aucun nom n'est écrit en dur. Ajouter un champ dans cette table l'affiche automatiquement dans le formulaire.
- Le service responsable est lu dans `types_documents.id_service` côté serveur ; l'étudiant ne le choisit pas. La demande, ses valeurs (`valeurs_champs_demandes`) et la trace `DEPOT_DEMANDE` (`historique_actions`) sont enregistrées dans une seule transaction.
- Identité vérifiée à chaque dépôt avec `IdentityService::verify()` (e-mail, Apogée, CIN) ; l'identifiant étudiant n'est jamais lu depuis le navigateur. Limitation de tentatives (portée `depot`).
- Référence calculée, sans nouvelle colonne : `DEM-<année de dépôt>-<id_demande sur 6 chiffres>` (ex. DEM-2026-000006), unique car basée sur la clé primaire.
- Validation : serveur (référence) et navigateur (`public/assets/app.js`, confort de saisie). Aucune migration de base n'est nécessaire.

## Services complémentaires (Yasmine)

Après mise à jour du projet, exécuter une seule fois :

```bash
php database/upgrade_yasmine.php
```

Cette migration ajoute les champs de l'attestation de scolarité (année universitaire et année d'étude) et les informations de l'entreprise pour la convention de stage. Elle est additive et peut être relancée sans créer de doublons.

### Configuration des e-mails

Copier `.env.example` vers `.env`, puis renseigner les identifiants SMTP. Exemple Gmail : `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`, `MAIL_USERNAME`, `MAIL_PASSWORD` (mot de passe d'application), `MAIL_FROM` et `MAIL_FROM_NAME`. Le fichier `.env` est lu automatiquement par `app/bootstrap.php`. Si `MAIL_HOST` n'est pas défini, l'application utilise `mail()` de PHP ; sous XAMPP, cette fonction doit être configurée dans `php.ini` et `sendmail.ini`.

Les décisions d'acceptation/refus déclenchent une notification enregistrée. À l'acceptation, le PDF correspondant est généré immédiatement ; l'étudiant le télécharge depuis son espace. Les notifications et leurs statuts d'envoi sont visibles dans le suivi étudiant et l'espace interne des réclamations.

### Modèles PDF

Les quatre modèles sont définis dans `templates/pdf/` et générés par `app/Services/PdfService.php`. Le logo couleur `public/assets/ensa-logo.jpg` est intégré au PDF. Les champs de l'entreprise et du stage sont collectés dans le formulaire de convention. Les notes détaillées ne sont pas présentes dans la base de données du projet : le relevé généré indique explicitement que les résultats doivent être complétés/validés par le service pédagogique.
