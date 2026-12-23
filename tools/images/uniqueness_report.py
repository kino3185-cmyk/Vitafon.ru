"""Собирает tools/images/uniqueness_audit.md из списка картинок и ответов поиска Яндекса по картинке.

Запуск: python -X utf8 tools/images/uniqueness_report.py <imgs.json> <ya.json>
imgs.json: уникальные картинки главной и статей (дубли по содержимому убраны);
ya.json: ответ поиска по каждой ("в других размерах" и "сайты").
Свои копии (immunitet.org, vitafon.ru, наш стенд) чужими не считаются.
"""
import json, re, sys, urllib.parse as U
from pathlib import Path

HERE = Path(__file__).parent
OWN = re.compile(r"(^|\.)(immunitet\.org|иммунитет\.орг|xn--e1afapag0bbe\.xn--c1avg|vitafon\.ru|crazytest\.ru)$")
# что уже заменено: старый файл -> (новый файл, пояснение)
REPL = json.loads((HERE / "uniqueness_replaced.json").read_text(encoding="utf8")) if (HERE / "uniqueness_replaced.json").exists() else {}


def host(u):
    h = (U.urlparse(u or "").hostname or "").lower()
    return h[4:] if h.startswith("www.") else h


def own(h):
    return bool(OWN.search(h or ""))


def width(s):
    m = re.match(r"(\d+)\D+(\d+)", s or "")
    return int(m[1]) if m else 0


def judge(o, r):
    """свое / копии / чужая / не найдена"""
    if r is None:
        return "не проверена", [], ""
    foreign = [(width(s[0]), host(s[1]), s[1]) for s in r["sizes"] if not own(host(s[1]))]
    # сайт показал нашу же картинку прямой ссылкой на immunitet.org: это не чужой файл
    hosts = sorted({f[1] for f in foreign})
    big = max([f[0] for f in foreign] + [0])
    if not r["sizes"] and not r["sites"]:
        return "не найдена", [], ""
    if not foreign:
        return "уникальная", [], ""
    top = max(foreign)
    if big > o["w"] * 1.05 or len(hosts) >= 4:
        return "неуникальная", hosts, top[2]
    return "есть копии", hosts, top[2]


def short(u):
    """адрес для таблицы: без параметров, длинный обрезан"""
    u = u.split("?")[0]
    return u if len(u) < 110 else u[:107] + "..."


def main():
    imgs = json.loads(Path(sys.argv[1]).read_text(encoding="utf8"))
    ya = json.loads(Path(sys.argv[2]).read_text(encoding="utf8"))
    rows = [(o, *judge(o, ya.get(o["file"]))) for o in imgs]
    n = lambda k: sum(r[1] == k for r in rows)
    done = len(rows) - n("не проверена")
    out = ["# Уникальность изображений (п. 41)", "",
           f"Картинок на главной и в статьях без повторов: {len(rows)}. Проверено поиском Яндекса по картинке: {done}.", "",
           "| Итог | Сколько |", "|---|---|"]
    for k in ("уникальная", "есть копии", "неуникальная", "не найдена", "не проверена"):
        out.append(f"| {k} | {n(k)} |")
    out += ["", "Как читать:", "",
            "- **уникальная**: Яндекс нашел этот файл только у нас (immunitet.org, vitafon.ru, стенд).",
            "- **есть копии**: такая же картинка есть на 1-3 чужих сайтах и не крупнее нашей. Часто это сайты, которые перепечатали нашу статью. Кто был первым, по поиску не видно.",
            "- **неуникальная**: картинка есть на многих сайтах или у кого-то лежит крупнее нашей. Скорее всего, это фотобанк или чужой рисунок.",
            "- **не найдена**: поиск не дал ни одного совпадения.",
            "- Стоки и чужие картинки не скачивали. Замены только из картинок самого проекта.", ""]
    out += ["Осторожно с тем, что похоже на материалы самого производителя: termofon, demonstraciya-rabota-korset, gangrena, fedorov-kurtov-avtori, kurtov, faina, fedorov-v-a. "
            "Они есть на сайтах продавцов и на чужих страницах, но, возможно, это ваши фото. Без ответа клиента не менять.", "",
            "Главная: неуникальны две обложки, immunitet-man-n-boy (советский плакат) и immunitet-pinky (розовые перчатки со щетками). "
            "Те же обложки стоят в статьях vidy-zakalivanija и kak-ochistit-organizm, менять их нужно сразу везде.", ""]
    out += ["Не входят в проверку: логотипы, иконки, фото товаров, снимки отзывов, сканы документов.", ""]
    if REPL:
        out += ["## Уже заменено", "", "| Было | Стало | Где |", "|---|---|---|"]
        out += [f"| {a.split('Posts/')[-1]} | {b['new'].split('Posts/')[-1]} | {', '.join(b['pages'])} |" for a, b in REPL.items()]
        out.append("")
    for k, t, act in (("неуникальная", "Неуникальные: заменить", "нужна своя картинка: съемка, рисунок или купленная в фотобанке"),
                      ("есть копии", "Есть копии у 1-3 чужих сайтов", "уточнить у клиента, чья картинка; если наша, оставить")):
        sel = [r for r in rows if r[1] == k]
        out += [f"## {t} ({len(sel)})", "", "| Файл | Размер | Где стоит | Найдено | Пример | Что делать |", "|---|---|---|---|---|---|"]
        for o, _, hosts, ex in sel:
            pages = [("главная" if p == "/index" else p.split("/")[-1]) for p in o["pages"]]
            todo = "заменено" if o["file"] in REPL else act
            out.append(f"| {o['file'].replace('image/', '', 1)} | {o['w']}x{o['h']} | {', '.join(pages[:3])}{f' и еще {len(pages) - 3}' if len(pages) > 3 else ''} | "
                       f"{', '.join(hosts[:4])}{f' и еще {len(hosts) - 4}' if len(hosts) > 4 else ''} | {short(ex)} | {todo} |")
        out.append("")
    for k, t in (("не найдена", "Не найдены поиском"), ("не проверена", "Не проверены"), ("уникальная", "Уникальные: ничего не делать")):
        sel = [r for r in rows if r[1] == k]
        if sel:
            out += [f"## {t} ({len(sel)})", "", "| Файл | Где стоит |", "|---|---|"]
            out += [f"| {o['file'].replace('image/', '', 1)} | {', '.join('главная' if p == '/index' else p.split('/')[-1] for p in o['pages'][:3])} |" for o, *_ in sel]
            out.append("")
    (HERE / "uniqueness_audit.md").write_text("\n".join(out), encoding="utf8", newline="\n")
    print({k: n(k) for k in ("уникальная", "есть копии", "неуникальная", "не найдена", "не проверена")})


if __name__ == "__main__":
    main()
