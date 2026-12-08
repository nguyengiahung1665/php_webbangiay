import csv, json, re
from collections import Counter
from pathlib import Path
p=Path('qa/acceptance-20261121')
ev=p/'evidence'
rows=list(csv.DictReader((p/'Ket-qua-theo-ma-ca.csv').open(encoding='utf-8-sig',newline='')))
ids=Counter(r['Mã TC'] for r in rows)
assert len(rows)==186 and all(n==1 for n in ids.values())
assert all(r['Bằng chứng'] for r in rows)
main=(p/'Bao-cao-nghiem-thu.md').read_text(encoding='utf8')
references=re.findall(r'\]\(([^)]+)\)',main)
assert all((p/f).exists() for f in references)
expected=json.loads((p/'Tong-hop.json').read_text(encoding='utf8'))
assert Counter(r['Trạng thái'] for r in rows)==Counter(expected['total'])
private=json.loads((p/'fixture-private.json').read_text(encoding='utf8'))
secrets=list(private['tokens'].values())
published=[p/'Bao-cao-nghiem-thu.md', p/'Ket-qua-theo-ma-ca.csv', p/'Tong-hop.json',p/'Danh-muc-ca-goc.csv',*ev.glob('*.json'),*ev.glob('*.log')]
leaks=[str(f.name) for f in published if any(s and s in f.read_text(encoding='utf-8-sig',errors='replace') for s in secrets)]
assert not leaks, 'Fixture token found in published evidence'
test_runs=json.loads((ev/'laravel-mysql.json').read_text(encoding='utf-8-sig'))
assert len(test_runs)==53 and all(t['status']=='Đạt' for t in test_runs)
print(json.dumps({'verifiedRows':len(rows),'reportLinks':len(references),'testAssertions':sum(int(t['assertions']) for t in test_runs),'credentialsFound':len(leaks),'originalCounts':dict(Counter(r['Trạng thái'] for r in rows if r['Mã TC'].startswith('TC_')))},ensure_ascii=True))