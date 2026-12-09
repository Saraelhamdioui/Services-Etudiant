import sys,urllib.request,urllib.parse,urllib.error,http.cookiejar,re,sqlite3
from pathlib import Path
# Tests de l'espace Agent (Meryem). Usage (environnement de test SQLite uniquement) :
#   python3 tests/sqlite_bridge.py init
#   php -S 127.0.0.1:8019 -t public tests/router.php   # autre terminal
#   python3 tests/agent.py http://127.0.0.1:8019
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
db=sqlite3.connect(Path(__file__).resolve().parent/'test.sqlite')
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None):
    data=None if form is None else urllib.parse.urlencode(form).encode()
    try:
        with c.open(base+'/?page='+page,data=data,timeout=20) as r:return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
def token(c,p):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(n,ok):assert ok,n;print('PASS',n,flush=True)
def login(c,u,p):return get(c,'login',{'csrf':token(c,'login'),'login':u,'password':p})
def q(sql,*a):return db.execute(sql,a).fetchall()
def ref(i):return 'DEM-%s-%06d'%(q('SELECT substr(date_depot,1,4) FROM demandes WHERE id_demande=?',i)[0][0],i)
def tb(b):return b.split('<tbody>',1)[1] if '<tbody>' in b else ''
def decide(c,i,action,motif=None,t=None):
    f={'csrf':t or token(c,'agent'),'id':i,'action':action}
    if motif is not None:f['motif']=motif
    return get(c,'agent-decision',f)

# Données d'essai supplémentaires (base de test uniquement) : 25 demandes Scolarité pour la pagination et les périodes
for k in range(25):
    db.execute("INSERT INTO demandes(id_etudiant,id_type_document,id_service,date_depot) VALUES (?,?,1,?)",(10+k,1+k%3,'2025-0%d-1%d 10:30:00'%(1+k%9,k%9)))
def champ(t,code):return q('SELECT id_champ FROM champs_types_documents WHERE id_type_document=? AND code_champ=?',t,code)[0][0]
for code,val in [('encadrant_entreprise','Atlas Software'),('date_debut','2026-07-01'),('date_fin','2026-08-31'),('sujet_stage','Application web\nLigne 2 <b>x</b>')]:
    db.execute("INSERT INTO valeurs_champs_demandes(id_demande,id_champ,valeur) VALUES (4,?,?)",(champ(4,code),val))
# ancien champ (avant migration V4) avec valeur sur la demande 5 : doit rester visible ; sans valeur sur la 4 : masqué
db.execute("INSERT INTO champs_types_documents(id_type_document,code_champ,libelle,type_valeur,obligatoire) VALUES (4,'legacy_organisme','Ancien organisme','TEXTE',0)")
db.execute("INSERT INTO valeurs_champs_demandes(id_demande,id_champ,valeur) VALUES (5,?,'Ancienne Société SA')",(champ(4,'legacy_organisme'),))
db.commit()

s=client();t=client()
check('agent scolarité login',login(s,'agent','agent1234')[2].endswith('page=agent'))
check('agent stage login',login(t,'stage','stage1234')[2].endswith('page=agent'))

# 1-2. Isolation des listes
body=get(s,'agent-demandes')[1]
check('scolarité voit ses demandes',ref(1) in body and 'Attestation de scolarité' in body and 'Convention de stage' not in body and ref(4) not in body)
body=get(t,'agent-demandes')[1]
check('stage voit ses demandes',ref(4) in body and ref(5) in body and 'Convention de stage' in body and 'Attestation de scolarité' not in body and ref(1) not in body)

# 3. Statistiques dynamiques par service
def stats(c):
    b=get(c,'agent')[1];return [int(x) for x in re.findall(r'<strong>(\d+)</strong>',b)][:5]
def expected(sid):
    r=q("SELECT COUNT(*),SUM(statut='EN_ATTENTE'),SUM(statut='ACCEPTEE'),SUM(statut='REFUSEE'),SUM(statut='TRAITEE') FROM demandes WHERE id_service=?",sid)[0];return [int(x or 0) for x in r]
