"""Tests HTTP du module SuperAdmin (supervision). Usage :
   python tests/sqlite_bridge.py init
   php -S 127.0.0.1:8019 -t public tests/router.php
   python tests/admin_supervision.py http://127.0.0.1:8019
Les données de test sont ajoutées dans tests/test.sqlite (adaptateur SQLite de test uniquement)."""
import sys, re, sqlite3, urllib.request, urllib.parse, urllib.error, http.cookiejar
from pathlib import Path
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c,page,form=None,query=''):
    data=None if form is None else urllib.parse.urlencode(form).encode()
    try:r=c.open(base+'/?page='+page+query,data=data);return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.url
def token(c,p):return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,p)[1]).group(1)
def check(name,ok):assert ok,name;print('PASS',name)
def login(c,u,p):return get(c,'login',{'csrf':token(c,'login'),'login':u,'password':p})
q=lambda **kw:'&'+urllib.parse.urlencode(kw)

# ---------- Données de test ----------
db=sqlite3.connect(Path(__file__).parent/'test.sqlite')
email=db.execute('SELECT email FROM etudiants WHERE id_etudiant=1').fetchone()[0]
modele=db.execute('SELECT nom FROM modeles_documents WHERE id_type_document=1').fetchone()[0]
db.execute("UPDATE demandes SET statut='TRAITEE',date_decision='2026-12-05 10:00:00',date_traitement='2026-12-05 10:05:00' WHERE id_demande=1")
db.execute("INSERT INTO decisions_demandes(id_demande,id_agent,decision,date_decision) VALUES (1,2,'ACCEPTEE','2026-12-05 10:00:00')")
db.execute("INSERT INTO documents_generes(id_demande,id_modele,id_agent_generateur,chemin_fichier,empreinte,date_generation) VALUES (1,(SELECT id_modele FROM modeles_documents WHERE id_type_document=1),2,'storage/d1.pdf','abcdef0123456789abcdef0123456789','2026-12-05 10:05:00')")
db.execute("INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi,date_envoi) VALUES (1,'DEMANDE_ACCEPTEE',?,'ENVOYEE','2026-12-05 10:06:00')",(email,))
db.execute("UPDATE demandes SET statut='REFUSEE',date_decision='2026-12-05 11:00:00' WHERE id_demande=4")
db.execute("INSERT INTO decisions_demandes(id_demande,id_agent,decision,motif_refus,date_decision) VALUES (4,3,'REFUSEE','Dossier incomplet','2026-12-05 11:00:00')")
db.execute("INSERT INTO notifications(id_demande,categorie,destinataire,statut_envoi) VALUES (4,'DEMANDE_REFUSEE','etudiant2@etu.uae.ac.ma','ECHEC')")
db.execute("INSERT INTO reclamations(id_demande,objet,motif,description,statut,date_depot) VALUES (4,'Refus injustifié','ERREUR','<script>alert(1)</script> Merci de revoir mon dossier.','EN_ATTENTE','2026-12-06 09:00:00')")
db.execute("INSERT INTO reclamations(id_demande,id_agent_prise_en_charge,objet,motif,description,statut,date_depot,date_traitement) VALUES (1,2,'Retard de traitement','RETARD','Toujours rien reçu.','TRAITEE','2026-12-04 09:00:00','2026-12-05 12:00:00')")
db.execute("INSERT INTO reponses_reclamations(id_reclamation,id_agent,texte_reponse,date_reponse) VALUES (2,2,'Votre document a été envoyé.','2026-12-05 12:00:00')")
for i in range(20):
    db.execute("INSERT INTO demandes(id_etudiant,id_type_document,id_service,date_depot,statut) VALUES (?,?,?,?,?)",(10+i,1,1,f'2026-11-{10+i:02d} 08:00:00','EN_ATTENTE'))
