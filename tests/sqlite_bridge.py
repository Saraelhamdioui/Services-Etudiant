import sqlite3, sys, json
from pathlib import Path
root=Path(__file__).resolve().parent.parent
con=sqlite3.connect(root/'tests/test.sqlite')
con.row_factory=sqlite3.Row
con.execute('PRAGMA foreign_keys=ON')
if sys.argv[1]=='init':
    con.close(); (root/'tests/test.sqlite').unlink(missing_ok=True)
    con=sqlite3.connect(root/'tests/test.sqlite'); con.execute('PRAGMA foreign_keys=ON')
    con.executescript((root/'database/schema.sql').read_text().replace('AUTO_INCREMENT','AUTOINCREMENT'))
    con.executescript((root/'database/seed.sql').read_text())
    con.executescript((root/'database/regles_academiques.sql').read_text())
    con.executescript((root/'database/modules_academiques.sql').read_text())
    con.executescript("CREATE TRIGGER historique_no_update BEFORE UPDATE ON historique_actions BEGIN SELECT RAISE(ABORT,'Historique immuable'); END; CREATE TRIGGER historique_no_delete BEFORE DELETE ON historique_actions BEGIN SELECT RAISE(ABORT,'Historique immuable'); END;")
    print('initialized');sys.exit()
request=json.load(sys.stdin)
cur=con.execute(request['sql'],request['params'])
if sys.argv[1]=='all': print(json.dumps([dict(x) for x in cur.fetchall()]))
elif sys.argv[1]=='insert': con.commit();print(json.dumps([cur.lastrowid]))
else: con.commit();print('[]')
