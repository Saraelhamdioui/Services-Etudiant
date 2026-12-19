from pathlib import Path
import re
root=Path(__file__).resolve().parents[1]
read=lambda p:(root/p).read_text()
def check(ok,msg):
    assert ok,msg
    print('PASS:',msg)
layout=read('app/Views/layouts/main.php')
sidebar=read('app/Views/agent/_sidebar.php')
css=read('public/assets/agent.css')
dashboard=read('app/Views/agent/dashboard.php')
complaints=read('app/Views/staff/reclamations.php')
check("str_starts_with($template,'agent/')" in layout and "($user['role_compte']??'')==='AGENT'" in layout,'CSS is conditional on agent role/views')
check(layout.count('/assets/agent.css')==1 and '/assets/agent.css' not in sidebar,'One CSS inclusion in head')
check(all(x in sidebar for x in ['agent-demandes','agent-historique','agent-reclamations',"url('logout')",'csrf_field()','aria-current="page"']),'Sidebar links and secure logout preserved')
check('agent-welcome' in dashboard and "url('agent-demandes')" in dashboard and 'totals[$s[0]]' in dashboard and 'foreach($byType' in dashboard,'Dashboard dynamic data and links preserved')
check('agent-complaint-card' in complaints and "require __DIR__.'/../agent/_sidebar.php'" in complaints and 'if($admin)' in complaints,'Complaint page scoped and admin branch retained')
check(all(x in complaints for x in ["url('agent-reclamation-repondre')",'name="id_reclamation"','name="reponse"','csrf_field()','Historique des notifications']),'Complaint form and email log remain')
for f in ['demandes','historique','demande']:
    check("require __DIR__.'/_sidebar.php'" in read('app/Views/agent/'+f+'.php'),f+' uses shared sidebar')
check(css.count('{')==css.count('}'),'Balanced CSS rule blocks')
check("@media(max-width:540px)" in css and '@media(max-width:850px)' in css and 'overflow-x:auto' in css and 'prefers-reduced-motion' in css,'Responsive tables, sidebar, reduced-motion rules')
check((root/'public/assets/ensa-campus.jpg').stat().st_size>1000 and "url('/assets/ensa-campus.jpg')" in css,'Existing campus photo used')
check('/assets/agent.css' in read('tests/router.php') and '/assets/agent.js' in read('tests/router.php'),'Test router serves agent assets')
def lum(h):
    vals=[int(h[i:i+2],16)/255 for i in (0,2,4)]
    return sum(w*(v/12.92 if v<=0.04045 else ((v+0.055)/1.055)**2.4) for w,v in zip((.2126,.7152,.0722),vals))
for fg,bg in [('233447','fdfbf7'),('805735','fbf9f4'),('80551b','f7ecd3'),('365c3d','e4eee2'),('32516b','e6edf2'),('914336','f4e1dc'),('fffdf7','203247')]:
    a,b=sorted([lum(fg),lum(bg)])
    check((b+.05)/(a+.05)>=4.5,'Contrast '+fg+' / '+bg)
