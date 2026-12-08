import hashlib, json, pathlib, shutil, zipfile
import openpyxl

root = pathlib.Path(__file__).resolve().parent.parent
out = root / 'qa/evidence'
if (out / 'baseline.json').exists():
    raise SystemExit('Baseline already exists; refusing to replace acceptance evidence.')
downloads = pathlib.Path.home() / 'Downloads'
archive = downloads / 'LTMNM_WebBanGiay-main.zip'
hashes = {}
for directory in ['app', 'routes', 'resources', 'database', 'tests', 'config', 'bootstrap']:
    for p in (root / directory).rglob('*'):
        if p.is_file() and 'cache' not in p.parts:
            relative = p.relative_to(root).as_posix()
            hashes[relative] = hashlib.sha256(p.read_bytes()).hexdigest()
            target = root / 'qa/baseline' / relative
            target.parent.mkdir(parents=True, exist_ok=True)
            if not target.exists(): shutil.copy2(p, target)
with zipfile.ZipFile(archive) as z:
    differences = []
    for relative, digest in hashes.items():
        candidates = [n for n in z.namelist() if n.endswith('/' + relative) or n == relative]
        if candidates:
            zh = hashlib.sha256(z.read(candidates[0])).hexdigest()
            if zh != digest: differences.append({'file':relative,'workspace':digest,'zip':zh})
        else: differences.append({'file':relative,'workspace':digest,'zip':None})
inventory = {'zip_sha256':hashlib.sha256(archive.read_bytes()).hexdigest(), 'git':'No .git directory; branch/commit unavailable', 'source_hashes':hashes, 'zip_differences':differences}
(out / 'baseline.json').write_text(json.dumps(inventory,ensure_ascii=False,indent=2),encoding='utf8')
book = openpyxl.load_workbook(downloads / 'Test_Case_SneakerShop (1).xlsx',data_only=True)
sheets = {s.title:list(s.values) for s in book}
(out / 'original-cases.json').write_text(json.dumps(sheets,ensure_ascii=False,indent=2,default=str),encoding='utf8')
for name, rows in sheets.items():
    print(name, len(rows), json.dumps(rows[:3],ensure_ascii=False,default=str))
print('ZIP SHA256:',inventory['zip_sha256'],'differing/new source files:',len(differences))
