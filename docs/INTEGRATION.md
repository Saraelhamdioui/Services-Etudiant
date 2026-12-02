# Contrats d'intégration

Les futures routes POST sont à ajouter explicitement dans `app/Core/Application.php` avec CSRF et contrôles d'accès. `AuthService::current()` recharge le compte et son service depuis la base à chaque requête ; `AuthService::allowed()` vérifie rôle et, si fourni, service. `IdentityService::verify()` doit être appelée à chaque opération étudiant, sans accepter un id étudiant fourni par le navigateur. Les requêtes de l'agent doivent toujours être filtrées par son service authentifié. Le SuperAdmin ne traite jamais les demandes ni les réclamations.

Utiliser `app/Views/layouts/main.php` et les classes CSS existantes. Ne pas dupliquer les contrôleurs de Scolarité et Stage. Chaque membre crée sa branche et ajoute son module sans écraser les autres. Les modèles et contrôleurs supplémentaires sont à créer au besoin (YAGNI). Les fichiers de configuration locale, les données de tests et documents générés sont ignorés par Git.

Propositions Jira pour Houda : AUTH-01 schéma et jeux fictifs ; AUTH-02 connexion interne ; AUTH-03 sessions et permissions ; AUTH-04 identité étudiant ; AUTH-05 layout et design commun ; AUTH-06 tests de sécurité fonctionnelle.
