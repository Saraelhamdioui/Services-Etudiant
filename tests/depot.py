import sys,urllib.request,urllib.parse,urllib.error,http.cookiejar,re,sqlite3
from pathlib import Path
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None):
    data=None if form is None else urllib.parse.urlencode(form).encode()
    try:
        with c.open(base+'/?page='+page,data=data,timeout=20) as r:return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
def token(c,p): return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(n,ok): assert ok,n; print('PASS',n,flush=True)
db=sqlite3.connect(Path(__file__).parent/'test.sqlite')
def count(sql,*a): return db.execute(sql,a).fetchone()[0]
ID={'email':'etudiant0@etu.uae.ac.ma','apogee':'26000000','cin':'DEMO000'}
def verify(c): return get(c,'verify',dict(ID,csrf=token(c,'verify')))
def post(c,tid,fields):
    f={'csrf':token(c,'student-depot'),'type':str(tid)}
    for k,v in fields.items(): f[f'champ[{tid}][{k}]']=v
    return get(c,'student-depot',f)
def confirm(c): return get(c,'student-depot',{'csrf':token(c,'student-depot-recap'),'action':'confirm'})
def deposit(c,tid,fields):
    r=post(c,tid,fields)
    if r[2].endswith('page=student-depot-recap'): return confirm(c)
    return r
c=client(); verify(c)
h=get(c,'student')[1]
for label in ['Attestation de réussite','Relevé de notes','Convention de stage']: check('document '+label,label in h)
st,form,_=get(c,'student-depot');check('formulaire accessible',st==200)
for label in ['Encadrant de l’entreprise','Fonction de l’encadrant','Tél. de l’encadrant','Email de l’encadrant','Encadrant de l’ENSA','Année universitaire','Stage du','Stage au','Sujet du stage','Type de relevé','Nom du module']:
    check('champ formulaire '+label,label in form)
check('années depuis la base','2025-2026' in form and '2026-2027' in form)
check('semestres proposés','S1' in form and 'S2' in form)

# Données valides pour les trois documents
stage={'encadrant_entreprise':'Encadrant Exemple','fonction_encadrant':'Responsable informatique','telephone_encadrant':'+212 600 000 000','email_encadrant':'encadrant@example.ma','encadrant_ensa':'Scolarité Demo','annee_universitaire':'valeur-manipulee','date_debut':'2027-07-01','date_fin':'2027-08-31','sujet_stage':'Développement application web'}
# Les champs requis et la date de fin sont validés côté serveur
before=count('SELECT COUNT(*) FROM demandes')
r=post(c,4,{**stage,'email_encadrant':'email-invalide'})
check('email invalide rejeté',r[0]==422 and 'email valide' in r[1] and count('SELECT COUNT(*) FROM demandes')==before)
r=post(c,4,{**stage,'date_fin':'2027-06-01'})
check('date de fin antérieure rejetée',r[0]==422 and 'postérieure' in r[1])

# Attestation de réussite : année obligatoire et issue du référentiel
before=count('SELECT COUNT(*) FROM demandes')
r=post(c,2,{})
check('attestation sans année rejetée',r[0]==422 and 'Année universitaire' in r[1])
r=deposit(c,2,{'annee_universitaire':'2025-2026'})
check('attestation enregistrée',r[0]==200 and 'Attestation de réussite' in r[1])
check('année attestation persistée',count("SELECT COUNT(*) FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE c.code_champ='annee_universitaire' AND v.valeur='2025-2026'")==1)

# Relevé complet : uniquement type, aucune année/semestre/module
r=deposit(c,3,{'type_releve':'COMPLET','annee_universitaire':'2026-2027','semestre':'S1','nom_module':'ignored'})
check('relevé complet enregistré',r[0]==200 and 'Relevé de notes complet' in r[1])
check('champs non requis ignorés',count("SELECT COUNT(*) FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE c.code_champ IN ('annee_universitaire','semestre','nom_module') AND v.valeur='ignored'")==0)
# Relevé année
r=deposit(c,3,{'type_releve':'ANNEE','annee_universitaire':'2026-2027'})
check('relevé année enregistré',r[0]==200)
# Relevé semestre
r=deposit(c,3,{'type_releve':'SEMESTRE','annee_universitaire':'2026-2027','semestre':'S2'})
check('relevé semestre enregistré',r[0]==200)
# Relevé module : saisie libre
r=deposit(c,3,{'type_releve':'MODULE','annee_universitaire':'2026-2027','semestre':'S1','nom_module':'Développement Web 2'})
check('relevé module enregistré',r[0]==200)
check('nom du module saisi librement persisté',count("SELECT COUNT(*) FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE c.code_champ='nom_module' AND v.valeur='Développement Web 2'")==1)

# Convention de stage : toutes les informations sont enregistrées et année calculée côté serveur
r=deposit(c,4,stage)
check('demande de stage enregistrée',r[0]==200 and 'Convention de stage' in r[1])
check('année stage imposée côté serveur',count("SELECT COUNT(*) FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE c.code_champ='annee_universitaire' AND v.valeur='2026-2027'")==1)
check('toutes les valeurs du stage persistées',count("SELECT COUNT(*) FROM valeurs_champs_demandes v JOIN champs_types_documents c ON c.id_champ=v.id_champ WHERE c.id_type_document=4")==9)
print('All updated student request checks passed.')
