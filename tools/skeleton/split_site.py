"""Собирает каркас сайта на PHP из статического снимка site/.

Каждая страница снимка делится на части:
  - общие для всех: шапка, подвал с окнами и скриптами, служебное начало <head>
    -> www/templates/partials/*.php (одна копия на весь сайт);
  - набор стилей и скриптов по типу страницы -> www/templates/assets/<тип>.php;
  - своё у каждой страницы: заголовок, мета-теги, разметка Schema.org, середина
    -> www/content/pages/<адрес>/meta.json и main.html.

Ссылки внутри приводятся к виду от корня сайта с меткой {{B}}: на стенде она
превращается в /vitafon.ru, на рабочем домене в пустую строку.
Английская версия не переносится (ТЗ, п. 1), переключатель языка убирается.

Запуск: python split_site.py  (www/ пересоздаётся, кроме кода в www/app и шаблона layout.php)
"""
import json, re, shutil
from pathlib import Path
from collections import Counter, defaultdict
from common import SITE, pages, route_of, rootify, split, posixpath

WWW = SITE.parent / "www"
LANG_LINK = re.compile(r'\s*<a aria-label="Язык: English"[^>]*>EN</a>')
LANG_BLOCK = re.compile(r'<div class="imm-lang-desktop">\s*</div>\s*')
COOKIE = re.compile(r'value="[./]*\?route=common/cookie\.confirm')

ASSET_NAMES = {  # отличительный файл набора -> имя типа страницы
    "product-purchase.css": "product",
    "article-audio.css": "article",
    "store-filters.js": "store-category",
    "homepage-redesign.css": "home",
    "quiz.css": "quiz",
    "information-editorial.css": "information",
    "catalog-articles.css": "blog-category",
}


def asset_type(block):
    for marker, name in ASSET_NAMES.items():
        if marker in block:
            return name
    return "base"


def php_tpl(html):
    """{{B}} -> вывод константы B в шаблонах."""
    return html.replace("{{B}}", "<?= B ?>")


def parse_head(head, page_dir):
    head = rootify(head, page_dir)
    t0, t1 = head.index("<title>"), head.index("</title>")
    first_asset = re.search(r'<(?:script|link) [^>]*(?:src|href)="\{\{B\}\}/catalog/', head).start()
    canon = head.index('rel="canonical"')
    canon = head.rindex("<link", 0, canon)
    dns = head.index('<link href="//cloud.roistat.com"')
    ld_start = head.find('<script type="application/ld+json">', canon)
    ld = head[ld_start:dns].strip() if 0 <= ld_start < dns else ""
    return {
        "common_top": head[: t0],
        "title": head[t0 + 7 : t1],
        "meta": head[t1 + 8 : first_asset].strip(),
        "assets": head[first_asset:canon].rstrip(),
        "ld": ld,
        "common_bottom": head[dns:],
    }


def main():
    for sub in ("content", "templates/partials", "templates/assets"):
        shutil.rmtree(WWW / sub, ignore_errors=True)
        (WWW / sub).mkdir(parents=True, exist_ok=True)

    shared = defaultdict(Counter)
    assets = {}
    count = 0
    for rel, f in pages("ru"):
        html = f.read_text(encoding="utf-8")
        page_dir = posixpath.dirname(rel)
        part = split(html)
        head = parse_head(part["head"], page_dir)
        a_type = asset_type(head["assets"])
        assets.setdefault(a_type, Counter())[head["assets"]] += 1

        header = LANG_BLOCK.sub("", LANG_LINK.sub("", rootify(part["header"], page_dir)))
        tail = COOKIE.sub('value="{{B}}/?route=common/cookie.confirm', rootify(part["tail"], page_dir))
        shared["header"][header] += 1
        shared["tail"][tail] += 1
        shared["head_top"][head["common_top"]] += 1
        shared["head_bottom"][head["common_bottom"]] += 1

        body_class = re.search(r'class="([^"]*)"', part["body_tag"])
        route, page_no = route_of(rel)
        suffix = f".page-{page_no}" if page_no else ""
        out = WWW / "content/pages" / (route.strip("/") or "index")
        out.mkdir(parents=True, exist_ok=True)
        meta = {
            "type": a_type,
            "title": head["title"],
            "body_class": body_class.group(1) if body_class else "",
            "meta": head["meta"],
            "ld": head["ld"],
        }
        (out / f"meta{suffix}.json").write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
        (out / f"main{suffix}.html").write_text(rootify(part["main"], page_dir) + "\n", encoding="utf-8")
        count += 1

    # общие части: берём вариант, который встречается чаще всех (на главной
    # шапка отличается только двумя относительными ссылками на несуществующие страницы)
    files = {"header": "header.php", "tail": "footer.php", "head_top": "head-top.php", "head_bottom": "head-bottom.php"}
    for key, name in files.items():
        best, n = shared[key].most_common(1)[0]
        (WWW / "templates/partials" / name).write_text(php_tpl(best.strip("\n")) + "\n", encoding="utf-8")
        print(f"{name}: {n} из {count} страниц совпали, вариантов {len(shared[key])}")
    for name, c in assets.items():
        block, n = c.most_common(1)[0]
        (WWW / "templates/assets" / f"{name}.php").write_text(php_tpl(block) + "\n", encoding="utf-8")
        print(f"assets/{name}.php: {sum(c.values())} страниц, вариантов {len(c)}")
    # страницы, которых не было в снимке (404 и т. п.), лежат в tools/skeleton/extra
    extra = Path(__file__).parent / "extra"
    for d in extra.iterdir():
        shutil.copytree(d, WWW / "content/pages" / d.name)
    print("страниц:", count, "+ своих:", len(list(extra.iterdir())))


if __name__ == "__main__":
    main()
