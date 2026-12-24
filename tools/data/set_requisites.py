"""Владелец сайта вместо ООО "Иммунитет.орг" теперь ООО "НПФ "МикроЭПМ" (клиент, 24.12.2026).

Меняет юрлицо в подвале, контактах, реквизитах, политике, согласиях, условиях покупки и cookie.
Каждая замена обязана найтись ровно указанное число раз, иначе скрипт останавливается до записи.
"""
import json
from pathlib import Path

WWW = Path(__file__).resolve().parents[2] / "www"
NAME = 'ООО "НПФ "МикроЭПМ"'
IDS = "ИНН 7804034933, ОГРН 1027802752878"
ADDR = "198097, Россия, г. Санкт-Петербург, пер. Огородный, 23"
OLD, OLD_IDS = "ООО «Иммунитет.орг»", "ИНН 7805304727, ОГРН 1157847028790"
DATE = "24.12.2026"
CONTENT = "content/pages/%s/main.html"


def rows(pairs):
    return "\n".join(f'<div class="imm-docs__row"><dt>{k}</dt><dd>{v}</dd></div>' for k, v in pairs)


OWNER = rows([
    ("Полное наименование", 'Общество с ограниченной ответственностью "Научно-производственная фирма "МикроЭПМ"'),
    ("Сокращённое наименование", NAME), ("ИНН", "7804034933"), ("КПП", "780501001"), ("ОГРН", "1027802752878"),
    ("ОКПО", "33159359"), ("ОКАТО", "40276565000"), ("Юридический адрес", ADDR),
    ("Почтовый адрес", "198096, г. Санкт-Петербург, а/я 137"), ("Расчётный счёт", "40702810355080109937"),
    ("Банк", 'Северо-Западный Банк ПАО "Сбербанк России", г. Санкт-Петербург'), ("БИК", "044030653"),
    ("Корреспондентский счёт", "30101810500000000653"),
    ("Электронная почта", '<a href="mailto:info@immunitet.org">info@immunitet.org</a>'),
])
MAKER = rows([
    ("Полное наименование", 'Общество с ограниченной ответственностью "ВИТАФОН"'), ("Сокращённое наименование", 'ООО "Витафон"'),
    ("ИНН", "7805073300"), ("КПП", "780501001"), ("ОГРН", "1027802752856"), ("ОКПО", "23138557"),
])
out = {}


def edit(path, subs):
    p = WWW / path
    s = p.read_bytes().decode("utf-8")
    for old, new, n in subs:
        assert s.count(old) == n, (path, old[:70], s.count(old))
        s = s.replace(old, new)
    out[p] = s


old_addr = "198097, Санкт-Петербург, Огородный переулок, д. 23 лит. А"
old_full = "198097, Россия, Санкт-Петербург, Огородный переулок, д. 23, литера А"
edit("templates/partials/footer.php", [(OLD, NAME, 2), (OLD_IDS, IDS, 1), (old_full, ADDR, 1)])
edit(CONTENT % "contacts", [(
    '<h2>' + OLD + '</h2>\n<address>198097, Россия, Санкт-Петербург, Огородный переулок, д.&nbsp;23, литера&nbsp;А</address>',
    f'<h2>{NAME}</h2>\n<p class="imm-contact-card__note">Владелец сайта, {IDS}</p>\n<address>{ADDR}</address>\n'
    '<h2>ООО "Витафон"</h2>\n<p class="imm-contact-card__note">Производитель аппаратов, ИНН 7805073300, ОГРН 1027802752856</p>', 1)])
