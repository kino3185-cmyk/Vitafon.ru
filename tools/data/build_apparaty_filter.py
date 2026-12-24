"""Данные для фильтра каталога аппаратов (ТЗ, п. 78): www/content/apparaty-filter.json.

Запуск из корня проекта: python -X utf8 tools/data/build_apparaty_filter.py

Связь "аппарат: заболевание" не придумывается, а читается из описаний товаров
(www/content/products/N.json):
- раздел "Основные показания к применению": список заболеваний у каждого аппарата;
- фраза "аппарат ... предпочтителен для лечения таких заболеваний, как ...".
Пометки в скобках ("приобретается дополнительно" и т. п.) сохраняются как есть.
Воздействие, таймер и аккумулятор берутся из таблицы "Характеристики".

После него запустить preferred_devices.py: метки "Предпочтителен" ставятся по списку клиента.
Скрипт останавливается, если в описании появился пункт, которого нет в списке ниже.
"""
import html
import json
import re
from pathlib import Path

WWW = Path(__file__).resolve().parents[2] / "www"
SECTION = "tovary_zdorovia/apparaty_vitafon"
OUT = WWW / "content/apparaty-filter.json"

# группа -> (адрес, название, начала строк из показаний)
CONDITIONS = {
    "Позвоночник и суставы": [
        ("osteohondroz", "Остеохондроз, радикулит", ["Остеохондроз"]),
        ("mezhpozvonochnaya-gryzha", "Межпозвоночная грыжа", ["Грыжа межпозвоночного диска"]),
        ("skolioz", "Сколиоз", ["Сколиоз"]),
        ("bol-v-spine", "Боль в спине", ["Боль в спине"]),
        ("artroz-artrit", "Артроз, артрит", ["Артроз, артрит"]),
        ("menisk", "Повреждения мениска", ["Артроз, артрит, повреждения мениска"]),
        ("revmatoidnyj-poliartrit", "Ревматоидный полиартрит", ["Артроз, артрит, ревматоидный полиартрит"]),
        ("pyatochnaya-shpora", "Пяточная шпора", ["Пяточная шпора"]),
        ("podagra", "Подагра", ["Подагра"]),
    ],
    "Мужское здоровье": [
        ("adenoma-prostaty", "Аденома простаты (ДГПЖ)", ["Аденома предстательной железы"]),
        ("prostatit", "Простатит", ["Простатит"]),
        ("potenciya", "Импотенция, улучшение потенции", ["Импотенция", "Улучшение потенции"]),
        ("prezhdevremennaya-eyakulyaciya", "Преждевременная эякуляция", ["Преждевременная эякуляция"]),
        ("besplodie-u-muzhchin", "Бесплодие у мужчин", ["Бесплодие у мужчин"]),
    ],
    "Женское здоровье": [
        ("boleznennye-menstruacii", "Болезненные менструации", ["Болезненные менструации"]),
        ("narushenie-cikla", "Нарушение менструального цикла", ["Нарушение менструального цикла"]),
        ("seroznyj-mastit", "Серозный мастит", ["Серозный мастит"]),
        ("laktostaz", "Лактостаз", ["Лактостаз"]),
        ("laktaciya", "Улучшение лактации", ["Улучшение лактации"]),
        ("besplodie-u-zhenshchin", "Бесплодие у женщин", ["Бесплодие у женщин"]),
    ],
    "Урология": [
        ("pochechnaya-nedostatochnost", "Почечная недостаточность", ["Почечная недостаточность"]),
        ("pielonefrit", "Пиелонефрит", ["Хронический пиелонефрит", "Пиелонефрит"]),
        ("cistit", "Цистит", ["Цистит"]),
        ("nederzhanie-mochi", "Недержание мочи у взрослых", ["Недержание мочи у взрослых"]),
        ("enurez", "Энурез и энкопрез", ["Энурез и энкопрез"]),
    ],
    "Желудок и кишечник": [
        ("gastrit", "Хронический гастрит", ["Хронический гастрит"]),
        ("duodenit", "Дуоденит", ["Дуоденит"]),
        ("zapor", "Запор", ["Запор"]),
        ("gemorroj", "Геморрой", ["Геморрой"]),
        ("disbakterioz", "Дисбактериоз", ["Дисбактериоз"]),
        ("koliki", "Колики", ["Колики"]),
    ],
    "Сердце и сосуды": [
        ("gipertoniya", "Гипертония", ["АРТЕРИАЛЬНАЯ ГИПЕРТЕНЗИЯ"]),
        ("stenokardiya", "Стенокардия, ишемическая болезнь сердца", ["Стенокардия"]),
        ("posledstviya-insulta", "Последствия инсульта", ["Последствия инсульта"]),
        ("aritmiya", "Аритмия", ["Аритмии"]),
        ("varikoz", "Варикоз", ["Варикоз вен"]),
        ("troficheskie-yazvy", "Трофические язвы", ["Трофические язвы"]),
        ("vegetososudistaya-distoniya", "Вегетососудистая дистония", ["ВЕГЕТОСОСУДИСТАЯ ДИСТОНИЯ"]),
        ("diabeticheskaya-angiopatiya", "Диабетическая ангиопатия", ["ДИАБЕТИЧЕСКАЯ АНГИОПАТИЯ"]),
        ("limfostaz", "Лимфостаз ног", ["ЛИМФОСТАЗ НИЖНИХ КОНЕЧНОСТЕЙ"]),
    ],
    "Простуда, ОРВИ": [
        ("gajmorit", "Гайморит", ["Гайморит"]),
        ("rinit", "Ринит (насморк)", ["Ринит"]),
        ("tonzillit", "Тонзиллит (ангина)", ["Тонзиллит"]),
        ("bronhit", "Бронхит", ["Бронхит"]),
        ("traheit", "Трахеит", ["Бронхит, трахеит", "Трахеит"]),
    ],
    "Травмы": [
        ("perelomy", "Переломы конечностей и ребер", ["Переломы конечностей"]),
        ("kompressionnyj-perelom", "Компрессионный перелом позвоночника", ["Компрессионный перелом"]),
        ("rana", "Рана, послеоперационный шов", ["Рана"]),
        ("ozhog", "Ожог", ["Ожог"]),
        ("ushib", "Ушиб, гематома", ["Ушиб"]),
        ("vyvih", "Вывих, растяжение", ["Вывих"]),
        ("otmorozhenie", "Отморожение конечностей", ["Отморожение"]),
    ],
    "Глаза, зубы, уши": [
        ("glaukoma-katarakta", "Глаукома и катаракта", ["Глаукома"]),
        ("blizorukost", "Близорукость и дальнозоркость", ["Близорукость"]),
        ("zubnaya-bol", "Зубная боль", ["Зубная боль"]),
        ("gingivit-parodontit", "Гингивит, пародонтит", ["Гингивит", "Пародонтология"]),
        ("karies", "Кариес", ["Кариес"]),
        ("stomatit", "Стоматит", ["Стоматит"]),
        ("tugouhost", "Нейросенсорная тугоухость", ["Нейросенсорная тугоухость"]),
        ("otit", "Отит", ["Отит"]),
    ],
    "Другие заболевания": [
        ("saharnyj-diabet", "Сахарный диабет", ["САХАРНЫЙ ДИАБЕТ"]),
        ("gepatit", "Хронический гепатит", ["ХРОНИЧЕСКИЙ ГЕПАТИТ", "ХРОНИЧЕСКИЙ ВИРУСНЫЙ ГЕПАТИТ"]),
        ("allergiya", "Аллергия", ["АЛЛЕРГИЯ"]),
        ("prolezhni", "Пролежни со стороны спины", ["ПРОЛЕЖНИ"]),
    ],
}
# есть в показаниях, но это не заболевания: в фильтр не берем
NOT_DISEASES = ["Общая ресурсная поддержка организма", "Увеличение работоспособности", "Снятие усталости мышц",
                "Профилактика простудных заболеваний", "Улучшение качества сна", "Ортодонтия"]

