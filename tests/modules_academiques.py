from pathlib import Path
import re, sqlite3
root = Path(__file__).resolve().parents[1]
db = sqlite3.connect(':memory:')
db.execute('PRAGMA foreign_keys=ON')
for file in ('schema.sql','seed.sql','regles_academiques.sql','modules_academiques.sql'):
    db.executescript((root/'database'/file).read_text().replace('AUTO_INCREMENT','AUTOINCREMENT'))
def check(ok,label):
    assert ok,label
    print('PASS:',label)
# Actual production SQL, rather than a substitute query.
query=re.search(r'return \$this->db->all\("([^"]+FROM modules_suivis[^"]+)"', (root/'app/Models/Demande.php').read_text()).group(1)
def modules(id):
    return db.execute(query,(id,)).fetchall()
check(db.execute('SELECT COUNT(*) FROM modules_catalogue').fetchone()[0]==291,'291 entries in published programme catalogue')
check(set(r[0] for r in db.execute('SELECT DISTINCT programme FROM modules_catalogue'))=={'2AP','GI','GC','GSTR','GM','SCM','BDIA','CSSE'},'2AP and seven engineering programmes')
m=modules(1)
check({r[2] for r in m}=={'2AP','GI'},'Mourad sees only preparation and GI')
check(len(m)==35,'Mourad: 28 preparatory modules + 7 GI modules')
check({r[3] for r in m if r[0]=='2025-2026'}=={3,4},'Previous year mapped to 2AP semesters 3 and 4')
check({r[3] for r in m if r[0]=='2026-2027'}=={1},'Current year no unfinished semester')
check(not any(r[0]=='2026-2027' for r in modules(2)),'Yasmine unpublished semesters are not selectable')
check(not any(r[0]=='2026-2027' for r in modules(3)),'Amr not enrolled in current year')
check({r[2] for r in modules(8)}=={'2AP','GI'},'GI2 student has no modules from another programme')
check(any(r[2]=='GI' and r[3]==3 for r in modules(8)),'GI2 has semester 3')
for row in db.execute('SELECT id_etudiant,filiere FROM etudiants'):
    student, programme = row
    check_programmes={r[2] for r in modules(student)}
    assert check_programmes <= {'2AP',programme[:-1]}, row
check(True,'All 101 demo students isolated by programme')
before = db.execute('SELECT COUNT(*) FROM modules_suivis').fetchone()[0]
requests = db.execute('SELECT COUNT(*) FROM demandes').fetchone()[0]
db.executescript((root/'database/modules_academiques.sql').read_text())
check(db.execute('SELECT COUNT(*) FROM modules_suivis').fetchone()[0]==before,'Migration idempotent')
check(db.execute('SELECT COUNT(*) FROM demandes').fetchone()[0]==requests,'Existing requests preserved')
db.execute('UPDATE dossiers_academiques SET s1_resultats=0 WHERE id_etudiant=1 AND id_annee=1')
check(not any(r[0]=='2026-2027' for r in modules(1)),'Publication checked at query time')
check(db.execute("SELECT type_valeur FROM champs_types_documents WHERE code_champ='nom_module'").fetchone()[0]=='SELECT','Module field selection')
