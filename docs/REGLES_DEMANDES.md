# Conditions de dépôt des demandes

Règles métier proposées pour la démonstration ENSA Services, non présentées comme un règlement officiel de l'établissement.

- Scolarité : inscription confirmée pour l'année sélectionnée.
- Réussite : validation par le jury pour l'année sélectionnée.
- Notes : semestres suivis et résultats disponibles. Un relevé annuel couvre S1 et S2. Le relevé complet couvre tous les semestres suivis enregistrés dans le dossier. Pour un module, le semestre concerné doit être suivi et publié ; aucun catalogue officiel de modules n'est disponible dans la base fictive.
- Convention : champs obligatoires, entreprise et adresse incluses, dates valides, fin strictement postérieure au début.
- Doublons : même étudiant, même document et mêmes paramètres (année, semestre, module ou informations du stage) pour un dépôt en attente ou accepté, non encore traité. Les demandes refusées ou traitées ne bloquent pas un nouveau dépôt. Le verrou de l'étudiant sérialise les dépôts concurrents dans la transaction InnoDB.

Les contrôles sont effectués côté serveur avant l'insertion et l'envoi de l'e-mail. En cas d'échec, le formulaire reste affiché avec le message et les valeurs saisies. Les dépôts réussis terminent l'identification comme auparavant.

## Installation sur une base existante

Exécuter `php database/upgrade_regles.php`. La migration est additive et idempotente. Elle ne remplace ni les demandes ni les dossiers académiques déjà existants. Les années de démonstration sont 2025-2026 et 2026-2027. Une nouvelle installation exécute également la migration.

Les indicateurs de la table `dossiers_academiques` sont fictifs. En production, seuls les services habilités ou une source académique officielle doivent les renseigner. Aucun dossier réel n'est créé automatiquement.

## Scénarios de vérification

| Étudiant | 2026-2027 | 2025-2026 |
|---|---|---|
| Mourad El Khatib (DEMO000) | Inscrit, S1 publié, S2 non suivi, jury non validé | S1/S2 publiés, jury validé |
| Yasmine El Alami (DEMO001) | Inscrite, S1 non publié | Jury non validé |
| Amr El Ghazi (DEMO002) | Non inscrit | Jury validé |

Sur une base où une demande identique existe déjà, un scénario autrement éligible peut être bloqué par le contrôle de doublon. Utiliser une référence existante pour le suivi. Les limites mensuelles ne sont pas introduites.

`php tests/regles_demandes.php` teste les règles et le contrôle d'insertion avec un adaptateur simulé sans modifier la base. `python tests/regles_academiques.py` vérifie la migration SQL avec une traduction SQLite.
