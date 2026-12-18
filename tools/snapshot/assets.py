"""Собирает и скачивает все файлы оформления, на которые ссылаются снятые страницы.

Сохраняет их в raw/assets с тем же путём, что на сервере. Аудио (mp3) не качаем: 4,3 ГБ,
только записываем список в raw/audio.txt.
"""
import json, re, sys
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import urljoin, urlsplit, unquote

from bs4 import BeautifulSoup
import crawl  # подмена DNS и сессия

OUT = crawl.OUT
PAGES = OUT / "pages"
ASSETS = OUT / "assets"
CSS_URL = re.compile(r"url\(\s*['\"]?([^'\")]+)['\"]?\s*\)", re.I)
CSS_IMPORT = re.compile(r"@import\s+['\"]([^'\"]+)['\"]", re.I)
ATTRS = ("src", "href", "data-src", "data-original", "data-lazy", "data-bg", "data-background", "poster", "data-zoom-image", "data-image", "data-large")


def asset_url(raw, base):
    if not raw or raw.startswith(("data:", "#", "mailto:", "tel:", "javascript:")):
        return None
    u = urlsplit(urljoin(base, raw.strip()))
    if u.scheme not in ("http", "https"):
        return None
    if u.hostname not in crawl.ALIASES:
        return "EXT:" + u.geturl()
    return f"https://{crawl.HOST}{u.path}"


def page_base(p):
    rel = p.relative_to(PAGES).parent.as_posix()
    return f"https://{crawl.HOST}/{rel}/" if rel != "." else f"https://{crawl.HOST}/"


def collect_html():
    found, ext = set(), set()
    for p in PAGES.rglob("*.html"):
        soup = BeautifulSoup(p.read_bytes(), "lxml")
        b = soup.find("base", href=True)
        base = b["href"] if b else page_base(p)
        cands = []
        for tag in soup.find_all(["link", "script", "img", "source", "video", "audio", "image", "use", "input", "div", "a", "section", "span", "picture"]):
            for a in ATTRS:
                v = tag.get(a)
                if not v:
                    continue
                if tag.name == "a" and a == "href":
                    if not re.search(r"\.(jpe?g|png|webp|gif|svg|pdf|docx?)(\?|$)", v, re.I):
                        continue
                if tag.name == "link" and a == "href":
                    rel = " ".join(tag.get("rel", []))
                    if not re.search(r"stylesheet|icon|preload|manifest|apple", rel):
                        continue
                cands.append(v)
            for a in ("srcset", "data-srcset"):
                if tag.get(a):
                    cands += [s.strip().split(" ")[0] for s in tag[a].split(",")]
            if tag.get("style"):
                cands += CSS_URL.findall(tag["style"])
            if tag.name == "use" and tag.get("xlink:href"):
                cands.append(tag["xlink:href"].split("#")[0])
        for st in soup.find_all("style"):
            cands += CSS_URL.findall(st.get_text())
        for c in cands:
            u = asset_url(c, base)
            if not u:
                continue
            (ext if u.startswith("EXT:") else found).add(u)
    return found, ext


def local(u):
    return ASSETS / unquote(urlsplit(u).path).lstrip("/")


def get(u):
    p = local(u)
    if p.exists() and p.stat().st_size:
        return u, 200, p
    r = crawl.fetch(u)
    if isinstance(r, Exception):
        return u, "err", None
    if r.status_code == 200:
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_bytes(r.content)
        return u, 200, p
    return u, r.status_code, None


def main():
    found, ext = collect_html()
    audio = sorted(u for u in found if u.lower().endswith((".mp3", ".ogg", ".m4a", ".wav")))
    (OUT / "audio.txt").write_text("\n".join(audio), encoding="utf-8")
    todo = sorted(found - set(audio))
    status, done = {}, set()
    while todo:
        print("downloading", len(todo), flush=True)
        nxt = set()
        with ThreadPoolExecutor(6) as ex:
            for u, st, p in ex.map(get, todo):
                status[u] = st
                done.add(u)
                if p and p.suffix.lower() == ".css":
                    text = p.read_text(encoding="utf-8", errors="ignore")
                    for c in CSS_URL.findall(text) + CSS_IMPORT.findall(text):
                        a = asset_url(c, u)
                        if a and not a.startswith("EXT:") and a not in done:
                            nxt.add(a)
                        elif a and a.startswith("EXT:"):
                            ext.add(a)
        todo = sorted(nxt - done)
    (OUT / "assets.json").write_text(json.dumps({"status": status, "external": sorted(ext), "audio_count": len(audio)}, ensure_ascii=False, indent=1), encoding="utf-8")
    from collections import Counter
    print(Counter(status.values()), "external:", len(ext), "audio:", len(audio))


if __name__ == "__main__":
    main()
