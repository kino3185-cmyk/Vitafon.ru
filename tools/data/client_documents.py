"""
Документы от клиента 24.12.2026 (папка Google Drive 1fhUI75KkJK_TqBVitM6u5VjlWs-3YrLa).

- ISO 9001 и ISO 13485: новые сертификаты до 28.02.2029, бланки SIQ и IQNET в одном PDF;
- регистрационные удостоверения в цвете (у Витафон-Т вторым листом приложение из прежнего скана);
- сертификаты "Сделано в России" СС.001815 и СС.001816 в хорошем качестве;
- письмо SIQ о переходном периоде MDR рядом с сертификатом MDD-009;
- регистрационные удостоверения Республики Беларусь на Витафон-5 и Витафон-Т.
Сняты с сайта: декларации ГОСТ Р на Витафон-2 и Витафон-5, патент 2229277, старые ISO.

Пишет www/download/documents/*.pdf, превью в www/image/dokumenty/, реестр
www/templates/product/documents.json, поле documents в content/products/N.json и страницу
content/pages/razreshitelnaya-dokumentatsiya/main.html. Повторный запуск безопасен.

Запуск из корня репозитория:
  python -I tools/data/client_documents.py <папка со скачанными файлами 00.jpg ... 24.jpg>
Номер файла: порядок в папке Drive по алфавиту.
"""
import glob, io, json, os, re, sys
import pymupdf
from PIL import Image

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'www'))
PDF = 'download/documents/'
IMG = 'image/dokumenty/'
A4 = (595.28, 841.89)

# имя PDF: (заголовок внутри файла, листы). Лист: файл клиента или (прежний pdf, номер страницы)
BUILD = {
    'iso-9001-2026': ('Сертификат ISO 9001:2015, ООО Витафон', ['00.jpg', '01.jpg']),
    'iso-13485-2026': ('Сертификат ISO 13485:2016, ООО Витафон', ['02.jpg', '03.jpg']),
    'ru-vitafon-cvetnoe': ('Регистрационное удостоверение ФСР 2010/07778, Витафон', ['20.jpg']),
    'ru-vitafon-t-cvetnoe': ('Регистрационное удостоверение РЗН 2013/453, Витафон-Т',
                             ['11.jpg', ('registracionnoe-udostoverenie-apparat-vitafon-t.pdf', 1)]),
    'ru-vitafon-ik-cvetnoe': ('Регистрационное удостоверение ФСР 2008/02611, Витафон-ИК', ['21.jpg']),
    'ru-vitafon-2-cvetnoe': ('Регистрационное удостоверение ФСР 2011/11092, Витафон-2', ['09.jpg']),
    'ru-vitafon-5-cvetnoe': ('Регистрационное удостоверение ФСР 2009/06506, Витафон-5', ['10.jpg']),
    'sertifikat-sdelano-v-rossii-vitafon-5': ('Сертификат соответствия СС.001815, Витафон-5', ['23.jpg']),
    'sertifikat-sdelano-v-rossii-vitafon-t': ('Сертификат соответствия СС.001816, Витафон-Т', ['24.jpg']),
    'pismo-siq-mdr-2024': ('Письмо SIQ 3054-2024/01 о переходном периоде MDR', ['04.pdf']),
    'ru-belarus-vitafon-5': ('Регистрационное удостоверение ИМ-7.101312/2403, Витафон-5', ['13.jpg', '14.jpg']),
    'ru-belarus-vitafon-t': ('Регистрационное удостоверение ИМ-7.105097/2202, Витафон-Т', ['15.png']),
}


def jpeg(path):
    """JPEG без пересжатия; крупнее 2 МП на 300 dpi и тяжелее 600 КБ (и PNG): 200 dpi, качество 80"""
    raw = open(path, 'rb').read()
    im = Image.open(io.BytesIO(raw))
    if path.endswith('.jpg') and len(raw) < 600_000:
        return raw, im.size
    im = im.convert('RGB')
    im = im.resize((1654, round(im.height * 1654 / im.width)), Image.LANCZOS)
    buf = io.BytesIO()
    im.save(buf, 'JPEG', quality=80, optimize=True)
    return buf.getvalue(), im.size


