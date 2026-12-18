"""Снимает отрисованные страницы testing.vitafon.ru (OpenCart) в _work/raw.

Домен смотрит на парковку, поэтому подменяем DNS на 212.92.101.71 внутри процесса.
Ходим только GET, только по публичным страницам; корзину, кабинет и служебные адреса пропускаем.
"""
import json, re, socket, sys, time, urllib3
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from urllib.parse import urljoin, urlsplit, urlunsplit, unquote

import requests
from bs4 import BeautifulSoup

HOST = "testing.vitafon.ru"
IP = "212.92.101.71"
ALIASES = {HOST, "zdorovye-zubov1.tmweb.ru", "dev-immunitet.local", "immunitet.org", "www.immunitet.org"}
BASE = f"https://{HOST}"
OUT = Path(__file__).parent / "raw"

_orig = socket.getaddrinfo
def _gai(host, *a, **k):
    return _orig(IP if host == HOST else host, *a, **k)
socket.getaddrinfo = _gai
urllib3.disable_warnings()

S = requests.Session()
S.verify = False
S.headers["User-Agent"] = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) CrazyStudioSnapshot"

SKIP = re.compile(r"(route=|/index\.php|account|checkout|cart|login|logout|register|wishlist|compare|"
                  r"simplecheckout|/admin|/adminka|\.(jpg|jpeg|png|webp|gif|svg|pdf|mp3|zip|doc|docx|xml|txt)$)", re.I)

def norm(href, base):
    if not href or href.startswith(("mailto:", "tel:", "javascript:", "#", "data:")):
        return None
    u = urlsplit(urljoin(base, href))
    if u.scheme not in ("http", "https") or u.hostname not in ALIASES:
        return None
    path = re.sub(r"/{2,}", "/", u.path) or "/"
    q = ""
    m = re.search(r"(?:^|&)page=(\d+)", u.query)
    if u.query:
        if m and len(u.query.split("&")) == 1:
            q = f"page={m.group(1)}"
        else:
            return None
    if SKIP.search(path):
        return None
    return urlunsplit(("https", HOST, path, q, ""))

def out_path(url):
    u = urlsplit(url)
    p = unquote(u.path).strip("/")
    d = OUT / "pages" / p if p else OUT / "pages"
    name = "index.html" if not u.query else f"index.{u.query.replace('=', '-')}.html"
    return d / name

def fetch(url):
    for attempt in range(3):
        try:
            r = S.get(url, timeout=40, allow_redirects=False)
            return r
        except requests.RequestException as e:
            err = e
            time.sleep(2)
    return err

def main():
    seeds = [BASE + "/"]
    sm = (Path(__file__).parent / "sitemap.xml").read_text(encoding="utf-8")
    for loc in re.findall(r"<loc>([^<]+)", sm):
        n = norm(loc, BASE)
        if n:
            seeds.append(n)
    seen, queue, report = set(), list(dict.fromkeys(seeds)), {}
    seen.update(queue)
    with ThreadPoolExecutor(4) as ex:
        while queue:
            batch, queue = queue, []
            for url, r in zip(batch, ex.map(fetch, batch)):
                if isinstance(r, Exception):
                    report[url] = {"error": str(r)}
                    continue
                info = {"status": r.status_code}
                if r.is_redirect:
                    loc = norm(r.headers.get("Location", ""), url)
                    info["location"] = r.headers.get("Location")
                    if loc and loc not in seen:
                        seen.add(loc); queue.append(loc)
                elif r.status_code == 200 and "text/html" in r.headers.get("Content-Type", ""):
                    html = r.content
                    p = out_path(url)
                    p.parent.mkdir(parents=True, exist_ok=True)
                    p.write_bytes(html)
                    info["file"] = str(p.relative_to(OUT))
                    soup = BeautifulSoup(html, "lxml")
                    for a in soup.find_all("a", href=True):
                        n = norm(a["href"], url)
                        if n and n not in seen:
                            seen.add(n); queue.append(n)
                report[url] = info
            print(f"done {len(report)}, queue {len(queue)}", flush=True)
    (OUT / "report.json").write_text(json.dumps(report, ensure_ascii=False, indent=1), encoding="utf-8")
    from collections import Counter
    print(Counter(v.get("status", "err") for v in report.values()))

if __name__ == "__main__":
    main()
