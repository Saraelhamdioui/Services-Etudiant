import sys, urllib.request, urllib.parse, urllib.error, http.cookiejar, re, sqlite3, hashlib
from pathlib import Path
base = sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
db = sqlite3.connect(Path(__file__).parent/'test.sqlite')
def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c, page, form=None):
    data = None if form is None else urllib.parse.urlencode(form).encode()
    try:
        with c.open(base+'/?page='+page, data=data, timeout=20) as r:
            return r.status, r.read().decode(), r.url
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode(), e.url
def token(c,p): return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(n,ok):
    assert ok,n; print('PASS',n,flush=True)
def count(sql,*a): return db.execute(sql,a).fetchone()[0]
def ident(n): return {'email':f'etudiant{n}@etu.uae.ac.ma','apogee':str(26000000+n),'cin':f'DEMO{n:03d}'}
def logout(c): return get(c,'student-logout',{'csrf':token(c,'student')})

# ---- 1. Nouvelle vérification après déconnexion, sans reconnexion automatique ----
c=client()
r=get(c,'student-access')
check('first access asks for verification',r[2].endswith('page=verify') and 'name="cin"' in r[1])
check('home button points to student-access','page=student-access' in get(c,'home')[1])
n=count('SELECT COUNT(*) FROM appareils_etudiants')
r=get(c,'verify',dict(ident(1),csrf=token(c,'verify')))
check('Yasmine verifies','Bonjour, Yasmine.' in r[1])
check('no persistent token is created',count('SELECT COUNT(*) FROM appareils_etudiants')==n)
r=get(c,'student-access')
check('active session still works',r[2].endswith('page=student') and 'Bonjour, Yasmine.' in r[1])
r=logout(c)
check('after logout anonymous','Bienvenue dans votre espace étudiant.' in r[1] and 'Yasmine' not in r[1])
r=get(c,'student-access')
check('after logout access requires all three fields',r[2].endswith('page=verify') and all('name="'+x+'"' in r[1] for x in ['email','apogee','cin']) and 'Yasmine' not in r[1])
check('home access also requires verification',get(c,'student-access')[2].endswith('page=verify'))
check('direct verify remains anonymous','name="cin"' in get(c,'verify')[1])
check('requests are protected after logout','name="cin"' in get(c,'student-demandes')[1])
get(c,'verify',dict(ident(0),csrf=token(c,'verify')))
check('Mourad can switch on same browser','Bonjour, Mourad.' in get(c,'student-access')[1] and 'Yasmine' not in get(c,'student')[1])
logout(c)
check('second logout also requires verification',get(c,'student-access')[2].endswith('page=verify'))
check('other browser must verify',get(client(),'student-access')[2].endswith('page=verify'))
# Simule un véritable jeton V3 resté sur un navigateur après une ancienne déconnexion.
legacy='b'*64; digest=hashlib.sha256(legacy.encode()).hexdigest()
db.execute('INSERT INTO appareils_etudiants(jeton_hash,id_etudiant) VALUES (?,?)',(digest,2));db.commit()
jar=http.cookiejar.CookieJar(); f=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
jar.set_cookie(http.cookiejar.Cookie(0,'ensa_student_verified',legacy,None,False,'127.0.0.1',False,False,'/',True,False,None,True,None,None,{'HttpOnly':None},False))
r=get(f,'student-access')
check('valid legacy token cannot restore Yasmine',r[2].endswith('page=verify') and 'Yasmine' not in r[1])
check('legacy token revoked in database',count('SELECT COUNT(*) FROM appareils_etudiants WHERE jeton_hash=?',digest)==0)
check('legacy cookie expired in browser',not any(x.name=='ensa_student_verified' for x in jar))
f=client();f.addheaders=[('Cookie','ensa_student_verified='+legacy)]
check('replayed legacy cookie cannot log in',get(f,'student-access')[2].endswith('page=verify'))
f=client(); f.addheaders=[('Cookie','ensa_student_verified='+'a'*64)]
check('forged cookie rejected',get(f,'student-access')[2].endswith('page=verify'))
f=client(); f.addheaders=[('Cookie','ensa_student_verified=invalid')]
check('malformed cookie rejected',get(f,'student-access')[2].endswith('page=verify'))
n=count('SELECT COUNT(*) FROM appareils_etudiants'); d=client()
get(d,'verify',dict(ident(5),cin='DEMO006',csrf=token(d,'verify')))
check('failed verification stores nothing',count('SELECT COUNT(*) FROM appareils_etudiants')==n and get(d,'student-access')[2].endswith('page=verify'))

