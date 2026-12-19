"""Собирает из снятых страниц чистый статический сайт в ../site.

- все ссылки на страницы и файлы делаются относительными (сайт работает из любой папки);
- ссылки на адреса с редиректом ведут сразу на конечную страницу;
- тестовые домены (testing.vitafon.ru, zdorovye-zubov1.tmweb.ru, dev-immunitet.local) убираются;
- PHP и OpenCart в результате нет: только HTML, CSS, JS, картинки, шрифты.
"""
import json, os, re, shutil
from pathlib import Path
from urllib.parse import urljoin, urlsplit, unquote, quote

from bs4 import BeautifulSoup

ROOT = Path(__file__).parent
RAW = ROOT / "raw"
PAGES = RAW / "pages"
ASSETS = RAW / "assets"
SITE = ROOT.parent / "site"
HOST = "testing.vitafon.ru"
ALIASES = {HOST, "zdorovye-zubov1.tmweb.ru", "dev-immunitet.local", "immunitet.org", "www.immunitet.org"}
HOST_RE = re.compile(r"https?:(?:\\?/){2}(?:www\.)?(?:testing\.vitafon\.ru|zdorovye-zubov1\.tmweb\.ru|dev-immunitet\.local|immunitet\.org)(?=[/\\\"'\s<)?&#]|$)", re.I)
CSS_URL = re.compile(r"url\(\s*(['\"]?)([^'\")]+)\1\s*\)", re.I)

report = json.loads((RAW / "report.json").read_text(encoding="utf-8"))
redirects = {}
for u, v in report.items():
    if v.get("location"):
        redirects[u] = urljoin(u, v["location"])

pages = {}  # url -> relative file in site
for u, v in report.items():
    if v.get("file"):
        rel = Path(v["file"]).relative_to("pages").as_posix()
        pages[u] = rel


def resolve(url, depth=0):
    while url in redirects and depth < 10:
        url = redirects[url]
        depth += 1
    return url


def canon(raw, base):
    """Абсолютный адрес на тестовом домене или None для внешних."""
    u = urlsplit(urljoin(base, raw))
    if u.scheme not in ("http", "https") or (u.hostname or "").lower() not in ALIASES:
        return None, None
    path = re.sub(r"/{2,}", "/", u.path) or "/"
    return f"https://{HOST}{path}" + (f"?{u.query}" if u.query else ""), u.fragment


def rel_from(target_file, cur_file):
    """Относительная ссылка от файла cur_file (в site) на target_file (в site)."""
    target_file = target_file.strip("/") or "."
    r = os.path.relpath(target_file, os.path.dirname(cur_file) or ".").replace("\\", "/")
    if target_file == "." or r == ".":
        r = r.rstrip("/") + "/"
    if r.endswith("index.html"):
        r = r[: -len("index.html")] or "./"
    return quote(r, safe="/.-_~%#?=&")


_listing = {}
CASE_FIXES = set()


def real_case(path):
    """Путь с тем регистром букв, как файл реально лежит на диске.

    Windows не различает регистр, а Linux-сервер различает: ссылка на korset.jpg
    при файле Korset.jpg на стенде даст 404. Поэтому ссылку подгоняем под файл.
    """
    # файл, чьё имя совпало с другим с точностью до регистра, лежит рядом с суффиксом --case2
    stem, dot, ext = path.rpartition(".")
    alt = f"{stem}--case2.{ext}"
    if (ASSETS / alt).is_file():
        listing = {n for n in os.listdir((ASSETS / path).parent)}
        if path.rsplit("/", 1)[-1] not in listing:
            CASE_FIXES.add((path, alt))
            return alt
    cur, out = ASSETS, []
    for part in path.split("/"):
        if cur not in _listing:
            _listing[cur] = {n.lower(): n for n in os.listdir(cur)} if cur.is_dir() else {}
        name = _listing[cur].get(part.lower(), part)
        out.append(name)
        cur = cur / name
    fixed = "/".join(out)
    if fixed != path:
        CASE_FIXES.add((path, fixed))
    return fixed