# слова из фразы "предпочтителен для лечения таких заболеваний, как" (Витафон-5) -> заболевание
PREFERRED_V5 = {
    "артрит": "artroz-artrit", "артроз": "artroz-artrit", "остеохондроз": "osteohondroz",
    "межпозвонковая грыжа": "mezhpozvonochnaya-gryzha", "радикулит": "osteohondroz",
    "боли в спине": "bol-v-spine", "пяточная шпора": "pyatochnaya-shpora",
    "аденома предстательной железы": "adenoma-prostaty", "простатит": "prostatit",
}
# "Наличие матраца делает Витафон-2 (расширенная комплектация) более предпочтительным при лечении
# распространенного остеохондроза, ожогов большой площади и пролежней со стороны спины"
PREFERRED_V2_PHRASE = "более предпочтительным при лечении распространенного остеохондроза, ожогов большой площади и пролежней со стороны спины"
CONDITION_NOTES = {
    "osteohondroz": "При распространенном остеохондрозе предпочтительнее Витафон-2 в расширенной комплектации.",
    "ozhog": "При ожогах большой площади предпочтительнее Витафон-2 в расширенной комплектации.",
}


def text(s):
    s = html.unescape(re.sub(r"<[^>]+>", " ", s)).replace("\xa0", " ")
    s = re.sub(r"\s+", " ", s).strip()
    return re.sub(r"\s+([,.;)])", r"\1", s)


