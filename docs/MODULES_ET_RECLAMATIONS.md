# Modules du relevé et objet de la réclamation

## Sources du catalogue
Les intitulés des enseignements sont normalisés pour l'affichage, à partir des fiches officielles de l'Université Abdelmalek Essaâdi pour ENSATE :

- 2AP : https://www.uae.ac.ma/formations/ensate/deux-annees-preparatoires-au-cycle-ingenieur
- GI : https://www.uae.ac.ma/formations/ensate/genie-informatique-options-1-genie-logiciel-2-systemes-dinformation-et-aide-la
- GC : https://www.uae.ac.ma/formations/ensate/genie-civil-options-1-batiment-et-travaux-publics-2-ouvrages-dart
- GSTR : https://www.uae.ac.ma/formations/ensate/genie-des-systemes-de-telecommunications-et-reseaux-options-1-systemes-de
- GM : https://www.uae.ac.ma/formations/ensate/genie-mecatronique-0
- SCM : https://www.uae.ac.ma/formations/ensate/supply-chain-management-options-1-ingenierie-automobile-2-logistique-et-transport
- BDIA : https://www.uae.ac.ma/en/node/4171
- CSSE (GCSE sur la fiche) : https://www.uae.ac.ma/en/node/4168

Le catalogue contient 291 entrées distinctes (y compris le PFE des sept filières). Les codes de la table sont des identifiants internes, et non des codes de modules officiels. Les fiches de programmes contiennent parfois plusieurs options sans identification de l'option de chaque module. Pour les étudiants fictifs de GI, GC, GSTR et SCM, sept modules du S5 sont attribués à titre d'exemple. Il ne s'agit pas d'une maquette d'option officielle ni des inscriptions réelles.

## Données et contrôle

`modules_catalogue` décrit les modules par programme et semestre du cycle.
`modules_suivis` associe les modules à un étudiant, une année universitaire et un semestre de l'année.
Le relevé d'un module affiche uniquement les inscriptions dont le semestre a été suivi et dont les résultats sont publiés dans `dossiers_academiques`. La requête est filtrée par l'identifiant de l'étudiant authentifié, non par la filière ou l'identifiant fourni par le navigateur. Le contrôleur contrôle l'appartenance à la sélection ; le modèle la vérifie de nouveau dans la transaction avant insertion. Le champ nom_module stocke le libellé, ce qui préserve le PDF et l'historique existants.

Pour la démonstration uniquement, la migration déduit le niveau historique de la classe courante (ex. GI1 en 2026-2027, 2AP2 en 2025-2026, 2AP1 en 2024-2025), génère les dossiers fictifs manquants des années antérieures et attribue les modules suivis correspondant à ce parcours. Les dossiers existants ne sont pas écrasés. En production, les dossiers et inscriptions aux modules doivent provenir du système de scolarité, notamment pour les passerelles, redoublements, changements de filière et options. Les semestres S1/S2 internes se rapportent à l'année et leur équivalent de cycle est affiché dans le sélecteur de modules.

## Réclamations
Le champ "Objet de la réclamation" propose les quatre motifs existants. Pour les trois premiers, le libellé devient l'objet enregistré. "Autre" révèle un objet personnalisé obligatoire. Une valeur d'objet fournie pour un motif prédéfini est ignorée côté serveur. La description reste obligatoire. Les codes motif, la base historique et les notifications sont conservés.

## Installation et tests
Sur une base existante, exécuter `php database/upgrade_modules.php`. Ce script exécute aussi la migration des règles si nécessaire. Ne pas réinstaller la base.
Exécuter `php tests/modules_reclamation.php` pour vérifier les règles PHP sans toucher à la base, et `python tests/modules_academiques.py`, `node tests/module_choices.js` pour les tests de données et de l'interface isolée.
