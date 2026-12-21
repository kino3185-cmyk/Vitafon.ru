"""Общие функции разбора снимка: деление страницы на части и приведение ссылок к виду от корня."""
import re, posixpath
from pathlib import Path
from urllib.parse import unquote

SITE = Path(__file__).resolve().parents[2] / "site"
WWW = SITE.parent / "www"  # картинки, стили и PDF лежат уже здесь
ATTR_RE = re.compile(r'(\s(?:href|src|action|poster|data-[\w-]+|content)=")([^"]*)(")')
SRCSET_RE = re.compile(r'(\ssrcset=")([^"]*)(")')
URL_IN_CSS = re.compile(r'url\((["\']?)([^)"\']+)\1\)')


def pages(lang="ru"):
    for f in sorted(SITE.rglob("*.html")):
        rel = f.relative_to(SITE).as_posix()
        if lang == "ru" and rel.startswith("en/"):
            continue
        yield rel, f


def route_of(rel):
    """site/a/b/index.html -> /a/b ; a/b/index.page-2.html -> /a/b?page=2"""
    d, name = posixpath.split(rel)
    path = "/" + d if d else "/"
    m = re.match(r"index\.page-(\d+)\.html$", name)
    return path, (int(m.group(1)) if m else None)


def to_root(url, page_dir):
    """Относительную ссылку страницы переводит в путь от корня сайта: ../../x/ -> /x"""
    if not url or url.startswith(("http:", "https:", "//", "#", "mailto:", "tel:", "data:", "javascript:", "{")):
        return None
    if url.startswith("/"):
        return None
    if not url.startswith(("./", "../", "?")) and url not in ("", "."):
        first = url.split("?")[0].split("#")[0]
        target = unquote(posixpath.normpath(posixpath.join(page_dir, first)))
        if not ((SITE / target).exists() or (WWW / target).exists()):
            return None
    path, sep, rest = url, "", ""
    for ch in "?#":
        if ch in path:
            i = path.index(ch)
            path, rest = path[:i], path[i:] + rest
            break
    joined = posixpath.normpath(posixpath.join("/" + page_dir, path)) if path not in ("", ".", "./") else "/" + page_dir
    joined = "/" + joined.lstrip("/")
    if joined != "/" and joined.endswith("/index.html"):
        joined = joined[: -len("index.html")]
    m = re.match(r"(.*/)index\.page-(\d+)\.html$", joined)
    if m:
        joined, rest = m.group(1), f"?page={m.group(2)}" + rest
    # страницы без слеша на конце (как требует ТЗ), файлы как есть
    if joined != "/" and joined.endswith("/"):
        joined = joined.rstrip("/")
    return joined + rest


def rootify(html, page_dir):
    def attr(m):
        r = to_root(m.group(2), page_dir)
        if r is None:
            return m.group(0)
        if m.group(1).strip().startswith("content="):
            return m.group(0)
        return m.group(1) + "{{B}}" + r + m.group(3)

    def srcset(m):
        parts = []
        for p in m.group(2).split(","):
            bits = p.strip().split(" ", 1)
            r = to_root(bits[0], page_dir)
            parts.append(("{{B}}" + r if r else bits[0]) + (" " + bits[1] if len(bits) > 1 else ""))
        return m.group(1) + ", ".join(parts) + m.group(3)

    def css(m):
        r = to_root(m.group(2), page_dir)
        return m.group(0) if r is None else f"url({m.group(1)}{{{{B}}}}{r}{m.group(1)})"

    html = ATTR_RE.sub(attr, html)
    html = SRCSET_RE.sub(srcset, html)
    html = URL_IN_CSS.sub(css, html)
    return html


def split(html):
    """head | шапка (от <body> до <main>) | main | хвост (подвал, окна, скрипты)."""
    h_end = html.index("</head>")
    b = html.index("<body", h_end)
    b_end = html.index(">", b) + 1
    m = html.index('<main class="content-container">', b_end)
    me = html.rindex("</main>") + len("</main>")
    return {
        "html_open": html[: html.index("<head>")],
        "head": html[html.index("<head>") + 6 : h_end],
        "body_tag": html[b:b_end],
        "header": html[b_end:m],
        "main": html[m:me],
        "tail": html[me : html.rindex("</body>")],
    }