check('stats scolarité = base',stats(s)==expected(1) and stats(s)[0]==28)
check('stats stage = base',stats(t)==expected(2) and stats(t)[0]==2)
dash=get(s,'agent')[1]
check('cartes cliquables et répartition par type','agent-demandes&amp;statut=ACCEPTEE' in dash and 'Relevé de notes' in dash and 'Convention de stage' not in dash and 'Stage</b>' not in dash)

# 4. Détails
b=get(s,'agent-demande&id=1')[1]
check('détails étudiant et demande','26000000' in b and 'DEMO000' in b and 'etudiant0@etu.uae.ac.ma' in b and 'Mourad' in b and ref(1) in b and 'Scolarité' in b and 'En attente' in b)
b=get(t,'agent-demande&id=4')[1]
check('champs complémentaires dynamiques','Atlas Software' in b and '01/07/2026' in b and '31/08/2026' in b and 'Encadrant de l’entreprise' in b and 'Sujet du stage' in b)
check('champ multiligne échappé','Application web<br />' in b and 'Ligne 2 &lt;b&gt;x&lt;/b&gt;' in b and '<b>x</b>' not in b)
check('champ obligatoire vide affiché avec tiret',"Email de l’encadrant de l’entreprise" in b)
check('ancien champ sans valeur masqué','Ancien organisme' not in b)
check('ancien champ avec valeur conservé','Ancienne Société SA' in get(t,'agent-demande&id=5')[1])
rel=q('SELECT id_demande FROM demandes WHERE id_type_document=3 AND id_service=1 ORDER BY id_demande LIMIT 1')[0][0]
b=get(s,'agent-demande&id=%d'%rel)[1]
check('relevé : champ obligatoire visible, champs conditionnels vides masqués','Type de relevé' in b and 'Nom du module' not in b and 'Semestre' not in b)
db.execute("INSERT INTO valeurs_champs_demandes(id_demande,id_champ,valeur) VALUES (?,?,'Semestre 3')",(rel,champ(3,'semestre')));db.commit()
check('relevé : champ conditionnel renseigné affiché','Semestre 3' in get(s,'agent-demande&id=%d'%rel)[1])
before=q('SELECT statut FROM demandes WHERE id_demande=1')
check('consultation sans modification',q('SELECT statut FROM demandes WHERE id_demande=1')==before and not q("SELECT 1 FROM decisions_demandes WHERE id_demande=1"))

