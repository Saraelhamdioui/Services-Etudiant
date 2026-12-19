from pathlib import Path
import sqlite3
root = Path(__file__).resolve().parents[1]
db = sqlite3.connect(':memory:')
db.execute('PRAGMA foreign_keys=ON')
db.executescript((root/'database/schema.sql').read_text().replace('AUTO_INCREMENT','AUTOINCREMENT'))
db.executescript((root/'database/seed.sql').read_text())
sql = (root/'database/regles_academiques.sql').read_text()
db.executescript(sql)
def one(sql, params=()):
    return db.execute(sql, params).fetchone()
def check(ok, label):
    assert ok, label
    print('PASS:', label)
def record(cin, year):
    return one('SELECT inscrit,jury_valide,s1_suivi,s1_resultats,s2_suivi,s2_resultats FROM dossiers_academiques d JOIN etudiants e ON e.id_etudiant=d.id_etudiant JOIN annees_universitaires a ON a.id_annee=d.id_annee WHERE e.cin=? AND a.libelle=?',(cin,year))
check(one('SELECT COUNT(*) FROM dossiers_academiques')[0]==202,'202 dossiers fictifs')
check(record('DEMO000','2026-2027')==(1,0,1,1,0,0),'Mourad inscrit, S1 disponible, S2 non suivi, jury non validé')
check(record('DEMO000','2025-2026')==(1,1,1,1,1,1),'Mourad : année précédente validée')
check(record('DEMO001','2026-2027')==(1,0,1,0,0,0),'Yasmine : résultats non publiés')
check(record('DEMO002','2026-2027')[0]==0,'Amr : non inscrit')
check(one("SELECT COUNT(*) FROM champs_types_documents c JOIN types_documents t ON t.id_type_document=c.id_type_document WHERE t.code='SCOLARITE' AND c.code_champ='annee_universitaire'")[0]==1,'Année de scolarité présente')
check(one("SELECT COUNT(*) FROM champs_types_documents c JOIN types_documents t ON t.id_type_document=c.id_type_document WHERE t.code='CONVENTION' AND c.obligatoire=1 AND c.code_champ IN ('entreprise','adresse_entreprise')")[0]==2,'Champs entreprise obligatoires')
db.execute("UPDATE dossiers_academiques SET jury_valide=1 WHERE id_etudiant=1 AND id_annee=1")
db.commit()
before=one('SELECT COUNT(*) FROM demandes')[0]
db.executescript(sql)
check(one('SELECT COUNT(*) FROM dossiers_academiques')[0]==202,'Migration idempotente')
check(record('DEMO000','2026-2027')[1]==1,'Les validations modifiées sont conservées')
check(one('SELECT COUNT(*) FROM demandes')[0]==before,'Les demandes existantes sont conservées')
