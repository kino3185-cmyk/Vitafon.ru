# -*- coding: utf-8 -*-
"""Скачивает страницы товаров с vitafon-market.ru (адрес из order_url) во временную папку.
Запуск: python tools/data/fetch_vitafon_market.py <папка>"""
import json, os, subprocess, sys
ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'www', 'content', 'products')
SKIP = {'116', '88', '85', '73', '117', '100', '93', '94', '95'}  # сняты с сайта клиентом
# order_url этих товаров на магазине отвечает 404, страницы переехали
D = 'https://www.vitafon-market.ru/catalog/dopolnitelnaya_komplektatsiya/'
V5 = D + 'dopolnitelnaya_komplektatsiya_k_apparatu_vitafon_5/'
MOVED = {
    '70': V5 + 'vibrofony_v3/', '71': V5 + 'vibrofony_v2/', '72': V5 + 'vibrofony_v1/',
    '82': V5 + 'vibrofony_v1_v1/', '83': V5 + 'vibrofony_v2_v2/',
    '84': D + 'termofon_ik_odinochnyy_dlya_apparata_vitafon_2/',
    '86': D + 'vibrofon_sdvoennyy_k_apparatu_vitafon_2/',
    '87': D + 'razvetvitel_vibrofonov_dlya_apparata_vitafon_5/',
    '89': D + 'vibrofon_tipa_matrats_dlya_apparata_vitafon_2/',
    '90': D + 'blok_pitaniya_dlya_apparata_vitafon_5/', '91': D + 'blok_pitaniya_dlya_apparata_vitafon_t/',
}
out = sys.argv[1]
for f in sorted(os.listdir(ROOT), key=lambda x: int(x[:-5])):
    pid = f[:-5]
    dst = os.path.join(out, pid + '.html')
    if pid in SKIP or os.path.exists(dst):
        continue
    url = MOVED.get(pid) or json.load(open(os.path.join(ROOT, f), encoding='utf-8'))['order_url']
    for _ in range(4):
        r = subprocess.run(['curl', '-sS', '-L', '--compressed', '-m', '90', '-A', 'Mozilla/5.0', '-o', dst + '.part',
                            '-w', '%{http_code} %{size_download} %{url_effective}', url], capture_output=True, text=True)
        print(pid, r.returncode, r.stdout, r.stderr.strip(), flush=True)
        if r.returncode == 0:
            os.replace(dst + '.part', dst)
            break
