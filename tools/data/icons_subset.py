"""Значки Font Awesome: только те, что есть на сайте, одним маленьким файлом.

Полный набор весил 185 КБ и на слабом интернете приходил последним: кнопка меню, поиск и корзина
появлялись позже всего (жалоба клиента 25.12.2026). Скрипт собирает имена значков из шаблонов,
страниц и скриптов и пишет www/catalog/view/stylesheet/fonts/imm-icons.css со шрифтом внутри.
Добавили новый значок: запустить еще раз. python -X utf8 tools/data/icons_subset.py
"""
import base64
import io
import re
from pathlib import Path

from fontTools import subset
from fontTools.ttLib import TTFont

WWW = Path(__file__).resolve().parents[2] / "www"
FA = WWW / "catalog/view/stylesheet/fonts/fontawesome"
OUT = WWW / "catalog/view/stylesheet/fonts/imm-icons.css"

used = set()
for folder in ("templates", "app", "content", "catalog/view/javascript"):
    for f in (WWW / folder).rglob("*"):
        if f.suffix in (".php", ".html", ".json", ".js"):
            used |= set(re.findall(r"\bfa-[a-z0-9-]+", f.read_text(encoding="utf8", errors="ignore")))
for f in WWW.glob("*.php"):
    used |= set(re.findall(r"\bfa-[a-z0-9-]+", f.read_text(encoding="utf8", errors="ignore")))

css = (FA / "css/all.min.css").read_text(encoding="utf8")
start = css.index(".fa-0{")
common, rest = css[css.index("*/") + 2:start], css[start:]
rules, codes = [], set()
for names, code in re.findall(r"((?:\.fa-[a-z0-9-]+,?)+)\{--fa:\"\\([0-9a-f]+)\"[^}]*\}", rest):
    keep = [n for n in names.split(",") if n[1:] in used]
    if keep:
        rules.append(",".join(keep) + '{--fa:"\\' + code + '"}')
        codes.add(int(code, 16))


def font(name, weight):
    options = subset.Options()
    options.flavor = "woff"
    options.layout_features = []
    options.hinting = False
    f = TTFont(FA / f"webfonts/{name}.ttf")
    s = subset.Subsetter(options)
    s.populate(unicodes=codes)
    s.subset(f)
    f.flavor = "woff"
    out = io.BytesIO()
    f.save(out)
    data = base64.b64encode(out.getvalue()).decode()
    return ('@font-face{font-family:"Font Awesome 6 Free";font-style:normal;font-weight:%d;font-display:block;'
            'src:url(data:font/woff;base64,%s) format("woff")}' % (weight, data))


head = "/* Font Awesome Free 6.7.1, https://fontawesome.com/license/free. Только нужные значки: tools/data/icons_subset.py */\n"
# толщина значков в исходном файле записана в самом конце, отдельно от общей части
weights = ".fa-regular,.far{font-weight:400}.fa-solid,.fas{font-weight:900}"
body = head + common.strip() + weights + "".join(rules) + "\n" + font("fa-solid-900", 900) + "\n" + font("fa-regular-400", 400) + "\n"
OUT.write_text(body, encoding="utf8", newline="\n")
missing = sorted(n for n in used if not re.search(r"\." + n + r"[{,]", body))
if missing:
    print("НЕТ В НАБОРЕ:", *missing)
print(len(rules), "значков,", len(body.encode()) // 1024, "КБ;", " ".join(sorted(used)))
