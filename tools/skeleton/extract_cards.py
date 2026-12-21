"""Карточки товаров в списках (разделы каталога, страницы производителя) выносит в общий шаблон.

Каждая карточка в main.html заменяется меткой {{card:N}}, а её данные уходят в
meta.json страницы ("cards": [...]). Собирает карточку шаблон www/templates/product/card.php,
тот же, что у блока "С этим товаром также смотрят" на странице товара.
"""
import json
from pathlib import Path
from bs4 import BeautifulSoup
from extract_products import card_of

PAGES = Path(__file__).resolve().parents[2] / "www/content/pages"


def main():
    pages = cards = missed = 0
    for meta_file in sorted(PAGES.rglob("meta*.json")):
        main_file = meta_file.with_name(meta_file.name.replace("meta", "main").replace(".json", ".html"))
        if not main_file.exists():
            continue
        html = main_file.read_text(encoding="utf-8")
        if 'class="product-thumb"' not in html:
            continue
        soup = BeautifulSoup(html, "lxml")
        meta = json.loads(meta_file.read_text(encoding="utf-8"))
        meta["cards"] = []
        for thumb in soup.select(".product-thumb"):
            src = str(thumb)
            if html.count(src) < 1:
                missed += 1
                continue
            html = html.replace(src, "{{card:%d}}" % len(meta["cards"]), 1)
            meta["cards"].append(card_of(thumb))
        main_file.write_text(html, encoding="utf-8")
        meta_file.write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
        pages += 1
        cards += len(meta["cards"])
    print("страниц:", pages, "карточек:", cards, "не найдено в разметке:", missed)


if __name__ == "__main__":
    main()
