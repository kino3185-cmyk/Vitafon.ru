"""
Документы и статьи на странице товара (ТЗ, п. 26 и 77).

Сканы удостоверений, деклараций и сертификатов лежали в галерее вперемешку с фото.
Скрипт для каждого документа из DOCS:
  - собирает PDF из скана (www/download/dokumenty/<ключ>.pdf), если своего PDF нет;
  - делает превью первой страницы (www/image/dokumenty/<ключ>.webp);
  - пишет список в www/templates/product/documents.json (название, номер, файл).
В content/products/N.json убирает сканы из gallery.thumbs и пишет:
  documents: ключи документов, articles: карточки статей (как related у статей).

Пришел оригинал PDF: положить его вместо www/download/dokumenty/<ключ>.pdf и в DOCS
заменить scans на pdf, чтобы повторный запуск его не перезаписал.
Повторный запуск безопасен: сканы берутся из image/cache, а не из галереи.

Запуск из корня репозитория:
  python -X utf8 tools/data/product_documents.py [папка с PNG первых страниц готовых PDF]
Папка нужна, только чтобы заново сделать превью готовых инструкций (<имя pdf>-1.png).
"""
import glob, html, json, os, re, sys
from PIL import Image, ImageChops

ROOT = os.path.normpath(os.path.join(os.path.dirname(__file__), '..', '..', 'www'))
FULL = 'image/cache/catalog/product-market-full/'
DATA = 'image/cache/data/products/'
INSTR = 'download/instrukcii/'
PREVIEW = (144, 204)  # рамка 72x102 с запасом на ретину


def full(pid, n, ext='jpg'):
    return f'{FULL}{pid}/product-{pid}-{n:02d}-800x800.{ext}'


