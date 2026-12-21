"""Быстрая сверка разметки: статический стенд (vitafon.ru) против каркаса на PHP (vitafon-next).
Для каждой страницы сравнивает текст и последовательность тегов с классами внутри <body>
и список подключённых стилей. Адреса в ссылках приводятся к одному виду."""
import asyncio, json, re, sys, difflib, posixpath
from pathlib import Path
from urllib.parse import urljoin, urlsplit, unquote
import aiohttp
from bs4 import BeautifulSoup

ROOT = Path(__file__).parent
OLD = "http://vasil.crazytest.ru/vitafon-static/"
NEW = "http://vasil.crazytest.ru/vitafon.ru"
ONLY = sys.argv[1] if len(sys.argv) > 1 else ""  # часть адреса: сверить только такие страницы
pages = []
for rel in sorted(p.relative_to(ROOT.parent / "site").as_posix() for p in (ROOT.parent / "site").rglob("*.html")):
    if rel.startswith("en/"):
        continue
    m = re.match(r"(.*?)/?index(?:\.page-(\d+))?\.html$", rel)
    old = OLD + (rel[: -len("index.html")] if rel.endswith("index.html") else rel)
    new = NEW + ("/" + m.group(1) if m.group(1) else "/") + (f"?page={m.group(2)}" if m.group(2) else "")
    if ONLY in rel:
        pages.append((rel, old, new))


def norm_url(u, base):
    if not u or u.startswith(("#", "data:", "mailto:", "tel:", "javascript:")):
        return u
    a = urlsplit(urljoin(base, u))
    if a.netloc != "vasil.crazytest.ru":
        return u
    path = unquote(a.path)
    for pre in ("/vitafon.ru", "/vitafon-next", "/vitafon-static"):
        if path.startswith(pre):
            path = path[len(pre):]
    path = re.sub(r"/index\.page-(\d+)\.html$", r"?page=\1", path)
    path = re.sub(r"/index\.html$", "/", path)
    q = ("?" + a.query) if a.query else ""
    if "?page=" in path:
        path, q = path.split("?", 1)[0], "?" + path.split("?", 1)[1] + (("&" + a.query) if a.query else "")
    path = path.rstrip("/") or "/"
    return path + q + (("#" + a.fragment) if a.fragment else "")


def sig(html, base):
    s = BeautifulSoup(html, "lxml")
    out = []
    for t in s.body.find_all(True):
        attrs = []
        for k in ("class", "id", "href", "src", "action"):
            v = t.get(k)
            if v is None:
                continue
            v = " ".join(v) if isinstance(v, list) else v
            if k in ("href", "src", "action"):
                v = norm_url(v, base)
            attrs.append(f"{k}={v}")
        out.append(t.name + " " + " ".join(attrs))
    css = [norm_url(l.get("href"), base) for l in s.head.find_all("link", rel="stylesheet")]
    js = [norm_url(x.get("src"), base) for x in s.head.find_all("script", src=True)]
    text = re.sub(r"\s+", " ", s.body.get_text(" "))
    title = s.title.get_text() if s.title else ""
    return out, css + js, text, title


async def main():
    res = {}
    sem = asyncio.Semaphore(6)
    conn = aiohttp.TCPConnector(resolver=None, limit=12)
    async with aiohttp.ClientSession(connector=conn, timeout=aiohttp.ClientTimeout(total=90)) as sess:
        async def get(u):
            for i in range(3):
                try:
                    async with sess.get(u, allow_redirects=False) as r:
                        return r.status, await r.text()
                except Exception:
                    await asyncio.sleep(2)
            return None, ""

        async def one(rel, old, new):
            async with sem:
                (so, ho), (sn, hn) = await get(old), await get(new)
            r = {"old": so, "new": sn}
            if so == 200 and sn == 200:
                to, ao, xo, tio = sig(ho, old)
                tn, an, xn, tin = sig(hn, new)
                r["tags_equal"] = to == tn
                r["assets_equal"] = ao == an
                r["text_equal"] = xo == xn
                r["title_equal"] = tio == tin
                if to != tn:
                    r["tag_diff"] = [l for l in difflib.unified_diff(to, tn, lineterm="", n=0) if l[:1] in "+-" and l[:3] not in ("---", "+++")][:12]
                if xo != xn:
                    r["text_diff"] = [l for l in difflib.unified_diff(xo.split(" "), xn.split(" "), lineterm="", n=0) if l[:1] in "+-" and l[:3] not in ("---", "+++")][:20]
            res[rel] = r
        await asyncio.gather(*(one(*p) for p in pages))
    (ROOT / "compare_html.json").write_text(json.dumps(res, ensure_ascii=False, indent=1), encoding="utf-8")
    ok = [k for k, v in res.items() if v.get("tags_equal") and v.get("text_equal") and v.get("assets_equal") and v.get("title_equal")]
    print("pages", len(res), "identical", len(ok))


asyncio.run(main())
