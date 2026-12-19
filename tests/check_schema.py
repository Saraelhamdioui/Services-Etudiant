from pathlib import Path
import sqlite3
p=Path(__file__).parent/'test.sqlite'
c=sqlite3.connect(p);c.execute('PRAGMA foreign_keys=ON')
def check(name,ok):
    assert ok,name
    print('PASS',name)
def reject(name,sql):
    try: c.execute(sql)
    except sqlite3.IntegrityError: c.rollback();print('PASS',name);return
    c.rollback();raise AssertionError(name)
check('19 tables',c.execute("SELECT count(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'").fetchone()[0]==19)
check('4 views',c.execute("SELECT count(*) FROM sqlite_master WHERE type='view'").fetchone()[0]==4)
check('101 fictitious students',c.execute('SELECT count(*) FROM etudiants').fetchone()[0]==101)
check('3 internal accounts',c.execute('SELECT count(*) FROM comptes_internes').fetchone()[0]==3)
check('email range',c.execute("SELECT count(*) FROM etudiants WHERE email IN ('etudiant0@etu.uae.ac.ma','etudiant100@etu.uae.ac.ma')").fetchone()[0]==2)
reject('service mismatch blocked','INSERT INTO demandes(id_etudiant,id_type_document,id_service) VALUES(1,1,2)')
reject('refusal requires reason',"INSERT INTO decisions_demandes(id_demande,id_agent,decision) VALUES(1,2,'REFUSEE')")
reject('invalid role/service',"UPDATE comptes_internes SET id_service=1 WHERE id_compte=1")
c.execute("INSERT INTO historique_actions(id_compte,action_code,objet_type) VALUES(1,'TEST','COMPTE')");c.commit()
reject('audit update blocked',"UPDATE historique_actions SET action_code='ALTERED'")
reject('audit delete blocked','DELETE FROM historique_actions')
print('All schema checks passed (SQLite translation; not MySQL).')