# title и note: по тому, что написано на самом документе. crop: какая треть или половина
# разворота идет в превью (титул инструкции на правой половине листа).
DOCS = {
    # удостоверения и сертификаты на аппараты. Файлы с полем img готовит client_documents.py
    # из сканов клиента от 24.12.2026; декларации ГОСТ Р на Витафон-2 и Витафон-5 сняты как просроченные
    'ru-vitafon-5': dict(title='Регистрационное удостоверение на аппарат Витафон-5', note='№ ФСР 2009/06506 от 30.12.2009, Росздравнадзор', pdf='download/documents/ru-vitafon-5-cvetnoe.pdf', img='image/dokumenty/ru-vitafon-5-cvetnoe.webp'),
    'ru-vitafon-2': dict(title='Регистрационное удостоверение на аппарат Витафон-2', note='№ ФСР 2011/11092 от 21.06.2011, Росздравнадзор', pdf='download/documents/ru-vitafon-2-cvetnoe.pdf', img='image/dokumenty/ru-vitafon-2-cvetnoe.webp'),
    'ru-vitafon-t': dict(title='Регистрационное удостоверение на аппарат Витафон-Т', note='№ РЗН 2013/453 от 10.07.2013, Росздравнадзор', pdf='download/documents/ru-vitafon-t-cvetnoe.pdf', img='image/dokumenty/ru-vitafon-t-cvetnoe.webp'),
    'ru-vitafon-ik': dict(title='Регистрационное удостоверение на аппарат Витафон-ИК', note='№ ФСР 2008/02611 от 30.04.2008, Росздравнадзор', pdf='download/documents/ru-vitafon-ik-cvetnoe.pdf', img='image/dokumenty/ru-vitafon-ik-cvetnoe.webp'),
    'ru-vitafon': dict(title='Регистрационное удостоверение на аппарат Витафон', note='№ ФСР 2010/07778 от 21.05.2010, Росздравнадзор', pdf='download/documents/ru-vitafon-cvetnoe.pdf', img='image/dokumenty/ru-vitafon-cvetnoe.webp'),
    'deklaraciya-es-vitafon-5': dict(title='Декларация соответствия ЕС на аппарат Витафон-5', note='EC Declaration of Conformity от 20.01.2025, на английском языке', scans=[full(102, 12)]),
    'deklaraciya-es-vitafon-2': dict(title='Декларация соответствия ЕС на аппарат Витафон-2', note='EC Declaration of Conformity от 20.01.2025, на английском языке', scans=[full(103, 13)]),
    'deklaraciya-es-vitafon-t': dict(title='Декларация соответствия ЕС на аппарат Витафон-Т', note='EC Declaration of Conformity от 20.01.2025, на английском языке', scans=[full(66, 10)]),
    'sdelano-v-rossii-vitafon-5': dict(title='Сертификат соответствия «Сделано в России» на аппарат Витафон-5', note='№ СС.001815, действует с 23.07.2025 по 22.07.2028, Российский экспортный центр', pdf='download/documents/sertifikat-sdelano-v-rossii-vitafon-5.pdf', img='image/dokumenty/sertifikat-sdelano-v-rossii-vitafon-5.webp'),
    'sdelano-v-rossii-vitafon-t': dict(title='Сертификат соответствия «Сделано в России» на аппарат Витафон-Т', note='№ СС.001816, действует с 23.07.2025 по 22.07.2028, Российский экспортный центр', pdf='download/documents/sertifikat-sdelano-v-rossii-vitafon-t.pdf', img='image/dokumenty/sertifikat-sdelano-v-rossii-vitafon-t.webp'),
    'svobodnaya-prodazha': dict(title='Сертификат свободной продажи на аппараты Витафон-Т и Витафон-5', note='№ REC 02/7930/2024 от 07.06.2024, Российский экспортный центр, на английском языке', scans=[full(101, 10)]),
    # система качества производителя
    'iso-13485': dict(title='Сертификаты SIQ и IQNET: система качества медицинских изделий, ISO 13485:2016', note='№ M-020 и № SI-M-020 от 27.02.2026, действуют до 28.02.2029, на английском языке', pdf='download/documents/iso-13485-2026.pdf', img='image/dokumenty/iso-13485-2026.webp'),
    'iso-9001': dict(title='Сертификаты SIQ и IQNET: система менеджмента качества, ISO 9001:2015', note='№ Q-1188 и № SI-Q-1188 от 27.02.2026, действуют до 28.02.2029, на английском языке', pdf='download/documents/iso-9001-2026.pdf', img='image/dokumenty/iso-9001-2026.webp'),
    # санитарные заключения
    'zaklyuchenie-manzhety': dict(title='Экспертное заключение на манжеты фиксирующие', note='№ 78.01.06.815.П.403 от 27.02.2013, Центр гигиены и эпидемиологии в Санкт-Петербурге',
                                  scans=[DATA + f'manzhety/ehkspertnoe_zaklyuchenie_manzhety_fiksiruyushhie_{n}_800x800.jpg'.replace('_800x800', '-800x800') for n in ('1_553x800px', '2_568x800px', '3_549x800px')]),
    'zaklyuchenie-dina-m': dict(title='Экспертное заключение на сиденья-накладки Дина-М01, Дина-М02, Дина-М04', note='№ 78.01.06.568.П.3161 от 18.12.2014, Центр гигиены и эпидемиологии в Санкт-Петербурге',
                                scans=[DATA + f'sidenie_dina/ehkspertnoe_zaklyuchenie_dina_{n}-800x800.jpg' for n in ('1_558x800px', '2_555x800px', '3_550x800px')]),
    'zaklyuchenie-dina-am': dict(title='Экспертное заключение на чехлы для автомобильных кресел Дина АМ', note='Декабрь 2014, Центр гигиены и эпидемиологии в Санкт-Петербурге', scans=[full(110, 4)], crop=(0, 1 / 3)),
    # инструкции: готовые PDF
    'rukovodstvo-korset': dict(title='Руководство по эксплуатации: виброакустический корсет', pdf=INSTR + 'korset.pdf'),
    'rukovodstvo-dina-m01': dict(title='Руководство по эксплуатации: сиденье-накладка Дина-М01', pdf=INSTR + 'Passport-Dina-M01.pdf'),
    'rukovodstvo-dina-m01-trenazher': dict(title='Руководство по эксплуатации: сиденье-тренажер Дина-М01', pdf=INSTR + 'instrukciya-sidenie-dina-m01.pdf', crop=(.5, 1)),
    'rukovodstvo-mnogofunkcionalnyj': dict(title='Руководство по эксплуатации: многофункциональный комплект манжет', pdf=INSTR + 'Komplekt-manzhet-mnogofunkcionalnyj-2020.pdf', crop=(.5, 1)),
    'rukovodstvo-ruki-nogi': dict(title='Руководство по эксплуатации: комплект манжет для рук и ног', pdf=INSTR + 'manzheta_dla_ruk_i_nog_instrukciya.pdf', crop=(.5, 1)),
    'rukovodstvo-poyasnaya': dict(title='Руководство по эксплуатации: манжета поясная', pdf=INSTR + 'manzheta_poiasnaia_instrukciya.pdf', crop=(.5, 1)),
    'rukovodstvo-urologicheskaya': dict(title='Руководство по эксплуатации: манжета комбинированная (урологическая)', pdf=INSTR + 'Manzheta-urologucheskaya-2020.pdf'),
    'rukovodstvo-plechevaya': dict(title='Руководство по эксплуатации: манжета плечевая', pdf=INSTR + 'manzheta-plechevaya.pdf'),
    'rukovodstvo-koleno': dict(title='Руководство по эксплуатации: манжета для коленного сустава', pdf=INSTR + 'manzheta-dlya-kolennogo-sustava.pdf'),
    'rukovodstvo-pozvonochnaya': dict(title='Руководство по эксплуатации: манжета позвоночная', pdf=INSTR + 'manzheta-pozvonochnaya.pdf'),
    'metodika-koleno': dict(title='Методика фонирования коленного сустава с комплектом Витафон-5', pdf=INSTR + 'metodica-vitafon-5-dlya-kolennogo-sustava.pdf'),
    'oblasti-vozdejstviya': dict(title='Области воздействия и места установки виброфонов', pdf=INSTR + 'oblasti_vozdeistviya.pdf'),
}

