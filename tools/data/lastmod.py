"""Даты правок страниц для sitemap.xml (ТЗ, п. 45): www/content/lastmod.json.

Для каждой страницы пишет сумму содержимого и дату последней правки по git.
Сайт берет дату отсюда, пока содержимое то же, поэтому перезаливка на другой
сервер даты не меняет. Запускать перед выкладкой: python -X utf8 tools/data/lastmod.py
"""
import json
import subprocess
import zlib
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PAGES = ROOT / "www/content/pages"


def git(*args):
    return subprocess.run(["git", "-c", "core.quotepath=off", *args], cwd=ROOT, capture_output=True, text=True, encoding="utf8", check=True).stdout


dates, day = {}, None
for line in git("log", "--format=@%ad", "--date=short", "--name-only", "--", "www/content").splitlines():
    if line.startswith("@"):
        day = line[1:]
    elif line:
        dates.setdefault(line, day)

out = {}
for meta in sorted(PAGES.rglob("meta.json")):
    files = [meta]
    product = json.loads(meta.read_text(encoding="utf8")).get("product")
    if not product:
        files.append(meta.with_name("main.html"))
    else:
        files.append(ROOT / f"www/content/products/{product}.json")
    files = [f for f in files if f.is_file()]
    crc = 0
    for f in files:
        crc = zlib.crc32(f.read_bytes().replace(b"\r", b""), crc)
    rel = meta.parent.relative_to(PAGES).as_posix()
    known = [dates[k] for k in (f.relative_to(ROOT).as_posix() for f in files) if k in dates]
    out["/" + rel if rel != "." else ""] = [f"{crc:08x}", max(known)]
(ROOT / "www/content/lastmod.json").write_text(json.dumps(out, ensure_ascii=False, indent=0) + "\n", encoding="utf8", newline="\n")
print(len(out), "страниц")
