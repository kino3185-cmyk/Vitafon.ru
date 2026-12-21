"""Разбирает страницы товаров в www/content/pages на данные товара.

Итог:
  www/content/products/<id>.json  — данные товара (название, цена, фото, характеристики,
                                     вкладки, описание, отзывы, похожие товары, карточка);
  meta.json страницы товара получает "product": <id>, "review_page": N, а main.html удаляется.
Середину страницы товара собирает шаблон www/templates/product/page.php.
"""
import json, re
from collections import defaultdict
from pathlib import Path
from bs4 import BeautifulSoup

WWW = Path(__file__).resolve().parents[2] / "www"
PAGES = WWW / "content/pages"
OUT = WWW / "content/products"


def inner(tag):
    return "".join(str(c) for c in tag.contents) if tag else ""


def text(tag):
    return tag.get_text(strip=True) if tag else ""


def card_of(item):
    """Карточка товара в блоке похожих / в каталоге."""
    a = item.select_one(".image a")
    img = item.select_one(".image img")
    p = item.select_one(".description > p")
    rating = item.select_one(".rating")
    price = item.select_one(".price-new") or item.select_one(".price")
    manuf = item.select_one(".imm-store-card__manufacturer")
    return {
        "href": a["href"],
        "name": img.get("alt", ""),
        "image": img["src"],
        "text": p.decode_contents() if p else "",
        "rating_html": str(rating) if rating else "",
        "price": text(price),
        "manufacturer_url": manuf["href"] if manuf else "",
    }


def parse(main_html):
    s = BeautifulSoup(main_html, "lxml")
    info = s.select_one("#product-info")
    g = info.select_one(".imm-product__gallery")
    main_link = g.select_one(".imm-product__gallery-main a")
    stars = info.select_one(".imm-product__stars")
    side = info.select_one(".imm-product__side-details")
    details = []
    for d in side.find_all("details", recursive=False):
        summary = d.find("summary")
        body = "".join(str(c) for c in d.contents if c is not summary)
        details.append({"title": text(summary), "open": d.has_attr("open"), "html": body.strip("\n")})
    reviews_list = info.select_one("#review")
    order = info.select_one("a.imm-product__order")
    eyebrow = info.select_one(".imm-product__eyebrow")
    price = info.select_one(".imm-product__price")
    tabs = [(t["data-imm-tab"], text(t)) for t in info.select(".imm-product__tabs .imm-product__tab")]
    modal = s.select_one("#product-order-modal")
    data = {
        "id": int(info.select_one('input[name="product_id"]')["value"]),
        "name": text(info.select_one(".imm-product__title")),
        "category": {"name": text(eyebrow), "href": eyebrow["href"]} if eyebrow else None,
        "rating_html": str(stars) if stars else "",
        "options_html": str(info.select_one(".imm-product__options") or ""),
        "market_reviews": str(info.select_one("section.imm-market-reviews") or ""),
        "reviews_link": text(info.select_one(".imm-product__reviews-link")),
        "price": text(price),
        "price_block": inner(info.select_one(".imm-product__price-block")).strip("\n"),
        "intro": inner(info.select_one(".imm-product__intro")),
        "gallery": {
            "main": {"href": main_link["href"], "src": main_link.img["src"], "title": main_link.get("title", "")},
            "thumbs": [{"href": a["href"], "src": a.img["src"]} for a in g.select(".imm-product__gallery-thumbs a")],
        },
        "order_url": order["href"] if order else "",
        "details": details,
        "tabs": tabs,
        "description": inner(info.select_one(".imm-product__description")),
        "reviews_html": inner(reviews_list),
        "related": [card_of(i) for i in info.select(".imm-product-related__item")],
        "related_title": text(info.select_one(".imm-product-related__title")),
        "modal_image": modal.select_one(".imm-product-order-dialog__image")["src"] if modal else "",
        "modal_price_html": str(modal.select_one(".imm-product-order-dialog__price")) if modal and modal.select_one(".imm-product-order-dialog__price") else "",
    }
    return data


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    by_id = defaultdict(list)
    for meta_file in sorted(PAGES.rglob("meta*.json")):
        meta = json.loads(meta_file.read_text(encoding="utf-8"))
        if meta["type"] != "product":
            continue
        main_file = meta_file.with_name(meta_file.name.replace("meta", "main").replace(".json", ".html"))
        data = parse(main_file.read_text(encoding="utf-8"))
        by_id[data["id"]].append((meta_file, main_file, meta, data))

    variants = 0
    for pid, pages in by_id.items():
        base = pages[0][3]
        product = dict(base)
        product["reviews_pages"] = {}
        for meta_file, main_file, meta, data in pages:
            m = re.search(r"\.page-(\d+)", meta_file.name)
            page_no = int(m.group(1)) if m else 0
            product["reviews_pages"][str(page_no)] = data["reviews_html"]
            # всё, кроме списка отзывов, у копий товара должно совпадать с первой
            diff = [k for k in data if k not in ("reviews_html",) and data[k] != base[k]]
            if diff:
                variants += 1
                meta["product_override"] = {k: data[k] for k in diff}
            meta["product"] = pid
            meta["review_page"] = page_no
            meta_file.write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
            main_file.unlink()
        del product["reviews_html"]
        (OUT / f"{pid}.json").write_text(json.dumps(product, ensure_ascii=False, indent=1), encoding="utf-8")
    print("товаров:", len(by_id), "страниц:", sum(len(v) for v in by_id.values()), "страниц с отличиями от основной:", variants)


if __name__ == "__main__":
    main()
