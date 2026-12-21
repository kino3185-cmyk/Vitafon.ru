"""Карточки товаров в списках (разделы каталога, страницы производителя) выносит в общий шаблон.

Каждая карточка в main.html заменяется меткой {{card:N}}, а её данные уходят в
meta.json страницы ("cards": [...]). Собирает карточку шаблон www/templates/product/card.php,
тот же, что у блока "С этим товаром также смотрят" на странице товара.
"""
import json
from pathlib import Path
from bs4 import BeautifulSoup
from extract_products import card_of

# вид карточки: (css-селектор, шаблон, функция данных)


def article_card(a):
    """Карточка статьи в списках (imm-catalog__card)."""
    top = a.select_one(".imm-catalog__card-top")
    t = top.select_one("time") if top else None
    tag = top.select_one(".imm-catalog__card-tag") if top else None
    media = a.select_one(".imm-catalog__card-media")
    title = a.select_one(".imm-catalog__card-title")
    ex = a.select_one(".imm-catalog__card-excerpt")
    return {
        "href": a["href"], "section_id": a.get("data-section-id", ""),
        "date": t.get_text() if t else None, "datetime": t.get("datetime", "") if t else "",
        "tag": tag.get_text() if tag else None,
        "media": media.decode_contents() if media else None,
        "title": title.get_text() if title else "", "excerpt": ex.get_text() if ex else None,
    }


def outline_card(a):
    """Карточка статьи в блоке "Читайте также" (imm-outline-card)."""
    img = a.select_one("img")
    text = a.select_one(".imm-outline-card__text")
    return {
        "href": a["href"],
        "image": {k: img.get(k, "") for k in ("alt", "height", "src", "width")} if img else None,
        "title": a.select_one(".imm-outline-card__title").get_text(),
        "text": text.get_text() if text else None,
    }


KINDS = [
    (".product-thumb", "product/card", card_of),
    ("a.imm-catalog__card", "article/card", article_card),
    ("a.imm-outline-card", "article/related-card", outline_card),
]

PAGES = Path(__file__).resolve().parents[2] / "www/content/pages"


def main():
    pages = cards = missed = 0
    for meta_file in sorted(PAGES.rglob("meta*.json")):
        main_file = meta_file.with_name(meta_file.name.replace("meta", "main").replace(".json", ".html"))
        if not main_file.exists():
            continue
        html = main_file.read_text(encoding="utf-8")
        if not any(k in html for k in ('class="product-thumb"', 'class="imm-catalog__card"', 'class="imm-outline-card"')):
            continue
        meta = json.loads(meta_file.read_text(encoding="utf-8"))
        if meta["type"] == "home":  # на главной свои варианты карточек, она одна
            continue
        soup = BeautifulSoup(html, "lxml")
        meta.setdefault("cards", [])
        for selector, template, fn in KINDS:
            for el in soup.select(selector):
                src = str(el)
                if src not in html:
                    missed += 1
                    continue
                html = html.replace(src, "{{card:%d}}" % len(meta["cards"]), 1)
                data = fn(el)
                data["_tpl"] = template
                meta["cards"].append(data)
        main_file.write_text(html, encoding="utf-8")
        meta_file.write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
        pages += 1
        cards += len(meta["cards"])
    print("страниц:", pages, "карточек:", cards, "не найдено в разметке:", missed)


if __name__ == "__main__":
    main()