s = (WWW / (CONTENT % "documents")).read_bytes().decode("utf-8")
a = s.index('<section class="imm-docs__section" aria-labelledby="docs-requisites">')
b = s.index('<section class="imm-docs__section" aria-labelledby="docs-registration">')
section = '<section class="imm-docs__section" aria-labelledby="%s">\n<h2 class="imm-docs__title" id="%s">%s</h2>\n<dl class="imm-docs__requisites">\n%s\n</dl>\n</section>\n'
edit(CONTENT % "documents", [
    (s[a:b], section % (("docs-requisites",) * 2 + ("Владелец сайта", OWNER)) + section % (("docs-maker",) * 2 + ("Производитель", MAKER)), 1),
    # сканы старые, без имени компании их приняли бы за документы нового владельца
    ('<p class="imm-doc-card__meta">Межрайонная', '<p class="imm-doc-card__meta">ООО "Иммунитет.орг", Межрайонная', 2)])
about = "Реквизиты владельца сайта НПФ МикроЭПМ и производителя аппаратов Витафон: наименования, ИНН, ОГРН, адреса, банковский счёт."
edit("content/pages/documents/meta.json", [
    ("Официальные документы и реквизиты " + OLD + ". Юридическая информация о компании, регистрационные данные и контактные сведения.", about, 4),
    ("Документы и реквизиты " + OLD, "Документы и реквизиты НПФ МикроЭПМ и Витафон", 4),
    ("ООО Иммунитет.орг", "ООО НПФ МикроЭПМ, ООО Витафон", 1)])
edit("content/pages/policy/meta.json", [("Политика конфиденциальности ООО Иммунитет.орг", "Политика конфиденциальности ООО НПФ МикроЭПМ", 8)])
edit(CONTENT % "policy", [('ООО "Иммунитет.орг"', NAME, 1), (OLD, NAME, 1), (OLD_IDS, IDS, 1), (old_addr, ADDR, 1),
                          ("Редакция от 23.12.2026.", f"Редакция от {DATE}.", 1)])
for page, addresses in (("order-consent", 1), ("purchase-terms", 2)):
    edit(CONTENT % page, [(OLD, NAME, 1), (OLD_IDS, IDS, 1), (old_addr, ADDR, addresses), ("Редакция от 14.10.2026", f"Редакция от {DATE}", 1)])
edit(CONTENT % "soglasie-na-obrabotku-personalnyh-dannyh", [(OLD, NAME, 1), (OLD_IDS, IDS, 1), (old_addr, ADDR, 1), ("Редакция от 23.12.2026", f"Редакция от {DATE}", 1)])
edit(CONTENT % "soglasie-na-rassylku", [(OLD, NAME, 1), (OLD_IDS, IDS, 1), (old_full, ADDR, 1), ("Редакция от 23.12.2026", f"Редакция от {DATE}", 1)])
edit(CONTENT % "plavila-ispolzovaniya-cookie", [("ООО «Иммунитет.ОРГ»", NAME, 1), (OLD, NAME, 1), (OLD_IDS, IDS, 1), (old_full, ADDR, 1),
                                                ("Редакция от 23.12.2026", f"Редакция от {DATE}", 1)])
edit("app/shop.php", [("'policy' => '23.12.2026', 'order-consent' => '14.10.2026', 'purchase-terms' => '14.10.2026'",
                       "'policy' => '%s', 'order-consent' => '%s', 'purchase-terms' => '%s'" % ((DATE,) * 3), 1),
                      ("dannyh' => '23.12.2026', 'soglasie-na-rassylku' => '23.12.2026'", "dannyh' => '%s', 'soglasie-na-rassylku' => '%s'" % ((DATE,) * 2), 1)])
edit("app/schema.php", [("        'name' => 'Иммунитет',\n        'url' => SITE_URL . '/',\n        'logo'",
                         "        'name' => 'Иммунитет',\n        'legalName' => 'ООО \"НПФ \"МикроЭПМ\"',\n        'taxID' => '7804034933',\n        'url' => SITE_URL . '/',\n        'logo'", 1),
                        ("'Огородный переулок, д. 23, литера А'", "'пер. Огородный, 23'", 1)])
for p, s in out.items():
    if p.suffix == ".json":
        json.loads(s)
    p.write_bytes(s.encode("utf-8"))
print(len(out), "файлов")
