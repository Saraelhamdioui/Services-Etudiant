import sys, urllib.request, urllib.parse, urllib.error, http.cookiejar, re
base=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
c=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(page,form=None):
    data=urllib.parse.urlencode(form).encode() if form is not None else None
    try:
        with c.open(base+'/?page='+page,data=data,timeout=15) as r:return r.status,r.read().decode(),r.url
    except urllib.error.HTTPError as r:return r.code,r.read().decode(),r.url

def check(label,ok):
    assert ok,label
    print('PASS',label,flush=True)
def token(body):return re.search(r'name="csrf" value="([a-f0-9]+)"',body).group(1)
def identify(n,csrf):return get('verify',{'csrf':csrf,'email':f'etudiant{n}@etu.uae.ac.ma','apogee':str(26000000+n),'cin':f'DEMO{n:03d}'})
r=get('student');check('anonymous direct entry redirects to identification',r[0]==200 and r[2].endswith('page=verify'))
check('anonymous sees only identification',all(f'name="{v}"' in r[1] for v in ['email','apogee','cin']) and 'student-doc-grid' not in r[1])
r=identify(0,token(r[1]));check('Mourad gets dashboard immediately',r[2].endswith('page=student') and 'Bonjour, Mourad.' in r[1]);check('no redundant identity banner','Votre identité, votre accès' not in r[1] and 'Vérifier mon identité' not in r[1] and 'student-banner' not in r[1]);check('exactly three primary choices',len(re.findall(r'name="portal_action"',r[1]))==3 and all('data-action="'+v+'"' in r[1] for v in ['student-depot','student-reclamation','student-followup']) and all('data-tracking-action="'+v+'"' in r[1] for v in ['student-demandes','student-suivi']));check('no document picker on home','student-doc' not in r[1] and 'data-document' not in r[1])
for i in range(1,5):
    p=get('student-depot&type='+str(i));check('preselect document '+str(i),p[0]==200 and bool(re.search(r'name="type" value="'+str(i)+r'"[^>]* checked',p[1])))
check('invalid type not selected',' checked' not in get('student-depot&type=99999')[1])
check('direct history uses session','name="cin"' not in get('student-demandes')[1]);check('logout GET rejected',get('student-logout')[0]==405)
r=get('student-logout',{'csrf':token(get('student')[1])});check('logout returns to identification',r[2].endswith('page=verify') and 'Mourad' not in r[1] and 'name="cin"' in r[1]);r=identify(1,token(r[1]));check('Yasmine replaces Mourad',r[2].endswith('page=student') and 'Bonjour, Yasmine.' in r[1] and 'Mourad' not in r[1]);check('no PHP warning',not re.search(r'Warning:|Fatal error:|Undefined',r[1]))