V5 = ['ru-vitafon-5', 'deklaraciya-es-vitafon-5', 'sdelano-v-rossii-vitafon-5', 'svobodnaya-prodazha']
V2 = ['ru-vitafon-2', 'deklaraciya-es-vitafon-2']
ISO = ['iso-13485', 'iso-9001']
AREAS = ['oblasti-vozdejstviya']
CUFF = ['zaklyuchenie-manzhety']

# товар: (номера сканов в галерее, документы). Номера проверены глазами по контактным листам.
PRODUCTS = {
    49: (range(9, 17), AREAS + V5 + ISO),
    65: (range(9, 15), AREAS + V2 + ISO),
    66: (range(9, 17), AREAS + ['ru-vitafon-t', 'deklaraciya-es-vitafon-t', 'sdelano-v-rossii-vitafon-t', 'svobodnaya-prodazha'] + ISO),
    67: (range(9, 14), AREAS + ['ru-vitafon-ik'] + ISO),
    68: (range(5, 10), AREAS + ['ru-vitafon'] + ISO),
    69: (range(8, 16), V5 + ISO),
    73: (range(2, 7), ['ru-vitafon-5'] + CUFF),
    75: ([4], ['rukovodstvo-ruki-nogi'] + CUFF),
    76: ([5], ['rukovodstvo-poyasnaya'] + CUFF),
    77: ([], ['rukovodstvo-urologicheskaya']),
    81: ([5], ['rukovodstvo-dina-m01-trenazher', 'zaklyuchenie-dina-m', 'zaklyuchenie-dina-am']),
    85: ([2, 3], ['ru-vitafon-2']),
    88: (range(3, 11), V5 + ISO),
    92: ([4], ['rukovodstvo-plechevaya'] + CUFF),
    97: ([3], ['rukovodstvo-koleno'] + CUFF),
    98: ([], ['rukovodstvo-pozvonochnaya']),
    100: ([2, 3, 4], ['zaklyuchenie-dina-m']),
    101: (range(7, 15), AREAS + V5 + ISO),
    102: (range(11, 17), AREAS + V5 + ISO),
    103: (range(12, 18), AREAS + V2 + ISO),
    104: (range(8, 16), AREAS + V5 + ISO),
    105: ([], ['rukovodstvo-korset']),
    106: (range(9, 17), ['rukovodstvo-korset'] + AREAS + V5 + ISO),
    107: (range(5, 11), AREAS + V2 + ISO),
    108: (range(13, 24), ['rukovodstvo-pozvonochnaya'] + AREAS + V5 + ISO + CUFF),
    110: ([4], ['rukovodstvo-dina-m01', 'zaklyuchenie-dina-m', 'zaklyuchenie-dina-am']),
    111: ([9], ['rukovodstvo-mnogofunkcionalnyj'] + CUFF),
    112: (range(10, 18), ['rukovodstvo-korset'] + AREAS + V5 + ISO),
    # 113-17 — страница 5 из "Методики фонирования коленного сустава"
    113: (range(17, 27), ['metodika-koleno', 'rukovodstvo-koleno', 'rukovodstvo-poyasnaya'] + AREAS + V5 + ISO + CUFF),
    115: ([2], CUFF),
    116: (range(9, 20), ['rukovodstvo-korset'] + V5 + ISO + CUFF),
    117: ([4], ['rukovodstvo-dina-m01-trenazher', 'zaklyuchenie-dina-m', 'zaklyuchenie-dina-am']),
}

