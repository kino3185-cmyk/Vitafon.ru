"""
Таблица аудита фото товаров (ТЗ, п. 25) из замера стенда (audit_products.py) и отчёта
product_photos.py: товар, файл, размер файла, размер показа, что стало, резкость.

Запуск:  python -X utf8 tools/images/audit_table.py audit-до.json > tools/images/product_photos_audit.md
"""
import json, os, re, sys

HERE = os.path.dirname(__file__)
ROOT = os.path.join(HERE, '..', '..', 'www')
rows = json.load(open(sys.argv[1], encoding='utf8'))
rep = json.load(open(os.path.join(HERE, 'product_photos.json'), encoding='utf8'))
names = {}
for f in os.listdir(os.path.join(ROOT, 'content', 'products')):
    p = json.load(open(os.path.join(ROOT, 'content', 'products', f), encoding='utf8'))
    names[p['id']] = p['name']

# размер показа: самая большая рамка на 390 и на 1440
show = {}
for r in rows:
    if r['where'] not in ('main', 'thumb') or not r['nw']:
        continue
    key = re.sub(r'^.*?/image/', 'image/', r['src'])
    d = show.setdefault((key, r['vw']), [0, 0])
    d[0], d[1] = max(d[0], r.get('dw', r['w'])), max(d[1], r.get('dh', r['h']))
was_size = {re.sub(r'^.*?/image/', 'image/', r['src']): (r['nw'], r['nh']) for r in rows if r['nw']}

SOFT = 0.6  # реальной детали не больше 60 % от размера файла
print('# Фото товаров: аудит и замена (ТЗ, п. 25)\n')
print('Размер показа: в CSS-пикселях, для четкости на ретине файл нужен вдвое больше.')
print('Резкость: какая доля файла реально несет детали (1.0 резкий, 0.5 когда-то растянут вдвое).\n')
print('| Товар | Фото | Было: файл | Было px | Показ 390 | Показ 1440 | Стало px | Резкость | Нужен оригинал |')
print('|---|---|---|---|---|---|---|---|---|')
need = []
for r in rep:
    was = r['was']
    s390 = show.get((was, 390), ['', ''])
    s1440 = show.get((was, 1440), ['', ''])
    ws = was_size.get(was, ('', ''))
    what = 'главное' if r['kind'] == 'main' else f"галерея {r['n']}"
    bad = r['eff'] <= SOFT
    if bad:
        need.append((r['id'], what, r['source']))
    print(f"| {r['id']} {names[r['id']]} | {what} | {was.rsplit('/', 1)[-1]} | {ws[0]}x{ws[1]} "
          f"| {s390[0]}x{s390[1]} | {s1440[0]}x{s1440[1]} | {r['size'][0]}x{r['size'][1]} | {r['eff']} | {'да' if bad else ''} |")
print(f'\n## Запросить у клиента ({len(need)} фото)\n')
for i, what, src in need:
    print(f'- {i} {names[i]}: {what} ({src.rsplit("/", 1)[-1]})')