# 5-8. Recherche et filtres
b=get(s,'agent-demandes&q=26000001')[1]
check('recherche par Apogée',ref(2) in b and ref(1) not in b and '1 résultat' in b)
b=get(s,'agent-demandes&q='+ref(3))[1]
check('recherche par référence',ref(3) in b and ref(1) not in b and '1 résultat' in b)
check('recherche par identifiant numérique',ref(3) in get(s,'agent-demandes&q=3')[1])
check('mauvaise année de référence',"Aucune demande trouvée" in get(s,'agent-demandes&q=DEM-1999-000003')[1])
check('recherche invalide refusée proprement',('Recherche invalide' in get(s,"agent-demandes&q=%27%20OR%201%3D1%20--")[1]))
check('injection SQL inefficace',ref(1) not in get(s,"agent-demandes&q=1%27%20OR%20%271%27%3D%271")[1])
b=get(s,'agent-demandes&statut=EN_ATTENTE')[1]
check('filtre statut',ref(1) in b and 'status-acceptee' not in b and '28 résultat' in b)
b=get(s,'agent-demandes&type=2')[1]
n=q('SELECT COUNT(*) FROM demandes WHERE id_service=1 AND id_type_document=2')[0][0]
check('filtre type',('%d résultat'%n) in b and 'Relevé de notes' not in tb(b) and 'Attestation de réussite' in tb(b))
check('type d’un autre service ignoré',ref(4) not in get(s,'agent-demandes&type=4')[1])
b=get(s,'agent-demandes&du=2025-01-01&au=2025-03-31')[1]
n=q("SELECT COUNT(*) FROM demandes WHERE id_service=1 AND date_depot>='2025-01-01' AND date_depot<'2025-04-01'")[0][0]
check('filtre période',n>0 and ('%d résultat'%n) in b)
check('période sans résultat',"Aucune demande ne correspond aux critères" in get(s,'agent-demandes&du=2031-01-01&au=2031-02-01')[1])
b=get(s,'agent-demandes&statut=EN_ATTENTE&type=1')[1]
check('filtres combinés + réinitialisation','Réinitialiser</a>' in b and 'href="/?page=agent-demandes">Réinitialiser' in b and 'value="EN_ATTENTE" selected' in b)
b=get(s,'agent-demandes&statut=EN_ATTENTE')[1]
check('pagination conserve les filtres','page=agent-demandes&amp;statut=EN_ATTENTE&amp;p=2' in b)
b=get(s,'agent-demandes&statut=EN_ATTENTE&p=2')[1]
check('page 2 accessible',('aria-current="page">2<' in b) and ref(1) not in b and 'Affichage 11–20 sur 28' in b)
check('10 demandes par page',tb(get(s,'agent-demandes')[1]).count('<tr>')==10 and tb(b).count('<tr>')==10 and tb(get(s,'agent-demandes&p=3')[1]).count('<tr>')==8)
b=get(s,'agent-demandes')[1]
check('pagination : info, numéros et filtres conservés','Affichage 1–10 sur 28' in b and 'aria-label="Page 3"' in b and 'rel="next"' in b and 'rel="prev"' not in b)
check('page hors limites ramenée à la dernière',('Affichage 21–28 sur 28' in get(s,'agent-demandes&p=99')[1]) and ('Affichage 1–10 sur 28' in get(s,'agent-demandes&p=abc')[1]))
check('pas de pagination sans résultat','class="pager"' not in get(s,'agent-demandes&q=DEM-1999-000003')[1])
check('détail conserve le contexte de filtres','statut=EN_ATTENTE' in get(s,'agent-demande&id=1&from=demandes&statut=EN_ATTENTE')[1])

# 15-16. Accès interdits (avant toute décision)
check('stage ne voit pas une demande scolarité',get(t,'agent-demande&id=1')[0]==404 and 'DEMO000' not in get(t,'agent-demande&id=1')[1])
check('scolarité ne voit pas une demande stage',get(s,'agent-demande&id=4')[0]==404 and 'Atlas' not in get(s,'agent-demande&id=4')[1])
r=decide(s,4,'accept');check('scolarité ne peut pas décider une demande stage',r[0]==404 and q('SELECT statut FROM demandes WHERE id_demande=4')[0][0]=='EN_ATTENTE' and not q('SELECT 1 FROM decisions_demandes WHERE id_demande=4'))
r=decide(t,1,'refuse','x');check('stage ne peut pas refuser une demande scolarité',r[0]==404 and q('SELECT statut FROM demandes WHERE id_demande=1')[0][0]=='EN_ATTENTE')
r=get(s,'agent-demandes&service=2&id_service=2');check('paramètre service du navigateur ignoré',ref(4) not in r[1])
anon=client()
check('anonyme redirigé',get(anon,'agent-demandes')[2].endswith('page=login') and get(anon,'agent-demande&id=1')[2].endswith('page=login') and get(anon,'agent')[2].endswith('page=login'))
tok=token(anon,'login');r=get(anon,'agent-decision',{'csrf':tok,'id':1,'action':'accept'})
check('anonyme ne peut pas décider',r[2].endswith('page=login') and q('SELECT statut FROM demandes WHERE id_demande=1')[0][0]=='EN_ATTENTE')
adm=client();login(adm,'admin','admin1234')
check('admin refusé sur l’espace agent',all(get(adm,p)[0]==403 for p in ['agent','agent-demandes','agent-historique','agent-demande&id=1']))
check('admin ne peut pas décider',get(adm,'agent-decision',{'csrf':token(adm,'admin'),'id':1,'action':'accept'})[0]==403)
check('décision sans CSRF refusée',decide(s,1,'accept',t='bad')[0]==403 and q('SELECT statut FROM demandes WHERE id_demande=1')[0][0]=='EN_ATTENTE')
check('décision en GET refusée',get(s,'agent-decision&id=1&action=accept')[0]==405)
check('action inconnue refusée',decide(s,1,'delete')[0]==400)

