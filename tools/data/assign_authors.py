"""Авторы статей, которые были подписаны "Иммунитет.орг" (ответ клиента 24.12.2026).

Рябчук Ф.Н.: дети, аллергии, гастроэнтерология. Куртов А.И.: урология. Федоров В.А.: все остальные.
Ставит автора в шапку статьи, в блок "Автор статьи" внизу, в разметку Article и в поле authors
файла meta.json (по нему собираются страницы авторов). Список пишет в _work/avtory-24-12.md.
Повторный запуск ничего не меняет: берутся только статьи без поля authors.
"""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PAGES = ROOT / "www/content/pages"
PEOPLE = {
    "ryabchuk": ("Рябчук Ф.Н.", "к.м.н., педиатр-гастроэнтеролог", "Рябчук Фаина Николаевна"),
    "kurtov": ("Куртов А.И.", "к.м.н., врач-уролог", "Куртов Анатолий Иванович"),
    "fedorov": ("Федоров В.А.", "биофизик", "Федоров Вячеслав Алексеевич"),
}
# папка статьи: (кто, почему); остальные без автора достаются Федорову
TOPICS = {
    "metodika-lecheniya-hronicheskogo-gastrita-vitafonom": ("ryabchuk", "гастроэнтерология"),
    "kak_podnjat_immunitet_rebenku": ("ryabchuk", "дети"),
    "metodika-uvelicheniya-laktacii-vitafonom": ("ryabchuk", "дети (грудное вскармливание)"),
    "pochemu-malo-moloka-u-kormyashchej-mamy": ("ryabchuk", "дети (грудное вскармливание)"),
    "metodika-lecheniya-adenomy-prostaty-dgpzh-vitafonom": ("kurtov", "урология"),
    "metodika-lecheniya-prostatita-vitafonom": ("kurtov", "урология"),
}
MARK = ('<span aria-hidden="true" class="imm-article-author__mark"><svg focusable="false" viewbox="0 0 24 24"><path d="M5 3v5a4 4 0 0 0 8 0V3M3.5 3h3M11.5 3h3M9 12v3a5 5 0 0 0 10 0v-2" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"></path>'
        '<circle cx="19" cy="10.5" fill="none" r="2.5" stroke="currentColor" stroke-width="1.5"></circle></svg></span>')


def read(p):
    return p.read_bytes().decode("utf-8")


def one(text, old, new):
    assert text.count(old) == 1, (old[:60], text.count(old))
    return text.replace(old, new)


nested = json.loads(read(ROOT / "www/content/nested-urls.json"))
rows = []
for meta_file in sorted(PAGES.rglob("meta.json")):
    raw = read(meta_file)
    meta = json.loads(raw)
    if meta.get("type") != "article" or meta.get("authors"):
        continue
    page = meta_file.with_name("main.html")
    html = read(page)
    nl = "\r\n" if "\r\n" in html else "\n"
    html = html.replace("\r\n", "\n")
    who, why = TOPICS.get(meta_file.parent.name, ("fedorov", "остальные темы"))
    name, role, full = PEOPLE[who]
    html = one(html, '<span class="imm-article-byline__name">Иммунитет.орг</span>', f'<span class="imm-article-byline__name">{role} {name}</span>')
    html = one(html, '"author":{"@type":"Person","name":"Иммунитет.орг"}', '"author":{"@type":"Person","name":"%s"}' % name)
    people = (f'<p class="imm-article-author__title">Автор статьи</p><div class="imm-article-author__people"><div class="imm-article-author__person">{MARK}'
              f'<div class="imm-article-author__info"><p class="imm-article-author__name">{name}</p><p class="imm-article-author__role">{role}</p></div></div></div>')
    if 'class="imm-article-author"' in html:  # уже есть строка "Проверил"
        html = one(html, '<section aria-label="Об авторе" class="imm-article-author">', '<section aria-label="Об авторе" class="imm-article-author">' + people)
    else:
        block = f'<section aria-label="Об авторе" class="imm-article-author">{people}</section>\n'
        sources = re.search(r'<section[^>]*class="imm-article-sources"', html)
        at = sources.start() if sources else html.index("</div>\n</div>\n{{part:article/mobile-quiz}}")
        html = html[:at] + block + html[at:]
    page.write_bytes(html.replace("\n", nl).encode("utf-8"))
    field = json.dumps([{"name": name, "role": role}], ensure_ascii=False, indent=1).replace("\n", "\n ")
    body = raw.replace("\r\n", "\n").rstrip()
    assert body.endswith("}")
    new = body[:-1].rstrip() + ',\n "authors": ' + field + "\n}\n"
    json.loads(new)
    meta_file.write_bytes(new.replace("\n", "\r\n" if "\r\n" in raw else "\n").encode("utf-8"))
    path = "/" + meta_file.parent.relative_to(PAGES).as_posix()
    title = re.sub(r"<[^>]+>", "", re.search(r"<h1[^>]*>(.*?)</h1>", html, re.S)[1]).strip()
    rows.append((full, title, nested.get(path, path.replace("_", "-")), why))

if rows:
    out = ["# Авторы статей, которые были подписаны \"Иммунитет.орг\" (24.12.2026)", ""]
    for _, _, full in PEOPLE.values():
        mine = [r for r in rows if r[0] == full]
        out += [f"## {full}: {len(mine)}", ""] + [f"- {t} ({w}): {u}" for _, t, u, w in mine] + [""]
    (ROOT / "_work/avtory-24-12.md").write_text("\n".join(out), encoding="utf-8")
print(len(rows), "статей")