def link_target(raw, base, cur_file, kind):
    if not raw or raw.startswith(("#", "mailto:", "tel:", "javascript:", "data:")):
        return raw
    url, frag = canon(raw, base)
    if not url:
        return raw
    url = resolve(url)
    frag = f"#{frag}" if frag else ""
    if url in pages:
        return rel_from(pages[url], cur_file) + frag
    path = unquote(urlsplit(url).path).lstrip("/")
    if (ASSETS / path).is_file():
        return rel_from(real_case(path), cur_file) + frag
    # файл лежит только на боевом immunitet.org (как в оригинале): оставляем ссылку туда
    if re.search(r"//(www\.)?immunitet\.org/", raw) and re.search(r"\.(jpe?g|png|webp|gif|svg|pdf|docx?)$", path, re.I):
        return "https://immunitet.org/" + quote(path, safe="/.-_~%") + frag
    # страницы нет в снимке (корзина, кабинет, 404): ведём на относительный путь, чтобы не уходить на тестовый домен
    q = urlsplit(url).query
    return rel_from(path + "/" if kind == "page" else path, cur_file) + (f"?{q}" if q else "") + frag


def fix_css(text, base, cur_file):
    def rep(m):
        q, v = m.group(1), m.group(2).strip()
        if v.startswith(("data:", "#")):
            return m.group(0)
        return f"url({q}{link_target(v, base, cur_file, 'asset')}{q})"
    return CSS_URL.sub(rep, text)


def page_url(rel):
    d = Path(rel).parent.as_posix()
    return f"https://{HOST}/" + ("" if d == "." else d + "/")


def build_page(url, rel):
    src = PAGES / rel
    soup = BeautifulSoup(src.read_bytes(), "lxml")
    b = soup.find("base", href=True)
    base = b["href"] if b else page_url(rel)
    if b:
        b.decompose()  # ссылки делаем относительными от самой страницы, base больше не нужен
    up = rel_from("", rel) if Path(rel).parent.as_posix() != "." else "./"
    root_prefix = up.rstrip("/") if up != "./" else "."
    for tag in soup.find_all(True):
        for attr in list(tag.attrs):
            val = tag.attrs[attr]
            if not isinstance(val, str):
                continue
            if attr in ("href", "action") or attr in ("src", "poster") or attr.startswith("data-") and re.match(r"^(https?:|/|\.\./)", val):
                kind = "page" if (attr in ("href", "action") and tag.name in ("a", "form")) else "asset"
                tag.attrs[attr] = link_target(val, base, rel, kind)
            elif attr in ("srcset", "data-srcset"):
                parts = []
                for s in val.split(","):
                    bits = s.strip().split(" ", 1)
                    if bits[0]:
                        bits[0] = link_target(bits[0], base, rel, "asset")
                    parts.append(" ".join(bits))
                tag.attrs[attr] = ", ".join(parts)
            elif attr == "style":
                tag.attrs[attr] = fix_css(val, base, rel)
            elif attr == "content" and HOST_RE.search(val):
                tag.attrs[attr] = HOST_RE.sub("https://immunitet.org", val)
            elif HOST_RE.search(val):
                # служебные адреса OpenCart в value/data-* (комментарии, cookie): без тестового домена
                tag.attrs[attr] = HOST_RE.sub(root_prefix, val)
    for st in soup.find_all("style"):
        if st.string:
            st.string = fix_css(st.string, base, rel)
    for sc in soup.find_all("script"):
        if sc.string and HOST_RE.search(sc.string):
            # в JSON-LD оставляем будущий боевой адрес, в обычном JS — путь от корня снимка
            if sc.get("type") == "application/ld+json":
                sc.string = HOST_RE.sub("https://immunitet.org", sc.string)
            else:
                sc.string = HOST_RE.sub(root_prefix, sc.string)
    out = SITE / rel
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(str(soup), encoding="utf-8")


def main():
    if SITE.exists():
        shutil.rmtree(SITE)
    SITE.mkdir()
    for f in ASSETS.rglob("*"):
        if not f.is_file() or f.suffix.lower() == ".php":
            continue
        rel = f.relative_to(ASSETS).as_posix()
        out = SITE / rel
        out.parent.mkdir(parents=True, exist_ok=True)
        if f.suffix.lower() == ".css":
            out.write_text(fix_css(f.read_text(encoding="utf-8", errors="ignore"), f"https://{HOST}/{rel}", rel), encoding="utf-8")
        else:
            shutil.copy2(f, out)
    for url, rel in pages.items():
        build_page(url, rel)
    (ROOT / "case_fixes.txt").write_text("\n".join(f"{a} -> {b}" for a, b in sorted(CASE_FIXES)), encoding="utf-8")
    print("case fixes:", len(CASE_FIXES))
    print("pages:", len(pages), "files:", sum(1 for _ in SITE.rglob("*") if _.is_file()))


if __name__ == "__main__":
    main()
