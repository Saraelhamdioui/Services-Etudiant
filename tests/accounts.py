import sys,urllib.request,urllib.parse,urllib.error,http.cookiejar,re,sqlite3
from pathlib import Path
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None):
    data=None if form is None else urllib.parse.urlencode(form).encode()
    try:
        with c.open(base+'/?page='+page,data=data,timeout=20) as r:return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
def token(c,p):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(n,ok):assert ok,n;print('PASS',n,flush=True)
def login(c,u,p):return get(c,'login',{'csrf':token(c,'login'),'login':u,'password':p})
a=client();check('admin login',login(a,'admin','admin1234')[2].endswith('page=admin'));p='admin-comptes';t=token(a,p)
check('navigation home', 'Accueil</a>' in get(a,p)[1]);check('clickable dashboard filter','page=admin-demandes&amp;statut=EN_ATTENTE' in get(a,'admin')[1]);check('filtered results', 'Aucun résultat' in get(a,'admin-demandes&statut=REFUSEE')[1]);
form={'csrf':t,'action':'create','nom':'Test','prenom':'Nora','email':'nora@example.test','login':'nora','service':'1','password':'nora1234'}
check('create agent', 'Compte agent créé' in get(a,p,form)[1]);check('duplicate rejected',get(a,p,form)[0]==422);check('CSRF rejected',get(a,p,dict(form,csrf='x'))[0]==403)
db=sqlite3.connect(Path(__file__).parent/'test.sqlite');id=db.execute("SELECT id_compte FROM comptes_internes WHERE login='nora'").fetchone()[0];check('password hashed',db.execute('SELECT mot_de_passe_hash FROM comptes_internes WHERE id_compte=?',(id,)).fetchone()[0].startswith('$2y$'))
c=client();check('new agent login',login(c,'nora','nora1234')[2].endswith('page=agent'));check('agent cannot create account',get(c,p,dict(form,csrf=token(c,'agent')))[0]==403)
check('edit agent', 'Compte agent modifié' in get(a,p,dict(form,action='edit',id=id,prenom='Nour',service='2',password=''))[1]);check('service updated', 'Convention de stage' in get(c,'agent-demandes')[1] and 'Attestation de scolarité' not in get(c,'agent-demandes')[1]);
check('admin target protected',get(a,p,{'csrf':t,'action':'archive','id':1})[0]==404)
check('disable', 'Compte désactivé' in get(a,p,{'csrf':t,'action':'disable','id':id})[1]);check('disabled session invalidated',get(c,'agent')[2].endswith('page=login'));check('enable', 'Compte réactivé' in get(a,p,{'csrf':t,'action':'enable','id':id})[1]);check('reenabled login',login(c,'nora','nora1234')[2].endswith('page=agent'))
check('archive', 'Compte supprimé' in get(a,p,{'csrf':t,'action':'archive','id':id})[1]);check('archive preserved row',db.execute('SELECT actif,archive_le FROM comptes_internes WHERE id_compte=?',(id,)).fetchone()[0]==0 and db.execute('SELECT archive_le FROM comptes_internes WHERE id_compte=?',(id,)).fetchone()[0] is not None);check('archive removed from list','nora@example.test' not in get(a,p)[1]);check('archived session invalidated',get(c,'agent')[2].endswith('page=login'));check('audit target',db.execute("SELECT count(*) FROM historique_actions WHERE objet_id=? AND action_code='SUPPRESSION_AGENT'",(id,)).fetchone()[0]==1)
s=client();check('student navigation', 'page=student-demandes' in get(s,'student')[1]);d={'email':'etudiant0@etu.uae.ac.ma','apogee':'26000000','cin':'DEMO000'};check('student requests scoped','Attestation de scolarité' in get(s,'student-demandes',dict(d,csrf=token(s,'student-demandes')))[1]);check('student greeting','Bonjour,' in get(s,'student')[1]);check('identity required every operation','name="cin"' in get(s,'student-suivi')[1]);check('mixed identity rejected',get(s,'student-demandes',dict(d,cin='DEMO001',csrf=token(s,'student-demandes')))[0]==422)
print('All account and navigation checks passed.',flush=True)