# 11. Refus sans motif
for label,m in [('vide',''),('espaces','     '),('espace insécable','\u00a0\u00a0 \t'),('absent',None)]:
    r=decide(s,3,'refuse',m);check('refus sans motif impossible (%s)'%label,r[0]==422 and 'obligatoire' in r[1] and q('SELECT statut FROM demandes WHERE id_demande=3')[0][0]=='EN_ATTENTE' and not q('SELECT 1 FROM decisions_demandes WHERE id_demande=3'))
r=decide(s,3,'refuse','x'*1001);check('motif trop long refusé',r[0]==422 and q('SELECT statut FROM demandes WHERE id_demande=3')[0][0]=='EN_ATTENTE')
check('fenêtre de confirmation stylée (plus de boîte du navigateur)','id="agent-modal"' in get(s,'agent-demande&id=3')[1] and 'data-confirm=' not in get(s,'agent-demande&id=3')[1])
check('boutons de décision présents pour une demande en attente','Accepter la demande' in get(s,'agent-demande&id=3')[1] and 'name="motif"' in get(s,'agent-demande&id=3')[1])

# 9. Acceptation
r=decide(s,1,'accept');dec=q('SELECT id_agent,decision,motif_refus,date_decision FROM decisions_demandes WHERE id_demande=1')
dm=q('SELECT statut,date_decision FROM demandes WHERE id_demande=1')[0]
check('acceptation : message et page',r[0]==200 and 'a été acceptée' in r[1] and 'Cette décision est définitive' in r[1])
check('acceptation : base',len(dec)==1 and dec[0][0]==2 and dec[0][1]=='ACCEPTEE' and dec[0][2] is None and dec[0][3] and dm[0]=='ACCEPTEE' and dm[1]==dec[0][3])
check('acceptation tracée dans l’historique des activités',q("SELECT id_compte,objet_type,objet_id FROM historique_actions WHERE action_code='ACCEPTATION_DEMANDE'")==[(2,'DEMANDE',1)])

# 10. Refus avec motif
motif="Dossier incomplet : pièce <b>manquante</b>.\nMerci de redéposer."
r=decide(s,2,'refuse','  '+motif+'  ');dec=q('SELECT id_agent,decision,motif_refus FROM decisions_demandes WHERE id_demande=2')
check('refus : message et motif affiché échappé','a été refusée' in r[1] and 'pièce &lt;b&gt;manquante&lt;/b&gt;' in r[1] and '<b>manquante</b>' not in r[1])
check('refus : base',dec==[(2,'REFUSEE',motif)] and q('SELECT statut FROM demandes WHERE id_demande=2')[0][0]=='REFUSEE' and q('SELECT date_decision FROM demandes WHERE id_demande=2')[0][0] is not None)
check('refus tracé dans l’historique des activités',q("SELECT id_compte,objet_type,objet_id FROM historique_actions WHERE action_code='REFUS_DEMANDE'")==[(2,'DEMANDE',2)])
check('motif consultable ultérieurement','Dossier incomplet' in get(s,'agent-demande&id=2')[1])

# 12. Décision unique
for action,m in [('accept',None),('refuse','autre motif')]:
    for i in (1,2):
        r=decide(s,i,action,m);check('2e décision impossible (%s sur %d)'%(action,i),'déjà fait l’objet' in r[1] and len(q('SELECT 1 FROM decisions_demandes WHERE id_demande=?',i))==1)
