import sys, urllib.request, urllib.parse, urllib.error, http.cookiejar, re
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None):
    data=None if form is None else urllib.parse.urlencode(form).encode()
    try:r=c.open(base+'/?page='+page,data=data);return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url

def token(c,p):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(name,ok):assert ok,name;print('PASS',name)
def login(c,u,p):return get(c,'login',{'csrf':token(c,'login'),'login':u,'password':p})
c=client();check('home available',get(c,'home')[0]==200);check('anonymous admin redirects',get(c,'admin')[2].endswith('page=login'))
check('CSRF rejects',get(c,'login',{'login':'admin','password':'admin1234'})[0]==403)
check('wrong password rejected',login(c,'admin','wrong')[0]==401)
check('injection rejected',login(c,"' OR 1=1 --",'x')[0]==401)
check('admin login',login(c,'admin','admin1234')[2].endswith('page=admin'))
check('admin sees both services','Scolarité' in get(c,'admin')[1] and 'Stage' in get(c,'admin')[1]);check('admin cannot access agent',get(c,'agent')[0]==403)
check('admin cannot POST mutation',get(c,'admin-demandes',{'csrf':'x'})[0]==405)
check('GET logout forbidden',get(c,'logout')[0]==405);check('logout',get(c,'logout',{'csrf':token(c,'admin')})[2].endswith('page=login'));check('logged out',get(c,'admin')[2].endswith('page=login'))
c=client();check('agent login',login(c,'agent','agent1234')[2].endswith('page=agent'));check('agent forbidden admin',get(c,'admin')[0]==403)
body=get(c,'agent-demandes')[1];check('school data isolated','Attestation de scolarité' in body and 'Convention de stage' not in body)
c=client();check('stage login',login(c,'stage','stage1234')[2].endswith('page=agent'));body=get(c,'agent-demandes')[1];check('stage data isolated','Convention de stage' in body and 'Attestation de scolarité' not in body)
c=client();defn={'email':'etudiant0@etu.uae.ac.ma','apogee':'26000000','cin':'DEMO000'}
check('student verified','Identité vérifiée' in get(c,'verify',dict(defn,csrf=token(c,'verify')))[1]);check('mixed identity rejected',get(c,'verify',dict(defn,cin='DEMO001',csrf=token(c,'verify')))[0]==422);check('student still unauthenticated',get(c,'admin')[2].endswith('page=login'))
check('last student verified','Identité vérifiée' in get(c,'verify',{'email':'etudiant100@etu.uae.ac.ma','apogee':'26000100','cin':'DEMO100','csrf':token(c,'verify')})[1])
if '--sqlite' in sys.argv:
    import sqlite3
    from pathlib import Path
    db=sqlite3.connect(Path(__file__).parent/'test.sqlite')
    c=client(); login(c,'agent','agent1234')
    db.execute('UPDATE comptes_internes SET actif=0 WHERE id_compte=2');db.commit()
    try:
        check('disabled account invalidates current session',get(c,'agent')[2].endswith('page=login'))
        check('disabled account cannot log in',login(client(),'agent','agent1234')[0]==401)
    finally:
        db.execute('UPDATE comptes_internes SET actif=1 WHERE id_compte=2');db.commit()
print('All HTTP smoke checks passed.')
