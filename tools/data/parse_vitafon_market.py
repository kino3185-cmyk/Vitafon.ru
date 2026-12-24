# -*- coding: utf-8 -*-
"""Разбирает страницы магазина производителя (скачаны fetch_vitafon_market.py)
в tools/data/vitafon_market.json: характеристики, комплект поставки, противопоказания.
Запуск: python -X utf8 tools/data/parse_vitafon_market.py <папка со страницами>"""
import json, os, re, sys
from bs4 import BeautifulSoup

HERE = os.path.dirname(os.path.abspath(__file__))
src = sys.argv[1]


def T(e):
    return re.sub(r'\s+', ' ', e.get_text(' ').replace('\xa0', ' ')).strip()


products, contra = {}, ''
for f in sorted(os.listdir(src), key=lambda x: int(x.split('.')[0])):
    if not f.endswith('.html'):
        continue
    pid = f[:-5]
    s = BeautifulSoup(open(os.path.join(src, f), encoding='utf-8').read(), 'lxml')
    if not s.select('.product-tabs-list a'):
        print(pid, 'страница без вкладок (404)')
        continue
    d = {'name': T(s.h1) if s.h1 else ''}
    e = s.find(id='features')
    feats = [[T(l.select_one('.label')), T(l.select_one('.value'))] for l in e.select('li')] if e else []
    if feats:
        d['features'] = feats
    e = s.find(id='structure')
    items = [T(l) for l in e.select('li')] if e else []
    if not items and e and T(e):
        items = [x.strip() for x in e.get_text('\n').replace('\xa0', ' ').split('\n') if x.strip()]
    if items:
        d['package'] = items
    e = s.find(id='contraIndTab')
    if e and T(e):
        d['contraindications'] = True
        if pid == '49':
            contra = str(e)
    products[pid] = d
json.dump({'source': 'https://www.vitafon-market.ru, 24.12.2026', 'contraindications': contra, 'products': products},
          open(os.path.join(HERE, 'vitafon_market.json'), 'w', encoding='utf-8', newline='\n'), ensure_ascii=False, indent=1)
print('товаров:', len(products))