L, N = '/lechenie-zabolevanij/', '/nauchnaya_osnova/'
CHOOSE, MANUAL, DEVICES = N + 'voprosi-vitafon', N + 'vitafon_instrukciya_po_primeneniyu', N + 'apparati_vitafon'
PLACES, ORPO, STUDIES = N + 'oblasti-vozdejstvija', N + 'kak-ochistit-organizm', N + 'issledovaniya-po-vibroakusticheskoj-terapii'
HERNIA, HERNIA_M = L + 'effektivnoe-lechenie-mezhpozvonochnoj-gryzhi', L + 'metodika-lecheniya-mezhpozvonochnoj-gryzhi-vitafonom'
BACK, BACK_M = L + 'chto-delat-pri-boli-v-spine-v-domashnih-usloviyah', L + 'metodika-lechenija-boli-v-spine-vitafonom'
OST, OST_HOME, OST_M = L + 'chto-delat-pri-osteohondroze-v-domashnih-usloviyah', L + 'lechenie-osteohondroza-v-domashnih-usloviyah', L + 'metodika-lecheniya-osteohondroza-vitafonom'
JOINT, JOINT_HOME, JOINT_M = L + 'ehffektivnoe-lechenie-artrita-artroza', L + 'artrit-artroz-chto-delat-v-domashnih-uslovijah', L + 'metodika-lecheniya-artrita-artroza-vitafonom'
PROSTATITIS, PROSTATITIS_M = L + 'chto-delat-pri-prostatite-v-domashnih-usloviyah', L + 'metodika-lecheniya-prostatita-vitafonom'
SORES_M = L + 'metodika-lecheniya-prolezhnej-vitafonom'

