import sys, urllib.request, urllib.parse, urllib.error, http.cookiejar, re
base = sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8019'
def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(c, page, form=None):
    data = None if form is None else urllib.parse.urlencode(form).encode()
    try:
        with c.open(base+'/?page='+page, data=data, timeout=20) as r:
            return r.status, r.read().decode(), r.url
    except urllib.error.HTTPError as e:
        return e.code,e.read().decode(),e.url

def token(c,page):
    return re.search(r'name="csrf" value="([a-f0-9]+)"',get(c,page)[1]).group(1)
def check(name, ok):
    assert ok,name
    print('PASS',name,flush=True)
def identity(c,n,page='verify',extra=None):
    form={'csrf':token(c,page),'email':f'etudiant{n}@etu.uae.ac.ma','apogee':str(26000000+n),'cin':f'DEMO{n:03d}'}
    form.update(extra or {})
    return get(c,page,form)
def logout(c):
    return get(c,'student-logout',{'csrf':token(c,'student')})

c=client()
h=get(c,'student')[1]
check('anonymous: identify button and no logout','S’identifier' in h and 'action="/?page=student-logout"' not in h)
check('Mourad verifies', 'Bonjour, Mourad.' in identity(c,0)[1])
h=get(c,'student')[1]
check('Mourad greeting and logout button','Bonjour, Mourad.' in h and 'action="/?page=student-logout"' in h)
check('logout accessible on other pages', 'action="/?page=student-logout"' in get(c,'student-depot')[1])
check('GET logout refused',get(c,'student-logout')[0]==405)
check('missing CSRF refused',get(c,'student-logout',{})[0]==403)
check('bad CSRF refused',get(c,'student-logout',{'csrf':'bad'})[0]==403)
check('failed logout leaves identity intact','Bonjour, Mourad.' in get(c,'student')[1])
r=get(c,'student-depot',{'csrf':token(c,'student-depot'),'type':'1'})
check('review step precedes saving',r[2].endswith('page=student-depot-recap'))
r=get(c,'student-depot',{'csrf':token(c,'student-depot-recap'),'action':'confirm'})
check('request confirmation works',r[2].endswith('page=student-depot-confirmation') and 'Mourad' in r[1])
old=token(c,'student')
r=logout(c)
check('logout redirects to identification',r[2].endswith('page=verify'))
check('anonymous after logout','Bienvenue dans votre espace étudiant.' in r[1] and 'Mourad' not in r[1] and 'S’identifier' in r[1])
check('old confirmation inaccessible',get(c,'student-depot-confirmation')[2].endswith('page=verify'))
check('old CSRF invalidated',get(c,'student-logout',{'csrf':old})[0]==403)
check('Yasmine can verify in same browser','Bonjour, Yasmine.' in identity(c,1)[1])
h=get(c,'student')[1]
check('Yasmine greeting replaces Mourad','Bonjour, Yasmine.' in h and 'Mourad' not in h)
check('separate browser anonymous','Bienvenue dans votre espace étudiant.' in get(client(),'student')[1])
get(c,'student-depot',{'csrf':token(c,'student-depot'),'type':'1'})
identity(c,2)
check('switching identity clears prior confirmation',get(c,'student-depot-confirmation')[2].endswith('page=student-depot'))
check('Amr greeting','Bonjour, Amr.' in get(c,'student')[1])
a=client();get(a,'login',{'csrf':token(a,'login'),'login':'admin','password':'admin1234'})
identity(a,0)
logout(a)
check('student logout preserves internal admin session',get(a,'admin')[2].endswith('page=admin'))
print('All student session checks passed.')