# ---- 2. Récapitulatif avant envoi ----
good={'organisme':'Orange Maroc','date_debut':'2027-07-01','date_fin':'2027-08-31'}
def fill(c,tid,champs=None,idn=7):
    if get(c,'student')[2].endswith('page=verify'):
        get(c,'verify',dict(ident(idn),csrf=token(c,'verify')))
    f=dict(csrf=token(c,'student-depot'),type=str(tid))
    for k,v in (champs or {}).items(): f['champ[%s][%s]'%(tid,k)]=v
    return f
c=client(); before=count('SELECT COUNT(*) FROM demandes'); vb=count('SELECT COUNT(*) FROM valeurs_champs_demandes')
st,body,url=get(c,'student-depot',fill(c,4,good))
check('submit redirects to summary',st==200 and url.endswith('page=student-depot-recap'))
check('nothing saved before confirmation',count('SELECT COUNT(*) FROM demandes')==before)
for needle in ['Convention de stage','Orange Maroc','01/07/2027','31/08/2027','etudiant7@etu.uae.ac.ma','26000007','Identité','Vérifiée','Confirmer et envoyer','Modifier ma demande']:
    check('summary shows '+needle,needle in body)
check('summary reloadable, still unsaved',get(c,'student-depot-recap')[0]==200 and count('SELECT COUNT(*) FROM demandes')==before)
# Modifier
st,form,url=get(c,'student-depot',{'csrf':token(c,'student-depot-recap'),'action':'edit'})
check('edit returns to the form with all values kept',st==200 and 'name="type"' in form and 'value="Orange Maroc"' in form and 'value="2027-08-31"' in form and 'name="email"' not in form and 'name="cin"' not in form and re.search(r'name="type" value="4"[^>]*checked',form) is not None)
check('summary no longer reachable after edit',get(c,'student-depot-recap')[2].endswith('page=student-depot'))
check('still nothing saved after edit',count('SELECT COUNT(*) FROM demandes')==before)
# modification puis nouveau récapitulatif
f=fill(c,4,dict(good,organisme='Maroc Telecom'))
st,body,url=get(c,'student-depot',f)
check('modified value shown in new summary','Maroc Telecom' in body and 'Orange Maroc' not in body)
# validation toujours appliquée avant le récapitulatif
bad=client(); r=get(bad,'student-depot',fill(bad,4,dict(good,organisme='')))
check('invalid input stays on form (422), no summary',r[0]==422 and not r[2].endswith('recap') and 'est obligatoire' in r[1])
r=get(bad,'verify',dict(ident(8),cin='DEMO999',csrf=token(bad,'student')))
check('wrong identity rejected',r[0]==422 and 'ne correspondent pas' in r[1])
# confirmation
bad2={'csrf':token(c,'student-depot-recap'),'action':'confirm'}
st,body,url=get(c,'student-depot',bad2)
check('confirm saves and redirects to receipt',url.endswith('page=student-depot-confirmation') and 'DEM-' in body)
row=db.execute('SELECT id_etudiant,id_type_document,id_service FROM demandes ORDER BY id_demande DESC LIMIT 1').fetchone()
check('saved exactly once with confirmed values',count('SELECT COUNT(*) FROM demandes')==before+1 and row==(8,4,2) and count("SELECT COUNT(*) FROM valeurs_champs_demandes WHERE valeur='Maroc Telecom'")==1 and count("SELECT COUNT(*) FROM valeurs_champs_demandes WHERE valeur='Orange Maroc'")==0 and count('SELECT COUNT(*) FROM valeurs_champs_demandes')==vb+3)
r=get(c,'student-depot',{'csrf':token(c,'student'),'action':'confirm'})
check('double confirmation does not duplicate',count('SELECT COUNT(*) FROM demandes')==before+1 and r[2].endswith('page=student-depot'))
# sécurité
check('confirm without summary does nothing',get(x:=client(),'student-depot',{'csrf':token(x,'student-depot'),'action':'confirm'})[2].endswith('page=verify') and count('SELECT COUNT(*) FROM demandes')==before+1)
y=client(); get(y,'student-depot',fill(y,1,idn=9))
check('confirm without CSRF refused',get(y,'student-depot',{'action':'confirm'})[0]==403 and count('SELECT COUNT(*) FROM demandes')==before+1)
check('recap inaccessible from another session',get(client(),'student-depot-recap')[2].endswith('page=verify'))
z=client(); get(z,'student-depot',fill(z,1,idn=9)); get(z,'verify',dict(ident(10),csrf=token(z,'verify')))
r=get(z,'student-depot',{'csrf':token(z,'student'),'action':'confirm'})
check('identity switch invalidates pending summary',r[2].endswith('page=student-depot') and count('SELECT COUNT(*) FROM demandes')==before+1)

