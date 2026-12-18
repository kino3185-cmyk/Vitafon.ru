"""Докачивает файлы, на которые страницы ссылаются по адресу боевого immunitet.org."""
import re, json
from pathlib import Path
from urllib.parse import urlsplit, unquote
import requests, urllib3
urllib3.disable_warnings()
RAW = Path(__file__).parent / "raw"
pat = re.compile(r"""(?:src|href|data-src|srcset)=["'](?:https?:)?//(?:www\.)?immunitet\.org(/[^"'\s,]+\.(?:jpe?g|png|webp|gif|svg|pdf|docx?))""", re.I)
paths = set()
for p in (RAW / "pages").rglob("*.html"):
    paths.update(pat.findall(p.read_text(encoding="utf-8", errors="ignore")))
todo = [x for x in sorted(paths) if not (RAW / "assets" / unquote(x).lstrip("/")).is_file()]
print("referenced on immunitet.org:", len(paths), "missing locally:", len(todo))
S = requests.Session(); S.verify = False
st = {}
for x in todo:
    try:
        r = S.get("https://immunitet.org" + x, timeout=30)
    except Exception as e:
        st[x] = "err"; continue
    st[x] = r.status_code
    if r.status_code == 200 and not r.headers.get("Content-Type", "").startswith("text/html"):
        f = RAW / "assets" / unquote(x).lstrip("/")
        f.parent.mkdir(parents=True, exist_ok=True); f.write_bytes(r.content)
from collections import Counter
print(Counter(st.values()))
print([k for k, v in st.items() if v != 200][:15])