# Статьи по теме: в статье есть ссылка на товар, вставка "Аппарат по теме статьи" с ним
# или прямо описано то, для чего он нужен. Меньше трех таких статей: блока нет.
ARTICLES = {
    49: [BACK_M, HERNIA, JOINT, CHOOSE],
    65: [HERNIA_M, BACK, OST_HOME, L + 'metodika-lecheniya-hronicheskogo-gastrita-vitafonom'],
    66: [JOINT_M, L + 'metodika-lecheniya-gipertonii-vitafonom', L + 'lechenie-pyatochnoj-shpory-vitafonom', L + 'metodika-lecheniya-rinita-nasmorka-vitafonom'],
    67: [L + 'metodika-lecheniya-tonzillita-anginy-vitafonom', L + 'lechenie-gajmorita', L + 'ehffektivnye-sredstva-lecheniya-nasmorka-rinita', OST_M],
    68: [DEVICES, MANUAL, L + 'pyatochnaya-shpora-chto-ehto-prichiny-kak-lechit', L + 'kak-bystro-vylechit-nasmork-v-domashnih-usloviyah'],
    69: [ORPO, DEVICES, MANUAL, CHOOSE],
    70: [PLACES, MANUAL, DEVICES, CHOOSE],
    71: [PLACES, MANUAL, DEVICES, CHOOSE],
    72: [PLACES, MANUAL, DEVICES, CHOOSE],
    73: [HERNIA_M, HERNIA, BACK_M, BACK],
    75: [JOINT_M, JOINT, JOINT_HOME],
    76: [BACK_M, SORES_M, L + 'metodika-lecheniya-gajmorita-vitafon', L + 'metodika-lecheniya-rinita-nasmorka-vitafonom'],
    77: [L + 'metodika-lecheniya-adenomy-prostaty-dgpzh-vitafonom', PROSTATITIS_M, PROSTATITIS, L + 'ehffektivnoe-lechenie-adenomy-prostaty'],
    81: [BACK, HERNIA, OST, OST_HOME],
    82: [PLACES, MANUAL, DEVICES, CHOOSE],
    83: [PLACES, MANUAL, DEVICES, CHOOSE],
    84: [N + 'vitafon-fonirovanie', CHOOSE, DEVICES],
    85: [PLACES, CHOOSE, DEVICES],
    86: [SORES_M, PLACES, CHOOSE, DEVICES],
    87: [MANUAL, DEVICES, CHOOSE],
    88: [MANUAL, DEVICES, CHOOSE],
    89: [L + 'lechenie-i-profilaktika-prolezhnej', L + 'effektivnoe-sredstvo-ot-prolezhnej', L + 'kak-chem-lechit-prolezhni-u-lezhachih-bolnyh', CHOOSE],
    92: [JOINT_M, JOINT, JOINT_HOME],
    93: [STUDIES, N + 'immunitet2', L + 'gipertoniya-stadii-stepeni-risk-klassifikaciya', L + 'profilaktika-lechenie-gipertonii'],
    94: [STUDIES, N + 'lechebnaya-bezbelkovaya-dieta', ORPO, N + 'nejromyshechnaya-amortizaciya'],
    95: [STUDIES, L + 'gipertonicheskaya-bolezn-gipertoniya-chto-ehto-takoe-prichiny', L + 'gipertoniya-lechenie-narodnymi-sredstvami-v-domashnih-usloviyah', L + 'lechenie-i-profilaktika-prolezhnej'],
    97: [JOINT_M, JOINT, JOINT_HOME],
    98: [HERNIA_M, BACK_M, OST_M, L + 'metodika-lecheniya-gipertonii-vitafonom'],
    100: [BACK, HERNIA, OST, OST_HOME],
    101: [ORPO, CHOOSE, MANUAL, BACK_M],
    102: [OST, PROSTATITIS, PROSTATITIS_M, CHOOSE],
    103: [BACK, PROSTATITIS, L + 'chto-delat-pri-saharnom-diabete-v-domashnih-usloviyah', L + 'effektivnoe-sredstvo-ot-prolezhnej'],
    104: [ORPO, CHOOSE, MANUAL, BACK_M],
    105: [BACK, BACK_M, CHOOSE, MANUAL],
    106: [BACK, BACK_M, HERNIA, CHOOSE],
    107: [HERNIA_M, BACK, OST_HOME, L + 'metodika-lecheniya-hronicheskogo-gastrita-vitafonom'],
    108: [HERNIA, HERNIA_M, BACK, BACK_M],
    110: [BACK, HERNIA, OST, OST_HOME],
    111: [JOINT_M, BACK_M, JOINT],
    112: [BACK, BACK_M, HERNIA, CHOOSE],
    113: [JOINT_M, JOINT, JOINT_HOME],
    115: [JOINT_M, JOINT, JOINT_HOME],
    116: [BACK, BACK_M, CHOOSE, MANUAL],
    117: [BACK, HERNIA, OST, OST_HOME],
}


def trim(im):
    """убирает белые поля квадрата 800x800, в который вписан скан"""
    diff = ImageChops.difference(im, Image.new('RGB', im.size, 'white')).convert('L').point(lambda v: 255 if v > 24 else 0)
    return im.crop(diff.getbbox())


def preview(im, crop, path):
    if crop:
        im = im.crop((round(im.width * crop[0]), 0, round(im.width * crop[1]), im.height))
    im = im.convert('RGB')
    im.thumbnail(PREVIEW, Image.LANCZOS)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    im.save(path, 'WEBP', quality=82, method=6)
    return im.size