db.execute("INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action) VALUES (2,'ACCEPTATION_DEMANDE','DEMANDE',1,'2026-12-05 10:00:00')")
db.execute("INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action) VALUES (NULL,'DEPOT_RECLAMATION','RECLAMATION',1,'2026-12-06 09:00:00')")
for i in range(18):
    db.execute("INSERT INTO historique_actions(id_compte,action_code,objet_type,objet_id,date_action) VALUES (1,'CONNEXION','COMPTE',1,?)",(f'2026-10-{i+1:02d} 09:00:00',))
db.commit()
total=db.execute('SELECT COUNT(*) FROM demandes').fetchone()[0]

# ---------- Contrôle d'accès ----------
pages=['admin','admin-demandes','admin-demande','admin-historique','admin-reclamations','admin-reclamation','admin-activites']
c=client()
check('anonymous redirected from every admin page',all(get(c,p,query='&id=1')[2].endswith('page=login') for p in pages))
login(c,'agent','agent1234')
check('agent forbidden on every supervision page',all(get(c,p,query='&id=1')[0]==403 for p in pages if p!='admin-comptes'))
check('agent forbidden on detail of other service',get(c,'admin-demande',query='&id=3')[0]==403)

c=client();check('admin login',login(c,'admin','admin1234')[2].endswith('page=admin'))
check('every supervision page answers 200',all(get(c,p,query='&id=1')[0]==200 for p in ['admin','admin-demandes','admin-demande','admin-historique','admin-reclamations','admin-activites']) and get(c,'admin-reclamation',query='&id=1')[0]==200)
check('POST refused on supervision pages',all(get(c,p,{'csrf':'x'})[0]==405 for p in pages))
check('admin.css served',urllib.request.urlopen(base+'/assets/admin.css').status==200)

# ---------- Tableau de bord ----------
body=get(c,'admin')[1]
check('dashboard shows global totals',f'<strong>{total}</strong>' in body)
check('dashboard shows reclamations, agents and e-mail failures','Réclamations' in body and 'Agents actifs' in body and 'E-mails en échec' in body)
check('dashboard has per-service view and recent activity','Vue par service' in body and 'Dernières activités' in body and 'Connexion' in body)
check('dashboard lists recent notifications with masked recipients','Dernières notifications' in body and 'Demande acceptée' in body and '***@' in body)
check('dashboard counts the failed e-mail',re.search(r'E-mails en échec</span><strong>1</strong>',body) is not None)

# ---------- Demandes : filtres, recherche, pagination ----------
body=get(c,'admin-demandes')[1]
check('list shows page 1 of 2 with pager',f'{total} résultat(s)' in body and 'page 1 sur 2' in body and '&amp;p=2' in body)
check('page 2 reachable',f'page 2 sur 2' in get(c,'admin-demandes',query='&p=2')[1])
check('absurd page clamped',f'page 2 sur 2' in get(c,'admin-demandes',query='&p=999')[1] and get(c,'admin-demandes',query='&p=-3')[0]==200)
body=get(c,'admin-demandes',query=q(statut='REFUSEE'))[1]
check('status filter',body.count('<tr><td><b>DEM-')==1 and 'DEM-4' in body)
body=get(c,'admin-demandes',query=q(service='2'))[1]
check('service filter','Convention de stage' in body and 'Attestation de scolarité' not in body)
check('invalid status ignored (no error)',get(c,'admin-demandes',query=q(statut="X' OR 1=1 --"))[0]==200)
check('search by reference','DEM-4' in get(c,'admin-demandes',query=q(q='4'))[1])
check('search by apogee',get(c,'admin-demandes',query=q(q='26000002'))[1].count('<tr><td><b>DEM-')>=1)
check('SQL injection text matches nothing',"Aucun résultat" in get(c,'admin-demandes',query=q(q="' OR '1'='1"))[1])
check('LIKE wildcards are escaped','Aucun résultat' in get(c,'admin-demandes',query=q(q='%'))[1] and 'Aucun résultat' in get(c,'admin-demandes',query=q(q='_'))[1])
check('long and non-UTF8 search tolerated',get(c,'admin-demandes',query=q(q='é'*200))[0]==200 and get(c,'admin-demandes',query='&q=%FF%FE')[0]==200)
check('search value echoed escaped','&lt;b&gt;' in get(c,'admin-demandes',query=q(q='<b>'))[1] and '<b>"' not in get(c,'admin-demandes',query=q(q='<b>'))[1])

