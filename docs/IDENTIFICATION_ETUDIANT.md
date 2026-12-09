# Identification temporaire des étudiants

## Installation du correctif

Appliquer uniquement sur Services-Etudiant-Corrige-Complet avec Correctif-Interface-Etudiant déjà intégré. Arrêter le serveur, sauvegarder les fichiers locaux puis extraire le ZIP à la racine du projet. Aucune migration SQL ni réinstallation. Une nouvelle identification est nécessaire après la mise à jour car les anciennes sessions ne contiennent pas la preuve de vérification.

## Fonctionnement

- Aucun compte, mot de passe, inscription ni jeton permanent pour un étudiant.
- Une identification par e-mail, Apogée et CIN ouvre une session de 15 minutes.
- L'identité est conservée côté serveur avec une empreinte des trois données vérifiées. À chaque accès aux services étudiants, la fiche est relue en base et comparée à cette empreinte. Une session expirée ou des identifiants modifiés imposent une nouvelle identification.
- Le dépôt ne reçoit plus l'identité par POST : le serveur détermine l'étudiant à partir de sa session. Les champs complémentaires et le récapitulatif sont conservés. Le CIN n'est pas affiché dans le récapitulatif.
- Quitter mon espace supprime l'identité, les brouillons et confirmations de la session, sans supprimer les demandes enregistrées ni le compte interne éventuel.
- Les pages de consultation utilisent la même session. Les fonctionnalités de dépôt et traitement des réclamations restent celles de la version de départ (non implémentées dans ce correctif).

## Tests

`php tests/session_expiry.php` : expiration et invalidation des anciennes sessions.

Pour les tests HTTP locaux, avec Python et PHP, utiliser exclusivement la base de test SQLite jetable :

```
python3 tests/sqlite_bridge.py init
php -S 127.0.0.1:8019 -t public tests/router.php
# Autre terminal
python3 tests/session_identity.py http://127.0.0.1:8019
```

Les anciens tests de dépôt, comptes, session et récapitulatif ont été adaptés au nouveau parcours. Réinitialiser la base SQLite de test et le compteur de tentatives de test entre les suites (dans une copie jetable du projet). Ne jamais lancer ces manipulations sur une base de production. La transaction réelle et le fonctionnement sous MySQL/XAMPP doivent être validés localement.
