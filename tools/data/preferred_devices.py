"""Метка "Предпочтителен" в фильтре каталога: список клиента от 24.12.2026 (вопрос 11 в документе с ответами)
и поправки Данила от 25.12.2026 (аллергия, пролежни, радикулит, гепатит, ДЦП).

Запуск из корня проекта: python -X utf8 tools/data/preferred_devices.py
Запускать после build_apparaty_filter.py: он собирает связь аппаратов с заболеваниями
из описаний, а этот скрипт ставит метки по списку клиента. Аппарат, который клиент
просит показывать при заболевании, добавляется в показ, даже если в описании его нет.
"""
import json
from pathlib import Path

F = Path(__file__).resolve().parents[2] / "www/content/apparaty-filter.json"
ALWAYS = ["vitafon-t", "vitafon-5"]
IK, V2, V2F, V5F = "vitafon-ik", "vitafon-2", "vitafon-2-full", "vitafon-5-full"
EXTRA = [
    (["artroz-artrit", "menisk", "revmatoidnyj-poliartrit"],
     ["vitafon-5-koleno", "vitafon-5-standart-polumatrac-orpo", "vitafon-5-full-polumatrac-orpo", V5F]),
    (["mezhpozvonochnaya-gryzha", "osteohondroz", "bol-v-spine", "skolioz"], [V5F, V2F, "vitafon-5-gryzha"]),
    (["boleznennye-menstruacii", "narushenie-cikla", "seroznyj-mastit", "laktostaz", "laktaciya", "besplodie-u-zhenshchin"], [V5F]),
    (["adenoma-prostaty", "prostatit", "potenciya", "prezhdevremennaya-eyakulyaciya", "besplodie-u-muzhchin"], [V5F]),
    (["nederzhanie-mochi", "enurez", "gastrit"], [V5F]),
    (["cistit", "saharnyj-diabet", "limfostaz", "diabeticheskaya-angiopatiya", "otit"], [IK, V2, V5F]),
    (["gepatit"], [IK, V2]),
    (["allergiya"], [V5F]),
    (["prolezhni"], [V2F]),
    (["radikulit"], [V5F, V2F, "vitafon-5-gryzha", "vitafon-5-bazovyj-matrac-orpo"]),
    (["dcp"], [V5F, V2F]),
    (["gajmorit", "rinit", "frontit", "tonzillit", "bronhit", "traheit"], [IK, V2]),
]

data = json.loads(F.read_text(encoding="utf8"))
order = list(data["products"])
data["products"]["vitafon-5-gryzha"]["name"] = "Комплект Витафон-5 для позвоночника"

# фронтит есть в методиках всех моделей, показываем те же аппараты, что при гайморите
lor = next(g for g in data["groups"] if g["title"] == "Простуда, ОРВИ")["items"]
if not any(i["id"] == "frontit" for i in lor):
    at = next(n for n, i in enumerate(lor) if i["id"] == "gajmorit")
    lor.insert(at + 1, {"id": "frontit", "label": "Фронтит", "devices": list(lor[at]["devices"])})

# радикулит отдельным пунктом: у него свой предпочтительный аппарат, показываем те же аппараты, что при остеохондрозе
spine = next(g for g in data["groups"] if g["title"] == "Позвоночник и суставы")["items"]
if not any(i["id"] == "radikulit" for i in spine):
    at = next(n for n, i in enumerate(spine) if i["id"] == "osteohondroz")
    spine[at]["label"] = "Остеохондроз"
    spine.insert(at + 1, {"id": "radikulit", "label": "Радикулит", "devices": list(spine[at]["devices"])})
# ДЦП в описаниях товаров нет, поэтому только аппараты из списка Данила
other = next(g for g in data["groups"] if g["title"] == "Другие заболевания")["items"]
if not any(i["id"] == "dcp" for i in other):
    other.append({"id": "dcp", "label": "ДЦП", "devices": []})

extra = {}
for ids, slugs in EXTRA:
    for cid in ids:
        extra.setdefault(cid, []).extend(slugs)
known = {i["id"] for g in data["groups"] for i in g["items"]}
assert set(extra) <= known, set(extra) - known
for group in data["groups"]:
    for item in group["items"]:
        best = set(ALWAYS + extra.get(item["id"], []))
        assert best <= set(order), best - set(order)
        added = best - set(item["devices"])
        item["best"] = [s for s in order if s in best]
        item["devices"] = [s for s in order if s in best or s in item["devices"]]
        if added:
            print(f"{item['label']}: добавлены в показ {', '.join(s for s in order if s in added)}")
F.write_text(json.dumps(data, ensure_ascii=False, indent=1) + "\n", encoding="utf8", newline="\n")
print("заболеваний", len(known), "у всех есть метка")