# ---------- Détail d'une demande ----------
body=get(c,'admin-demande',query='&id=1')[1]
check('detail shows decision, agent and document','Décision' in body and 'agent' in body and modele in body and 'abcdef0123456789' in body)
check('detail shows linked reclamation','Retard de traitement' in body and 'REC-2' in body)
check('detail masks recipient e-mail',email not in body and (email[0]+'***@') in body)
check('detail hides CIN','DEMO0' not in body)
body=get(c,'admin-demande',query='&id=4')[1]
check('refused request shows reason and failed e-mail','Dossier incomplet' in body and 'Échec' in body)
check('unknown / malformed ids give 404',all(get(c,'admin-demande',query='&id='+i)[0]==404 for i in ['9999','abc','0','1%20OR%201=1','-1']))

# ---------- Historique des décisions ----------
body=get(c,'admin-historique')[1]
check('decision history lists both decisions','Dossier incomplet' in body and body.count('<tr><td><a class="mini-btn"')==2)
check('decision filter',get(c,'admin-historique',query=q(decision='ACCEPTEE'))[1].count('<tr><td><a class="mini-btn"')==1)
check('decision search by agent login',get(c,'admin-historique',query=q(q='stage'))[1].count('<tr><td><a class="mini-btn"')==1)

# ---------- Réclamations ----------
body=get(c,'admin-reclamations')[1]
check('reclamation list','Refus injustifié' in body and 'Retard de traitement' in body)
check('reclamation status filter',get(c,'admin-reclamations',query=q(statut='TRAITEE'))[1].count('<tr><td><b>REC-')==1)
check('reclamation service filter',get(c,'admin-reclamations',query=q(service='2'))[1].count('<tr><td><b>REC-')==1)
body=get(c,'admin-reclamation',query='&id=1')[1]
check('XSS in description is escaped','&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)' not in body)
body=get(c,'admin-reclamation',query='&id=2')[1]
check('reclamation detail shows reply and handler','Votre document a été envoyé' in body and 'Prise en charge' in body)
check('unknown reclamation gives 404',get(c,'admin-reclamation',query='&id=777')[0]==404)

# ---------- Historique des activités ----------
body=get(c,'admin-activites')[1]
check('activity labels are readable','Connexion' in body and 'CONNEXION' not in body.replace('value="CONNEXION"',''))
check('activity labels for the new modules',all(lbl in get(c,'admin-activites',query=q(action=code))[1] for code,lbl in [('ACCEPTATION_DEMANDE','Acceptation d’une demande'),('DEPOT_RECLAMATION','Dépôt d’une réclamation')]))
check('student actions without account are labelled','Étudiant (sans compte)' in get(c,'admin-activites',query=q(action='DEPOT_RECLAMATION'))[1] and 'REC-1' in get(c,'admin-activites',query=q(action='DEPOT_RECLAMATION'))[1])
check('activity pager',re.search(r'page 1 sur [2-9]',body) is not None)
check('activity action filter',get(c,'admin-activites',query=q(action='DECONNEXION'))[1].count('<tr><td>')==get(c,'admin-activites',query=q(action='DECONNEXION'))[1].count('Déconnexion</td>'))
body=get(c,'admin-activites',query=q(du='2026-10-05',au='2026-10-06'))[1]
check('activity date range',body.count('<tr><td>')==2)
check('invalid dates ignored',get(c,'admin-activites',query=q(du='2026-13-45',au='pas-une-date'))[0]==200 and 'page 1 sur' in get(c,'admin-activites',query=q(du='2026-13-45'))[1])
check('activity compte filter',get(c,'admin-activites',query=q(compte='2'))[0]==200)
check('existing account page still works',get(c,'admin-comptes')[0]==200 and 'Créer' in get(c,'admin-comptes')[1] or get(c,'admin-comptes')[0]==200)
print('All SuperAdmin supervision checks passed.')