def build_pdf(src):
    for name, (title, sheets) in BUILD.items():
        doc = pymupdf.open()
        for s in sheets:
            if isinstance(s, tuple):
                doc.insert_pdf(pymupdf.open(os.path.join(ROOT, PDF, s[0])), from_page=s[1], to_page=s[1])
            elif s.endswith('.pdf'):
                doc.insert_pdf(pymupdf.open(os.path.join(src, s)))
            else:
                data, (w, h) = jpeg(os.path.join(src, s))
                page = doc.new_page(width=A4[0], height=A4[1])
                page.insert_image(page.rect, stream=data, keep_proportion=True)
        doc.set_metadata({'title': title})
        doc.save(os.path.join(ROOT, PDF, name + '.pdf'), garbage=3, deflate=True)
        # превью первой страницы для страницы документов
        pix = doc[0].get_pixmap(dpi=200)
        im = Image.frombytes('RGB', (pix.width, pix.height), pix.samples)
        big = im.resize((600, round(im.height * 600 / im.width)), Image.LANCZOS)
        big.save(os.path.join(ROOT, IMG, f'r-{name}.webp'), 'WEBP', quality=82, method=6)
        small = im.copy()
        small.thumbnail((144, 204), Image.LANCZOS)
        SIZES[name] = (big.size, small.size)
        if name in REGISTRY_FILES:
            small.save(os.path.join(ROOT, IMG, f'{name}.webp'), 'WEBP', quality=82, method=6)
        print(name, len(doc), 'л.', os.path.getsize(os.path.join(ROOT, PDF, name + '.pdf')) // 1024, 'КБ', big.size)


SIZES = {}
# ключ реестра: (имя PDF, название или None (прежнее), подпись или None)
REGISTRY = {
    'ru-vitafon-5': ('ru-vitafon-5-cvetnoe', None, None),
    'ru-vitafon-2': ('ru-vitafon-2-cvetnoe', None, None),
    'ru-vitafon-t': ('ru-vitafon-t-cvetnoe', None, None),
    'ru-vitafon-ik': ('ru-vitafon-ik-cvetnoe', None, None),
    'ru-vitafon': ('ru-vitafon-cvetnoe', None, None),
    'sdelano-v-rossii-vitafon-5': ('sertifikat-sdelano-v-rossii-vitafon-5', 'Сертификат соответствия «Сделано в России» на аппарат Витафон-5',
                                   '№ СС.001815, действует с 23.07.2025 по 22.07.2028, Российский экспортный центр'),
    'sdelano-v-rossii-vitafon-t': ('sertifikat-sdelano-v-rossii-vitafon-t', 'Сертификат соответствия «Сделано в России» на аппарат Витафон-Т',
                                   '№ СС.001816, действует с 23.07.2025 по 22.07.2028, Российский экспортный центр'),
    'iso-13485': ('iso-13485-2026', 'Сертификаты SIQ и IQNET: система качества медицинских изделий, ISO 13485:2016',
                  '№ M-020 и № SI-M-020 от 27.02.2026, действуют до 28.02.2029, на английском языке'),
    'iso-9001': ('iso-9001-2026', 'Сертификаты SIQ и IQNET: система менеджмента качества, ISO 9001:2015',
                 '№ Q-1188 и № SI-Q-1188 от 27.02.2026, действуют до 28.02.2029, на английском языке'),
}
REGISTRY_FILES = {v[0] for v in REGISTRY.values()}
RENAME = {'iso-13485-siq': 'iso-13485', 'iso-13485-iqnet': 'iso-13485', 'iso-9001-siq': 'iso-9001', 'iso-9001-iqnet': 'iso-9001'}
DROP = {'deklaraciya-vitafon-5', 'deklaraciya-vitafon-2'}


def registry():
    f = os.path.join(ROOT, 'templates/product/documents.json')
    old = json.load(open(f, encoding='utf8'))
    new = {}
    for key, d in old.items():
        if key in DROP:
            continue
        key = RENAME.get(key, key)
        if key in new:
            continue
        if key in REGISTRY:
            name, title, note = REGISTRY[key]
            w, h = SIZES[name][1]
            d = dict(title=title or d['title'], note=note or d['note'], pdf='{{B}}/' + PDF + name + '.pdf',
                     preview='{{B}}/' + IMG + name + '.webp', width=w, height=h)
        new[key] = d
    with open(f, 'w', encoding='utf8', newline='\n') as h:
        json.dump(new, h, ensure_ascii=False, indent=1)
    print('в реестре', len(old), '->', len(new))
    for pf in sorted(glob.glob(os.path.join(ROOT, 'content/products/*.json'))):
        raw = open(pf, encoding='utf8', newline='').read()
        p = json.loads(raw)
        docs = []
        for k in p.get('documents') or []:
            k = RENAME.get(k, k)
            if k not in DROP and k not in docs:
                docs.append(k)
        assert all(k in new for k in docs), pf
        if docs == (p.get('documents') or []):
            continue
        p['documents'] = docs
        out = json.dumps(p, ensure_ascii=False, indent=1)
        if '\r\n' in raw:
            out = out.replace('\n', '\r\n')
        open(pf, 'w', encoding='utf8', newline='').write(out)
        print(os.path.basename(pf), docs)


def card(name, title, meta, alt=None):
    (w, h), href = SIZES[name][0], '{{B}}/' + PDF + name + '.pdf'
    return (f'<li class="imm-doc-card">\n<a class="imm-doc-card__preview" href="{href}" target="_blank" rel="noopener">'
            f'<img alt="{alt or title}" height="{h}" loading="lazy" src="{{{{B}}}}/{IMG}r-{name}.webp" width="{w}"/></a>\n'
            f'<div class="imm-doc-card__body">\n<h3 class="imm-doc-card__title">{title}</h3>\n<p class="imm-doc-card__meta">{meta}</p>\n'
            f'<a class="imm-doc-card__open" href="{href}" target="_blank" rel="noopener">Открыть PDF</a>\n</div>\n</li>\n')


def page():
    f = os.path.join(ROOT, 'content/pages/razreshitelnaya-dokumentatsiya/main.html')
    raw = open(f, encoding='utf8', newline='').read()
    t = raw.replace('\r\n', '\n')
    if 'iso-9001-2026' in t:
        print('страница уже обновлена')
        return
    N = '№&nbsp;'

    def swap(mark, new, extra=''):
        """меняет карточку, в которой встречается mark; new=None: оставить как есть"""
        nonlocal t
        found = [m for m in re.finditer(r'<li class="imm-doc-card">.*?</li>\n', t, re.S) if mark in m[0]]
        assert len(found) == 1, (mark, len(found))
        m = found[0]
        t = t[:m.start()] + (m[0] if new is None else new) + extra + t[m.end():]

    swap('EC_Certificate_MDD-009_2020.pdf', None, card(
        'pismo-siq-mdr-2024', 'Письмо SIQ о переходном периоде для европейского сертификата MDD-009',
        N + '3054-2024/01 от 24.05.2024, на английском языке. Сертификат MDD-009 сохраняет силу на время перехода на регламент ЕС&nbsp;2017/745 (MDR), '
        'для аппаратов Витафон-Т, Витафон-2 и Витафон-5 до 31.12.2028.'))
    old = N + 'MDD-009, SIQ, срок действия до 27.05.2024'
    assert t.count(old) == 1
    t = t.replace(old, N + 'MDD-009, SIQ, срок на бланке до 27.05.2024, действует в переходный период MDR')
    swap('ISO-9001.jpg', card('iso-9001-2026', 'Сертификаты соответствия системы менеджмента качества ISO 9001:2015',
                              N + 'Q-1188 (SIQ) и ' + N + 'SI-Q-1188 (IQNET) от 27.02.2026, срок действия до 28.02.2029'))
    swap('ISO-13485.jpg', card('iso-13485-2026', 'Сертификаты качества производства медицинских изделий ISO 13485:2016',
                               N + 'M-020 (SIQ) и ' + N + 'SI-M-020 (IQNET) от 27.02.2026, срок действия до 28.02.2029'),
         card('sertifikat-sdelano-v-rossii-vitafon-5', 'Сертификат соответствия «Сделано в России» на аппарат «Витафон-5»',
              N + 'СС.001815, Российский экспортный центр, срок действия с 23.07.2025 по 22.07.2028')
         + card('sertifikat-sdelano-v-rossii-vitafon-t', 'Сертификат соответствия «Сделано в России» на аппарат «Витафон-Т»',
                N + 'СС.001816, Российский экспортный центр, срок действия с 23.07.2025 по 22.07.2028'))
    swap('patent_sistema_komfort.jpg', '')
    for tail in ('vitafon', 'vitafon-t', 'vitafon-ik', 'vitafon-2', 'vitafon-5'):
        for a, b in ((f'{PDF}registracionnoe-udostoverenie-apparat-{tail}.pdf', f'{PDF}ru-{tail}-cvetnoe.pdf'),
                     (f'{IMG}r-registracionnoe-udostoverenie-apparat-{tail}.webp" width="600"', f'{IMG}r-ru-{tail}-cvetnoe.webp" width="600"')):
            assert a in t, a
            t = t.replace(a, b)
        t = re.sub(rf'height="\d+"( loading="lazy" src="\{{\{{B\}}\}}/{IMG}r-ru-{tail}-cvetnoe\.webp")',
                   rf'height="{SIZES[f"ru-{tail}-cvetnoe"][0][1]}"\1', t)
    swap('ru-vitafon-5-cvetnoe.pdf', None,
         card('ru-belarus-vitafon-5', 'Регистрационное удостоверение Республики Беларусь на аппарат «Витафон-5»',
              N + 'ИМ-7.101312/2403 от 06.03.2024, Министерство здравоохранения Республики Беларусь, бессрочно')
         + card('ru-belarus-vitafon-t', 'Регистрационное удостоверение Республики Беларусь на аппарат «Витафон-Т»',
                N + 'ИМ-7.105097/2202 от 18.02.2022, Министерство здравоохранения Республики Беларусь, бессрочно'))
    open(f, 'w', encoding='utf8', newline='').write(t.replace('\n', '\r\n') if '\r\n' in raw else t)
    print('карточек на странице', t.count('<li class="imm-doc-card">'))


if __name__ == '__main__':
    sys.stdout.reconfigure(encoding='utf8')
    build_pdf(sys.argv[1])
    registry()
    page()