def read(path):
    return json.loads(Path(path).read_text(encoding="utf-8"))


def indications(desc):
    start = desc.index("показания к применению")
    part = desc[start:desc.index("<h2", start)]
    raw = [text(x) for x in re.findall(r"<(?:li|h5|p)\b[^>]*>(.*?)</(?:li|h5|p)>", part, re.S)]
    return [x for x in raw if x and not x.endswith("в том числе:")]


def remark(raw):
    """Пометка в скобках о том, что нужно для лечения: 'с использованием ...'."""
    found = [m for m in re.findall(r"\(([^()]*)\)", raw) if "использован" in m]
    found = [re.sub(r"с использование(?= )", "с использованием", m) for m in found]
    found = [m.replace("излучателя - термофона", "излучателя (термофона)").replace(" - ", ", ") for m in found]
    return "; ".join(found)


def main():
    cards = read(WWW / f"content/pages/{SECTION}/meta.json")["cards"]
    products, linked, best, remarks, features = {}, {}, {}, {}, {}
    flat = [(cid, starts) for items in CONDITIONS.values() for cid, _, starts in items]
    unknown = set()
    for card in cards:
        slug = card["href"].rsplit("/", 1)[-1]
        pid = read(WWW / f"content/pages/{SECTION}/{slug}/meta.json")["product"]
        product = read(WWW / f"content/products/{pid}.json")
        products[slug] = {"id": pid, "name": product["name"]}
        for raw in indications(product["description"]):
            hits = [cid for cid, starts in flat if any(raw.startswith(s) for s in starts)]
            if not hits and not any(raw.startswith(s) for s in NOT_DISEASES):
                unknown.add(f"{slug}: {raw}")
            for cid in hits:
                linked.setdefault(cid, []).append(slug)
                if remark(raw):
                    # "Бронхит, трахеит (с инфракрасным излучателем)": пометка про трахеит, бронхит лечат и без него
                    if cid != "bronhit":
                        remarks.setdefault(cid, {}).setdefault(remark(raw), []).append(slug)
        plain = text(product["description"])
        phrase = re.search(r"предпочтителен для лечения таких заболеваний, как:(.*?)\.(?:\s|$)", plain)
        if phrase:
            for word, cid in PREFERRED_V5.items():
                assert word in phrase.group(1), f"{slug}: в фразе нет слова {word}"
                best.setdefault(cid, set()).add(slug)
        if slug == "vitafon-2-full":
            assert PREFERRED_V2_PHRASE in plain, "фраза про Витафон-2 изменилась"
            best.setdefault("prolezhni", set()).add(slug)
        specs = text(" ".join(d["html"] for d in product["details"]))

        def spec(name):
            value = re.search(re.escape(name) + r" (\S+)", specs)
            assert value, f"{slug}: нет характеристики {name}"
            return value.group(1)

        features[slug] = [name for name, on in {
            "vibro": spec("Количество одновременно подключаемых виброфонов").isdigit(),
            "infrared": spec("Наличие инфракрасного излучателя") == "Да",
            "timer": spec("Наличие таймера") == "Да",
            "battery": spec("Наличие аккумулятора") == "Да",
        }.items() if on]
    if unknown:
        raise SystemExit("Нет в списке заболеваний:\n" + "\n".join(sorted(unknown)))

    order = list(products)
    groups = []
    for title, items in CONDITIONS.items():
        out = []
        for cid, label, _ in items:
            devices = [s for s in order if s in linked.get(cid, []) or s in best.get(cid, set())]
            assert devices, f"нет аппаратов: {cid}"
            item = {"id": cid, "label": label, "devices": devices}
            if best.get(cid):
                item["best"] = [s for s in order if s in best[cid]]
            if cid in CONDITION_NOTES:
                item["note"] = CONDITION_NOTES[cid]
            if remarks.get(cid):
                item["remarks"] = [{"devices": slugs, "text": t} for t, slugs in remarks[cid].items()]
            out.append(item)
        groups.append({"title": title, "items": out})

    OUT.write_text(json.dumps({
        "source": "Описания товаров content/products/N.json: раздел \"Основные показания к применению\", фразы о предпочтительности, таблица \"Характеристики\". Собрано tools/data/build_apparaty_filter.py",
        "products": products, "features": features, "groups": groups,
    }, ensure_ascii=False, indent=1) + "\n", encoding="utf-8", newline="\n")
    print("аппаратов", len(products), "| заболеваний", sum(len(g["items"]) for g in groups))
    for g in groups:
        for i in g["items"]:
            print(f"  {i['label']}: {len(i['devices'])}, предпочтительны {len(i.get('best', []))}, пометок {len(i.get('remarks', []))}")
    for s, f in features.items():
        print(" ", s, f)


main()
