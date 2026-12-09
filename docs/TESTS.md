# Vérifications V2

- PHP : 29 fichiers contrôlés avec php -l ; JavaScript : node --check.
- Schéma SQLite : 10 contrôles réussis.
- Tests HTTP de régression : 23 réussis.
- Tests HTTP comptes agents et navigation : 27 réussis.
- Rendu de l’espace étudiant : Chromium avec HTML récupéré par HTTP et CSS injecté pour contourner le blocage de navigation locale ; largeurs 1440 et 390 px, sans dépassement horizontal. Pas un test end-to-end dans Chromium.

Les tests HTTP utilisent le serveur PHP et l’adaptateur SQLite. MySQL/PDO MySQL indisponibles dans cet environnement : la migration MySQL V2 et les triggers doivent être vérifiés sur XAMPP. Le téléchargement du logo depuis la source IEEE est bloqué dans cet environnement ; suivre le README pour l’intégrer localement.

## Rejouer (Linux, environnement de test uniquement)

```sh
python3 tests/sqlite_bridge.py init
python3 tests/check_schema.py
php -S 127.0.0.1:8019 -t public tests/router.php
# autre terminal
python3 tests/smoke.py http://127.0.0.1:8019 --sqlite
# Réinitialiser exclusivement la base SQLite et les limites de test avant la suite :
python3 tests/sqlite_bridge.py init
python3 tests/accounts.py http://127.0.0.1:8019
```

Les deux suites créent des données d’essai. Ne pas utiliser accounts.py sur MySQL, ne pas utiliser le routeur de test en production.

## Résultats HTTP

```text
PASS home available
PASS anonymous admin redirects
PASS CSRF rejects
PASS wrong password rejected
PASS injection rejected
PASS admin login
PASS admin sees both services
PASS admin cannot access agent
PASS admin cannot POST mutation
PASS GET logout forbidden
PASS logout
PASS logged out
PASS agent login
PASS agent forbidden admin
PASS school data isolated
PASS stage login
PASS stage data isolated
PASS student verified
PASS mixed identity rejected
PASS student still unauthenticated
PASS last student verified
PASS disabled account invalidates current session
PASS disabled account cannot log in
All HTTP smoke checks passed.
SMOKE_EXIT=0
initialized
PASS admin login
PASS navigation home
PASS clickable dashboard filter
PASS filtered results
PASS create agent
PASS duplicate rejected
PASS CSRF rejected
PASS password hashed
PASS new agent login
PASS agent cannot create account
PASS edit agent
PASS service updated
PASS admin target protected
PASS disable
PASS disabled session invalidated
PASS enable
PASS reenabled login
PASS archive
PASS archive preserved row
PASS archive removed from list
PASS archived session invalidated
PASS audit target
PASS student navigation
PASS student requests scoped
PASS student greeting
PASS identity required every operation
PASS mixed identity rejected
All account and navigation checks passed.
ACCOUNTS_EXIT=0
```

## Module Espace étudiant

```sh
python3 tests/sqlite_bridge.py init
php -S 127.0.0.1:8019 -t public tests/router.php
# autre terminal
python3 tests/depot.py http://127.0.0.1:8019
```

Couvre : liste des 4 documents depuis la base, formulaire dynamique, CSRF, formats (e-mail, Apogée, CIN, texte, dates), identité inexistante, dépôt des 4 types, service affecté côté serveur, valeurs enregistrées, référence unique, trace d'audit, isolation par service. L'adaptateur SQLite n'est pas transactionnel : l'atomicité (`PdoDatabase::transaction`) est à vérifier sur MySQL/XAMPP.
