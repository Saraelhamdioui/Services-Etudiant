# ENSA Services : refonte du guichet public (étape 1)

Base de travail : commit 6fe54ed169e1cc116881617492968d828e698c1e.

La racine du site affiche désormais le formulaire d'identification. Les anciennes
routes étudiant restent compatibles. La vérification et la session existantes
sont conservées. Les quatre démarches existantes et les types de documents sont
présentés en liste. Le thème de la page publique s'inspire des tons noyer de
Walnut Grove, avec l'identité institutionnelle et le logo ENSA conservés.

Le ZIP est un correctif à extraire dans la racine du projet existant, après
vérification de git status. Aucun fichier de configuration ni fichier SQL
n'est fourni : ne pas réinstaller la base.

## Validation locale

Depuis la racine du projet, après extraction :

```powershell
Get-ChildItem app -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
& C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

Ouvrir http://127.0.0.1:8000/ et tester l'identification avec
etudiant0@etu.uae.ac.ma, Apogée 26000000, CIN DEMO000.

Facultatif, dans un deuxième terminal si Python est installé :

```powershell
python tests/portal_design.py http://127.0.0.1:8000
```

Le test utilise un étudiant de démonstration et ne dépose aucune demande.
Le contrôle visuel et le fonctionnement PHP/MySQL doivent être validés sous
XAMPP avant le commit. Le JavaScript a été vérifié avec node --check.
La base, les décisions des agents, les PDF et les notifications ne sont pas modifiés
par ce correctif. La fusion des deux options de suivi et la logique d'envoi finale
sont prévues dans les étapes suivantes.
