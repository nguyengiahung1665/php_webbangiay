import re,json
from pathlib import Path
root=Path('qa/final-acceptance')
ev=root/'evidence'
# Collapse rendered HTML from failed assertions to avoid saving transient session data.
def sanitize(txt):
    if isinstance(txt,dict):
        return {k:sanitize(v) for k,v in txt.items()}
    if isinstance(txt,list):
        return [sanitize(v) for v in txt]
    if not isinstance(txt,str):
        return txt
    txt=re.sub(r'(?i)(name\s*=\s*["\x27](?:csrf-token|_token)["\x27]\s+content\s*=\s*["\x27])[^"\x27]+',r'\1[redacted]',txt)
    txt=re.sub(r'(?:\. Input:|EXPECTED HTML:)\s*[\s\S]*?(?= \| \{|$)', ' [HTML omitted]',txt)
    return txt
for file in ev.glob('*.ndjson'):
    if file.is_file():
        lines=file.read_text(encoding='utf-8-sig').splitlines()
        try: fixed=[json.dumps(sanitize(json.loads(s)),ensure_ascii=False,separators=(',',':')) for s in lines if s.strip()]
        except json.JSONDecodeError:continue
        file.write_text('\n'.join(fixed)+'\n',encoding='utf-8')