# ---- 3. « Voir mes demandes » sans nouvelle vérification ----
m=client(); get(m,'verify',dict(ident(11),csrf=token(m,'verify')))
r=get(m,'student-demandes')
check('logged in: Mes demandes opens directly, no identity form',r[0]==200 and r[2].endswith('page=student-demandes') and 'name="cin"' not in r[1] and 'Mes demandes' in r[1] and 'student-results' in r[1])
get(m,'student-depot',fill(m,1,idn=11)); get(m,'student-depot',{'csrf':token(m,'student-depot-recap'),'action':'confirm'})
rc=get(m,'student-depot-confirmation'); check('receipt has Voir mes demandes link','page=student-demandes' in rc[1])
r=get(m,'student-demandes')
check('list shows the new request, no verification page','Réf. DEM-' in r[1] and 'Attestation de scolarité' in r[1] and 'name="cin"' not in r[1])
o=client(); get(o,'verify',dict(ident(12),csrf=token(o,'verify')))
check('list is scoped to the logged-in student','Réf. DEM-' not in get(o,'student-demandes')[1])
check('anonymous still must verify',  'name="cin"' in get(client(),'student-demandes')[1])
logout(m)
check('after logout verification is required again','name="cin"' in get(m,'student-demandes')[1])
check('suivi uses verified session','name="cin"' not in get(o,'student-suivi')[1])
print('All direct-list checks passed.')

# ---- 4. Page « Mes demandes » : liste seule, aucun avertissement PHP ----
w=client(); get(w,'verify',dict(ident(13),csrf=token(w,'verify')))
for how,r in [('direct access',get(w,'student-demandes')),('after identity form',get(w,'student-demandes',dict(ident(13),csrf=token(w,'student-demandes'))))]:
    check('Mes demandes '+how+': no PHP warning',not re.search(r'Warning|Notice|Undefined|Fatal',r[1]))
    check('Mes demandes '+how+': no verification message','Identité vérifiée' not in r[1] and 'Renseignez vos trois' not in r[1] and 'alert success' not in r[1])
    check('Mes demandes '+how+': list section present','student-results' in r[1])
    check('Mes demandes '+how+': title shown once',r[1].count('Mes demandes')==r[1].count('<title>Mes demandes')+1 and '<h2>Mes demandes</h2>' not in r[1])
r=get(w,'student-suivi',dict(ident(13),csrf=token(w,'student-suivi')))
check('suivi uses verified session without warning','name="cin"' not in r[1] and not re.search(r'Warning|Undefined',r[1]))
print('All Mes demandes display checks passed.')
print('All review/trust checks passed.')
