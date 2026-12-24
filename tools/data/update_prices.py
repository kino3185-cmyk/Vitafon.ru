"""Обновляет цены товаров везде, где они стоят на сайте: карточка товара, каталог,
"С этим товаром смотрят", главная, тест подбора, блоки аппаратов в статьях.

Запуск: python tools/data/update_prices.py tools/data/prices.json
prices.json: {"66": 8700, ...}, ключ это номер товара (content/products/<номер>.json).
Фразы внутри текста статей ("Стоимость аппарата Витафон-Т - 8 700 руб.") печатаются списком,
их правят руками.
"""
import glob, json, re, sys, os
W = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'www', 'content')


def load(path):
    return open(path, encoding='utf8', newline='').read()


def money(v):
    return f'{v:,}'.replace(',', ' ')


def main(prices):
    urls = json.load(open('product-urls.json', encoding='utf8'))
    ids = {u.replace('_', '-').lower(): i for i, u in urls.items()}
    for f in glob.glob('pages/tovary_zdorovia/**/meta.json', recursive=True):
        m = json.load(open(f, encoding='utf8'))
        if m.get('product'):
            ids['/' + os.path.dirname(f).replace('\\', '/')[6:].replace('_', '-').lower()] = str(m['product'])
    pid = lambda href: ids.get(href.replace('{{B}}', '').split('?')[0].rstrip('/').replace('_', '-').lower())
    num = r'\d[\d\s\u00a0\u202f]*(?=\s*₽)'
    stat = {'товары': 0, 'карточки': 0, 'разметка': 0}
    for f in glob.glob('products/*.json') + glob.glob('pages/**/meta*.json', recursive=True):
        raw = load(f)
        d = json.loads(raw)
        before = json.dumps(d, ensure_ascii=False)
        if f.startswith('products'):
            p = prices.get(str(d['id']))
            if p:
                for k in ('price', 'price_block', 'modal_price_html'):
                    t, n = re.subn(num, money(p), d[k])
                    assert n == 1, (f, k)
                    stat['товары'] += t != d[k]
                    d[k] = t
        for c in d.get('related', []) + d.get('cards', []):
            p = prices.get(pid(c.get('href', '')) or '')
            if p and c.get('price'):
                t = re.sub(num, money(p), c['price'])
                stat['карточки'] += t != c['price']
                c['price'] = t
        if json.dumps(d, ensure_ascii=False) != before:
            open(f, 'w', encoding='utf8', newline='').write(json.dumps(d, ensure_ascii=False, indent=1) + ('\n' if raw.endswith('\n') else ''))
    skipped = []
    for f in glob.glob('pages/**/main*.html', recursive=True):
        s = load(f)

        def card(m):
            i = pid(re.search(r'href="([^"]*)"', m.group(0)).group(1))
            if i not in prices:
                skipped.append((f, m.group(0)[:120]))
                return m.group(0)
            t = re.sub(num, money(prices[i]), m.group(0))
            stat['разметка'] += t != m.group(0)
            return t
        t = re.sub(r'<a\b[^>]*href="[^"]*tovary[^"]*"[^>]*>(?:(?!</a>).)*?__price">(?:(?!</a>).)*?</a>', card, s, flags=re.S)
        if t != s:
            open(f, 'w', encoding='utf8', newline='').write(t)
    print(stat, 'без номера товара:', skipped[:5], len(skipped))


if __name__ == '__main__':
    data = {k: int(v) for k, v in json.load(open(sys.argv[1], encoding='utf8')).items()}
    os.chdir(W)
    main(data)
