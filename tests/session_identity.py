"""Run on the disposable SQLite test server only, after sqlite_bridge.py init."""
import sys, urllib.request, urllib.parse, urllib.error, http.cookiejar, re, sqlite3, hashlib
from pathlib import Path
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
db=sqlite3.connect(Path(__file__).parent/'test.sqlite')
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None):
    try:
        with c.open(base+'/?page='+page,data=None if form is None else urllib.parse.urlencode(form).encode(),timeout=30) as r: return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e: return e.code,e.read().decode(),e.url
def token(r): return re.search(r'name="csrf" value="([a-f0-9]+)"',r[1]).group(1)
def check(name,ok): assert ok,name; print('PASS',name,flush=True)
def ident(c,n): return get(c,'verify',{'csrf':token(get(c,'verify')),'email':f'etudiant{n}@etu.uae.ac.ma','apogee':str(26000000+n),'cin':f'DEMO{n:03d}'})
def count(): return db.execute('SELECT COUNT(*) FROM demandes').fetchone()[0]
def post(c,t,**kw): return get(c,'student-depot',dict(csrf=t,**kw))
initial=count(); c=client()
r=get(c,'student-depot&type=4'); check('anonymous direct form requires identity',r[2].endswith('page=verify'))
r=post(c,token(r),type='1',email='etudiant0@etu.uae.ac.ma',apogee='26000000',cin='DEMO000'); check('anonymous POST cannot deposit even with identity fields',r[2].endswith('page=verify') and count()==initial)
r=ident(c,0); check('Mourad identified',r[2].endswith('page=student') and 'Bonjour, Mourad.' in r[1])
r=get(c,'student-depot&type=4'); t=token(r); check('no second identity input or raw CIN',all('name="'+k+'"' not in r[1] for k in ['email','apogee','cin','id_etudiant']) and 'DEMO000' not in r[1] and 'Identité vérifiée' in r[1] and 'Continuer' in r[1])
fields={'type':'4','champ[4][organisme]':'Orange Maroc','champ[4][date_debut]':'2027-07-01','champ[4][date_fin]':'2027-08-31'}
r=post(c,t,**dict(fields,**{'champ[4][date_fin]':'2027-06-01'})); check('invalid dates rejected without losing session',r[0]==422 and 'Mourad' in r[1] and count()==initial)
r=post(c,t,**dict(fields,id_etudiant='2',email='etudiant1@etu.uae.ac.ma',apogee='26000001',cin='DEMO001',id_service='1')); check('review uses verified identity, ignores spoofed fields',r[2].endswith('page=student-depot-recap') and 'Mourad El Khatib' in r[1] and 'etudiant1@etu.uae.ac.ma' not in r[1] and 'DEMO000' not in r[1] and count()==initial)
r=post(c,token(r),action='edit'); check('edit retains fields but not identity inputs','value="Orange Maroc"' in r[1] and 'name="cin"' not in r[1])
r=post(c,token(r),**fields); t=token(r)
check('CSRF required for confirmation',post(c,'wrong',action='confirm')[0]==403 and count()==initial)
r=post(c,t,action='confirm',id_etudiant='2',id_service='1'); row=db.execute('SELECT id_etudiant,id_type_document,id_service,statut FROM demandes ORDER BY id_demande DESC LIMIT 1').fetchone(); check('confirmation saved for Mourad and Stage',r[2].endswith('page=student-depot-confirmation') and row==(1,4,2,'EN_ATTENTE') and count()==initial+1)
check('repeat confirmation cannot duplicate',post(c,t,action='confirm')[2].endswith('page=student-depot') and count()==initial+1)
for page in ('student-demandes','student-reclamation','student-suivi'):
    r=get(c,page); check(page+' opens without identity form',r[0]==200 and r[2].endswith('page='+page) and 'name="cin"' not in r[1])
r=post(c,t,type='1'); check('second document without re-identification',r[2].endswith('page=student-depot-recap'))
# Changing a verified identifier must invalidate the pending request before writing.
db.execute("UPDATE etudiants SET cin='REVOKED000' WHERE id_etudiant=1");db.commit()
try:
    r=post(c,t,action='confirm');check('changed database identity invalidates confirmation',r[2].endswith('page=verify') and count()==initial+1 and 'name="cin"' in r[1])
finally:
    db.execute("UPDATE etudiants SET cin='DEMO000' WHERE id_etudiant=1");db.commit()
r=ident(c,1); check('Yasmine identifies after invalidation','Bonjour, Yasmine.' in r[1]); t=token(r)
r=post(c,t,type='1');check('Yasmine review uses her identity','Yasmine El Alami' in r[1]);r=get(c,'student-logout',{'csrf':token(r)});check('Quitter mon espace clears identity and pending request',r[2].endswith('page=verify') and 'Yasmine' not in r[1]);check('old confirmation inaccessible',get(c,'student-depot-recap')[2].endswith('page=verify'))
check('old CSRF rejected',post(c,t,action='confirm')[0]==403 and count()==initial+1)
r=ident(c,0);check('Mourad returns without old pending request',post(c,token(r),action='confirm')[2].endswith('page=student-depot') and count()==initial+1)
print('All session identity checks passed.')