def build_docs(png_dir):
    out = {}
    for key, d in DOCS.items():
        img = d.get('img', f'image/dokumenty/{key}.webp')
        if 'scans' in d:
            pages = [trim(Image.open(os.path.join(ROOT, s)).convert('RGB')) for s in d['scans']]
            pdf = f'download/dokumenty/{key}.pdf'
            os.makedirs(os.path.join(ROOT, 'download/dokumenty'), exist_ok=True)
            # лист высотой с A4 (у разворота из трех страниц шириной 297 мм)
            dpi = max(max(p.size) for p in pages) / 11.69
            pages[0].save(os.path.join(ROOT, pdf), 'PDF', resolution=dpi, quality=92, save_all=True,
                          append_images=pages[1:], title=d['title'], author='', producer='', creator='')
            size = preview(pages[0].copy(), d.get('crop'), os.path.join(ROOT, img))
        else:
            pdf = d['pdf']
            png = png_dir and os.path.join(png_dir, os.path.splitext(os.path.basename(pdf))[0] + '-1.png')
            if png:
                size = preview(Image.open(png), d.get('crop'), os.path.join(ROOT, img))
            else:
                size = Image.open(os.path.join(ROOT, img)).size
        out[key] = dict(title=d['title'], note=d.get('note', ''), pdf='{{B}}/' + pdf, preview='{{B}}/' + img, width=size[0], height=size[1])
    with open(os.path.join(ROOT, 'templates/product/documents.json'), 'w', encoding='utf8', newline='\n') as f:
        json.dump(out, f, ensure_ascii=False, indent=1)
    print('документов', len(out))


def article_covers():
    """обложки статей из карточек разделов и "Читайте также": {адрес: файл без размера}"""
    covers = {}
    for f in glob.glob(os.path.join(ROOT, 'content/pages/**/meta*.json'), recursive=True):
        for c in json.load(open(f, encoding='utf8')).get('cards') or []:
            im = c.get('image') or c.get('media') or ''
            m = re.search(r'(\{\{B\}\}/image/cache/[^" ]+?)-\d+x\d+-cover\.webp', im.get('src', '') if isinstance(im, dict) else im)
            if m and 'href' in c:
                covers[c['href'].replace('{{B}}', '')] = m[1]
    return covers


def article_card(path, covers):
    main = open(os.path.join(ROOT, 'content/pages' + path, 'main.html'), encoding='utf8').read()
    title = re.search(r'<h1 data-audio-segment="article-title">(.*?)</h1>', main, re.S)[1]
    title = ' '.join(html.unescape(re.sub('<[^>]+>', '', title)).split())
    card = dict(href='{{B}}' + path, title=title, image=None)
    if path in covers:
        for s in ('480x360', '720x540', '360x220'):
            src = f'{covers[path]}-{s}-cover.webp'
            file = os.path.join(ROOT, src.replace('{{B}}/', ''))
            if os.path.exists(file):
                w, h = Image.open(file).size
                card['image'] = dict(src=src, width=w, height=h)
                break
    return card


def main():
    build_docs(sys.argv[1] if len(sys.argv) > 1 else None)
    covers = article_covers()
    moved = 0
    for f in sorted(glob.glob(os.path.join(ROOT, 'content/products/*.json'))):
        raw = open(f, encoding='utf8', newline='').read()
        p = json.loads(raw)
        nums, docs = PRODUCTS.get(p['id'], ([], []))
        drop = {f'-foto-{n}.webp' for n in nums}
        before = len(p['gallery']['thumbs'])
        p['gallery']['thumbs'] = [t for t in p['gallery']['thumbs'] if re.search(r'-foto-\d+\.webp$', t['href'])[0] not in drop]
        moved += before - len(p['gallery']['thumbs'])
        p['documents'] = list(docs)
        p['articles'] = [article_card(a, covers) for a in ARTICLES.get(p['id'], [])]
        no_cover = [a['href'] for a in p['articles'] if not a['image']]
        out = json.dumps(p, ensure_ascii=False, indent=1)
        if '\r\n' in raw:
            out = out.replace('\n', '\r\n')
        if out != raw:
            open(f, 'w', encoding='utf8', newline='').write(out)
        print(p['id'], p['name'][:44], '| фото', before, '->', len(p['gallery']['thumbs']), '| документов', len(docs), '| статей', len(p['articles']), no_cover or '')
    print('убрано сканов из галерей:', moved)


if __name__ == '__main__':
    main()