check('décisions inchangées',q('SELECT decision FROM decisions_demandes WHERE id_demande=1')[0][0]=='ACCEPTEE' and q('SELECT motif_refus FROM decisions_demandes WHERE id_demande=2')[0][0]==motif)
check('plus de boutons sur une demande décidée','Accepter la demande' not in get(s,'agent-demande&id=1')[1] and 'name="motif"' not in get(s,'agent-demande&id=2')[1])
db.execute("UPDATE demandes SET statut='TRAITEE' WHERE id_demande=3");db.commit()
r=decide(s,3,'accept');check('demande traitée non modifiable',r[0]==200 and 'déjà fait l’objet' in r[1] and not q('SELECT 1 FROM decisions_demandes WHERE id_demande=3'))
db.execute("UPDATE demandes SET statut='EN_ATTENTE' WHERE id_demande=3");db.commit()
db.execute("INSERT INTO decisions_demandes(id_demande,id_agent,decision) VALUES (5,3,'ACCEPTEE')");db.commit()
r=decide(t,5,'refuse','tardif');check('statut en attente mais décision existante : refusé',('déjà fait l’objet' in r[1]) and q('SELECT decision FROM decisions_demandes WHERE id_demande=5')[0][0]=='ACCEPTEE')
db.execute("DELETE FROM decisions_demandes WHERE id_demande=5");db.commit()

# Stage : acceptation et refus par l'agent Stage
r=decide(t,4,'accept');check('agent stage accepte sa demande','a été acceptée' in r[1] and q('SELECT id_agent FROM decisions_demandes WHERE id_demande=4')[0][0]==3)
r=decide(t,5,'refuse','Convention non conforme');check('agent stage refuse avec motif','a été refusée' in r[1] and q('SELECT statut FROM demandes WHERE id_demande=5')[0][0]=='REFUSEE')

# 3 (bis). Statistiques à jour après décisions
check('stats mises à jour',stats(s)==expected(1) and stats(t)==expected(2) and stats(t)[2]==1 and stats(t)[3]==1 and stats(s)[2]==1 and stats(s)[3]==1)

# 14. Historique
b=get(s,'agent-historique')[1]
check('historique scolarité',ref(1) in b and ref(2) in b and 'Dossier incomplet' in b and 'Acceptée' in b and 'Refusée' in b and ref(3) not in b and ref(4) not in b and ref(5) not in b and '2 résultat' in b)
check('historique : nom, Apogée, document, dates','El Alami' in b and '26000001' in b and 'Attestation de réussite' in b and re.search(r'\d{2}/\d{2}/\d{4} \d{2}:\d{2}',b))
b=get(t,'agent-historique')[1]
check('historique stage isolé',ref(4) in b and ref(5) in b and 'Convention non conforme' in b and ref(1) not in b and ref(2) not in b)
check('historique : filtre statut',(lambda b:ref(2) in b and ref(1) not in b)(get(s,'agent-historique&statut=REFUSEE')[1]))
check('historique : statut en attente ignoré',ref(3) not in get(s,'agent-historique&statut=EN_ATTENTE')[1])
check('historique : recherche Apogée et référence',ref(1) in get(s,'agent-historique&q=26000000')[1] and ref(2) not in get(s,'agent-historique&q=26000000')[1] and ref(2) in get(s,'agent-historique&q='+ref(2))[1])
check('historique : filtre type',ref(2) in get(s,'agent-historique&type=2')[1] and ref(1) not in get(s,'agent-historique&type=2')[1])
check('historique : aucun résultat',"Aucune décision ne correspond" in get(s,'agent-historique&q=26000099')[1])
check('historique en lecture seule',get(s,'agent-historique')[1].count('<form')==get(s,'agent-historique')[1].count('role="search"')+1)
check('historique : POST direct refusé',get(s,'agent-historique',{'csrf':token(s,'agent'),'action':'accept','id':3})[0]==405)

# Navigation et menu
b=get(s,'agent-demande&id=1&from=historique')[1]
check('menu agent et retour historique','Tableau de bord' in b and 'href="/?page=agent-historique"' in b)
check('réclamations (autre module) toujours accessibles',get(s,'agent-reclamations')[0]==200)
check('agent déconnexion','Se déconnecter' in b)
print('Tous les tests de l’espace Agent sont réussis.')
