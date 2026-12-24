# -*- coding: utf-8 -*-
"""Вкладки товара: Показания, Противопоказания, Характеристики, Комплектация, Руководства
(правки клиента от 24.12, пункты 7-11).

Берет описания и details товаров из коммита SRC (там они еще в старом виде), поэтому
повторный запуск безопасен. Данные магазина производителя лежат рядом, в vitafon_market.json
(собирает parse_vitafon_market.py), список руководств в product_manuals.json.

Пишет:
  www/content/product-tabs.json
  www/content/products/<id>.json, только поле description

Запуск из любого места: python -X utf8 tools/data/product_tabs.py [--dry]
"""
import json, os, re, subprocess, sys
from bs4 import BeautifulSoup, NavigableString, Tag, Comment

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, '..', '..'))
PROD = os.path.join(ROOT, 'www', 'content', 'products')
SRC = '08f7098'
# товары, которые клиент снял с сайта
SKIP = {'73', '85', '88', '93', '94', '95', '100', '116', '117'}
MALYSHEVA = '9189f582f064c114e55d35415fdcdb29'
CHOOSE = 'О том, как выбрать аппарат'

KEEP_ATTR = {'a': ('href', 'target', 'title', 'rel', 'id', 'name'), 'img': ('src', 'alt', 'title', 'width', 'height')}


# ---------- чистка разметки ----------

def squash(s):
    return re.sub(r'\s+', ' ', s.replace('\xa0', ' ').replace('\u200b', '').replace('\ufeff', ''))


def esc(s):
    return s.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')


def attrs(tag, extra=()):
    out = ''
    names = KEEP_ATTR.get(tag.name, ()) + tuple(extra)
    for n in names:
        v = tag.get(n)
        if v is None and n in ('width', 'height') and tag.name == 'img':
            m = re.search(r'(?:^|;)\s*%s:\s*(\d+)px' % n, tag.get('style', ''))
            v = m.group(1) if m else None
        if v is None:
            continue
        v = ' '.join(v) if isinstance(v, list) else v
        out += ' %s="%s"' % (n, v.replace('&', '&amp;').replace('"', '&quot;'))
    return out


def inline(node):
    """Строчное содержимое без стилей: strong, em, a, img, sup, sub, mark, кнопка звонка."""
    if isinstance(node, Comment):
        return ''
    if isinstance(node, NavigableString):
        return esc(squash(str(node)))
    n = node.name
    if n == 'style':
        return ''
    if n == 'img':
        return '<img%s/>' % attrs(node)
    if n == 'br':
        return ' '
    body = ''.join(inline(c) for c in node.children)
    if n == 'button':
        return '<button class="btn-callback mmr-callback-trigger" type="button">%s</button>' % body.strip()
    if n == 'mark':
        return '<mark class="imm-digits">%s</mark>' % body
    if n == 'a':
        if not body.strip():
            return body
        return '<a%s>%s</a>' % (attrs(node), body)
    tag = {'b': 'strong', 'strong': 'strong', 'i': 'em', 'em': 'em', 'sup': 'sup', 'sub': 'sub'}.get(n)
    if tag:
        if not body.strip():
            return body
        return '<%s>%s</%s>' % (tag, body, tag)
    return body


def tidy(s):
    s = re.sub(r'\s+', ' ', s)
    for _ in range(3):
        s = re.sub(r'<(strong|em)>(\s*)</\1>', r'\2', s)
        s = re.sub(r'<(strong|em|a[^>]*)>\s+', r' <\1>', s)
        s = re.sub(r'\s+</(strong|em|a)>', r'</\1> ', s)
        s = re.sub(r'</strong>(\s*)<strong>', r'\1', s)
        s = re.sub(r'<strong>((?:(?!</?strong>).)*)<strong>((?:(?!</?strong>).)*)</strong>', r'<strong>\1\2', s)
    s = re.sub(r'\s+', ' ', s)
    s = re.sub(r'\s+([,.;:!?)])', r'\1', s)
    s = re.sub(r'\(\s+', '(', s)
    return s.strip()


def text(html):
    return squash(BeautifulSoup(html, 'html.parser').get_text()).strip()


BLOCK = {'p', 'div', 'ul', 'ol', 'table', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'dl', 'section', 'blockquote'}


def blocks(html):
    """Плоский список блоков: ('h', html), ('p', html), ('ul'|'ol', [li]), ('video', html), ('table', rows)."""
    out = []

    def flush(buf):
        para(tidy(''.join(buf)))
        del buf[:]

    def para(s):
        m = re.fullmatch(r'(<img[^>]*/>)\s*(.+)', s)
        if m and text(m.group(2)):
            out.append(('p', m.group(1)))
            s = m.group(2)
        if text(s) or '<img' in s:
            out.append(('p', s))

    def walk(node):
        buf = []
        for c in node.children:
            if isinstance(c, Tag) and (c.name in BLOCK or c.name in ('style', 'iframe')):
                flush(buf)
                emit(c)
            elif isinstance(c, Tag) and c.name == 'br':
                flush(buf)
            else:
                buf.append(inline(c))
        flush(buf)

    def emit(c):
        n = c.name
        if n in ('style', 'hr'):
            return
        cls = c.get('class') or []
        if 'imm-info-callout' in cls and CHOOSE in c.get_text():
            return
        if n == 'iframe' or 'imm-video-embed' in cls:
            f = c if n == 'iframe' else c.find('iframe')
            if MALYSHEVA in f['src']:
                return
            out.append(('video', '<div class="imm-video-embed"><iframe allow="clipboard-write; autoplay" allowfullscreen="" '
                                 'loading="lazy" src="%s" title="%s"></iframe></div>' % (f['src'], f.get('title', ''))))
        elif n in ('ul', 'ol'):
            items = [tidy(inline(li)) for li in c.find_all('li', recursive=False)]
            out.append((n, [i for i in items if i]))
        elif n == 'table':
            table(c)
        elif n[0] == 'h' and n[1:].isdigit():
            s = re.sub(r'</?strong>', '', tidy(''.join(inline(x) for x in c.children)))
            if s:
                out.append((n, s))
        elif n == 'p' and not c.find(list(BLOCK)):
            para(tidy(''.join(inline(x) for x in c.children)))
        else:
            walk(c)

    def table(t):
        rows = [r.find_all(['td', 'th'], recursive=False) for r in t.find_all('tr')]
        head = [text(str(x)) for x in rows[0]]
        if head == ['Достоинства', 'Недостатки']:
            for title, cell in zip(head, rows[1]):
                out.append(('h3', title))
                n = len(out)
                walk(cell)
                if len(out) > n and out[n][0] == 'p' and len(out) == n + 1:
                    out[n] = ('ul', [out[n][1]])  # один пункт без списка
        elif t.find('img'):
            for col in zip(*rows):  # подпись и картинка под ней
                for cell in col:
                    s = tidy(inline(cell))
                    out.append(('p', s if '<img' in s else '<strong>%s</strong>' % text(s)))
        else:
            out.append(('table', [[re.sub(r'</?strong>', '', tidy(inline(x))) for x in r] for r in rows]))

    walk(BeautifulSoup(html, 'html.parser'))
    return out


def render(bl):
    out = []
    for i, (k, v) in enumerate(bl):
        if k in ('ul', 'ol'):
            out.append('<%s>\n%s\n</%s>' % (k, '\n'.join('<li>%s</li>' % x for x in v), k))
        elif k == 'video':
            out.append(v)
        elif k == 'table':
            head, rest = v[0], v[1:]
            out.append('<table>\n<thead><tr>%s</tr></thead>\n<tbody>\n%s\n</tbody>\n</table>' % (
                ''.join('<th>%s</th>' % x for x in head),
                '\n'.join('<tr>%s</tr>' % ''.join('<td>%s</td>' % x for x in r) for r in rest)))
        elif k[0] == 'h':
            out.append('<h3>%s</h3>' % v)
        else:
            m = re.fullmatch(r'<strong>([^<]*:)</strong>', v)
            if m and len(m.group(1)) <= 70 and i + 1 < len(bl) and bl[i + 1][0] in ('ul', 'ol', 'table'):
                out.append('<h3>%s</h3>' % m.group(1))
            else:
                out.append('<p>%s</p>' % v)
    return '\n'.join(out)


# ---------- описание, показания, противопоказания ----------

KEEP_UP = {'ОРВИ', 'ОРЗ', 'ОРПО', 'ДГПЖ', 'ИБС', 'В', 'С'}


def lower_caps(s):
    """ЗАБОЛЕВАНИЯ ГЛАЗ, в том числе: -> Заболевания глаз, в том числе:"""
    s = re.sub(r'(?<![А-Яа-яЁё])[А-ЯЁ]+(?![А-Яа-яЁё])', lambda m: m.group(0) if m.group(0) in KEEP_UP else m.group(0).lower(), s)
    return re.sub(r'^((?:<[^>]+>)*)([а-яё])', lambda m: m.group(1) + m.group(2).upper(), s)


# абзацы описания, которые перечисляют показания
IND_P = re.compile(r'предпочтителен для лечения таких заболеваний|эффективен для лечения|предпочтительным при лечении')
CON_P = re.compile(r'^(Список противопоказаний при использовании|В ряде случаев к противопоказаниям|В связи с чем, производитель не может|'
                   r'Если в области воздействия находятся органы, в которых выявлены камни|Более подробно о противопоказаниях)')


def split_description(bl):
    desc, ind, main, con, video = [], [], [], [], []
    i = 0
    while i < len(bl):
        k, v = bl[i]
        t = text(v) if isinstance(v, str) else ''
        if k == 'h3' and re.search(r'применяется:$', t):
            ind += [bl[i], bl[i + 1]]
            i += 2
            continue
        if k == 'h3' and t.startswith('Основные показания к применению'):
            main.append(('p', v))
            i += 1
            single = []
            while i < len(bl) and bl[i][0] in ('p', 'h5', 'ul'):
                k2, v2 = bl[i]
                if k2 == 'ul':
                    main.append(bl[i])
                elif text(v2).endswith('в том числе:'):
                    main.append(('h3', lower_caps(text(v2))))
                else:
                    single.append(lower_caps(v2))
                i += 1
            if single:
                main += [('h3', 'Другие показания:'), ('ul', single)]
            continue
        if k == 'h3' and t.startswith('Противопоказания к применению'):
            con += [bl[i], bl[i + 1]]
            i += 2
            continue
        if k == 'p' and CON_P.search(t):
            con.append(bl[i])
        elif k == 'p' and IND_P.search(t):
            ind.append(bl[i])
        elif k == 'h2' and 'интервью ведущих врачей' in t:
            video += [bl[i], bl[i + 1]]
            i += 1
        elif k == 'video':
            video.append(bl[i])
        elif k == 'h4' and t.endswith('действие.'):
            desc.append(('p', '<strong>%s</strong>' % v))  # это предложение, а не подзаголовок
        elif k == 'h4' and len(t) > 100:
            desc.append(('p', '<strong>%s</strong>' % v))
        else:
            desc.append(bl[i])
        i += 1
    return desc + video, ind + main, con


def plain(html):
    """Во вкладках только p, ul, ol, li, h3 и ссылки."""
    return re.sub(r'</?(?:strong|em)>', '', html)


# ---------- характеристики ----------

def dl_rows(html):
    s = BeautifulSoup(html, 'html.parser')
    return [[text(str(d.dt)), text(str(d.dd))] for d in s.select('dl div') if d.dt]


SIZE = ('Размеры аппарата', 'Размеры упаковки', 'Вес комплекта')
POWER = ('Потребляемая мощность', 'Напряжение питания', 'Автономное питание')

V5_ROWS = [
    ['Нижняя частота первого поддиапазона (Fн1)', '30±10 Гц'],
    ['Верхняя частота первого поддиапазона (Fв1)', '1000±200 Гц'],
    ['Нижняя частота второго поддиапазона (Fн2)', '240±80 Гц'],
    ['Верхняя частота второго поддиапазона (Fв2)', '8500±1500 Гц'],
    ['Амплитуда микровибрации на частоте Fн1, сдвоенный виброфон В1', '4±2 мкм'],
    ['Амплитуда микровибрации на частоте Fн1, сдвоенный виброфон В2', '10±2 мкм'],
]
V5_FM = ['0,25-0,33', '0,35-0,46', '0,52-0,69', '0,69-0,92', '1,04-1,38', '1,48-1,96', '2,17-2,88', '3,04-4,03', '4,35-5,75']


def v2_rows(kit):
    ir = ' (дополнительная комплектация)' if kit else ''
    return [
        ['Нижняя частота диапазона (Fн1)', '38±5 Гц'],
        ['Верхняя частота диапазона (Fв), не более', '20 000 Гц'],
        ['Период импульсной модуляции частоты в режимах 3 и 4', '0,8-1,2 с'],
        ['Максимальная амплитуда (Amax), одиночный виброфон', '16-28 мкм'],
        ['Максимальная амплитуда (Amax), сдвоенный виброфон', '10-22 мкм'],
        ['Максимальная амплитуда (Amax), виброфон типа «матрац»' + (' (расширенная комплектация)' if kit else ''), '2-6 мкм'],
        ['Минимальная амплитуда (Amin), не более', '0,2 Amax'],
        ['Мощность ИК-излучения минимальная, не более' + ir, '3,0 мВт'],
        ['Мощность ИК-излучения максимальная' + ir, '20,0-40,0 мВт'],
        ['Средняя длина волны ИК-излучения' + ir, '0,95 мкм'],
    ]


IK_ROWS = [
    ['Количество частотных поддиапазонов микровибрации', '2'],
    ['Нижняя частота 1-го поддиапазона', '30-60 Гц'],
    ['Верхняя частота 1-го поддиапазона', '1000-3000 Гц'],
    ['Нижняя частота 2-го поддиапазона', '200-800 Гц'],
    ['Верхняя частота 2-го поддиапазона', '8000-16000 Гц'],
    ['Амплитуда на нижней частоте, режим 4 (А4)', '14±4 мкм'],
    ['Амплитуда на нижней частоте, режим 3 (А3)', '(0,5-0,7) А4'],
    ['Амплитуда на нижней частоте, режим 2 (А2)', '(0,5-0,7) А3'],
    ['Амплитуда на нижней частоте, режим 1 (А1)', '(0,6-0,85) А2'],
    ['Мощность ИК-излучения минимальная, не более', '3,0 мВт'],
    ['Мощность ИК-излучения максимальная', '20,0-40,0 мВт'],
    ['Длина волны ИК-излучения', '0,95±0,04 мкм'],
]
VT_ROWS = [['Амплитуда микровибрации в режимах 1 и 3', '3,5 мкм'], ['Амплитуда микровибрации в режимах 2 и 4', '9,2 мкм']]


def extra_rows(pid, details):
    """Блок «Параметры» по строкам. Сверяется с исходным текстом, чтобы цифры не разошлись."""
    p = details.get('Параметры')
    if not p:
        return []
    src = text(re.sub(r'<style.*?</style>', '', p, flags=re.S))
    if 'Fн1) - 30±10' in src:
        assert all(x in src for x in V5_FM + ['1000±200', '240±80', '8500±1500', '4±2', '10±2'])
        return V5_ROWS + [['Частота модуляции, режим %d' % (i + 1), x + ' Гц'] for i, x in enumerate(V5_FM)]
    if 'виброфона одиночного' in src:
        assert all(x in src for x in ['38 ± 5', '20 000', '0,8 – 1,2', '16 – 28', '10 – 22', '2 – 6', '0,2 Amax', '3,0', '20,0 – 40,0', '0,95'])
        return v2_rows('дополнительная комплектация' in src)
    if '14±4' in src:
        assert all(x in src for x in ['30-60', '1000-3000', '200-800', '8000-16000', '(0,5-0,7) А4', '(0,5-0,7) А3', '(0,6-0,85) А2', '20,0-40,0', '0,95±0,04'])
        return IK_ROWS
    if 'В режиме 1: 3,5' in src:
        return VT_ROWS
    if 'min – 8 мкм' in src:  # корсет: то же, что в магазине производителя, кроме амплитуды
        return [['Амплитуда микровибрации, минимум', '8 мкм'], ['Амплитуда микровибрации, максимум', '12 мкм'],
                ['Автоматическое изменение частоты микровибрации', 'от 0,03 кГц до 8,5 кГц'],
                ['Длительность цикла изменения частоты', '60 сек.'], ['Частота модуляции амплитуды', '0,25-5,75 Гц']]
    raise SystemExit('неизвестные параметры у %s: %s' % (pid, src))


def value(v):
    v = v.replace('х', '×') if re.search(r'\dх\d', v) else v
    v = re.sub(r'(\d)\s*(кг|мм|мкм)\b', r'\1 \2', v)
    v = re.sub(r'^(\d)\.(\d+) кг$', r'\1,\2 кг', v)
    v = {'2600': '2,6 кг'}.get(v, v)  # товар 112: в магазине граммы без единицы
    v = re.sub(r'(\d) грамм$', r'\1 г', v)
    v = re.sub(r'(\d) -(\d)', r'\1-\2', v)
    v = re.sub(r'\b(сек|мин)\.?(?=$|\s|;)', r'\1.', v)
    v = re.sub(r'^(\d+ сек\. до )', r'от \1', v)
    return v[:1].upper() + v[1:] if v in ('нет', 'есть', 'да') else v


def spec(pid, details, market, fixes):
    main = dl_rows(details.get('Характеристики', ''))
    mk = {k: value(v) for k, v in market.get('features', [])}
    if 'Число виброфонов' in mk:
        main.insert(1 if main and main[0][0] == 'Количество режимов' else 0, ['Число виброфонов в комплекте', mk.pop('Число виброфонов')])
        # у отдельных виброфонов и матраца это одно и то же число
        a = [r for r in main if r[0] == 'Количество одновременно подключаемых виброфонов']
        if len(main) == 2 and a and a[0][1] == main[0][1]:
            main.remove(a[0])
            main[0][0] = 'Число виброфонов'
    for a, b in (('min', 'минимум'), ('max', 'максимум')):
        if 'Амплитуда микровибрации, ' + a in mk:
            mk = {k.replace('рации, ' + a, 'рации, ' + b): v for k, v in mk.items()}
    if 'Таймер' in mk:
        t = mk.pop('Таймер')
        t = t[:1].lower() + t[1:]
        for r in main:
            if r[0] == 'Наличие таймера':
                r[0], r[1] = 'Таймер', t if t != 'нет' else 'Нет'
    if 'Периодическое включение' in mk:
        main.append(['Периодическое включение', mk.pop('Периодическое включение')])
    size = [[k, mk.pop(k)] for k in SIZE if k in mk]
    power = [[k, mk.pop(k)] for k in POWER if k in mk]
    extra = extra_rows(pid, details)
    if any(k.startswith('Мощность ИК-излучения максимальная') for k, _ in extra):
        mk.pop('Мощность ИК излучения', None)
    if mk.get('Длительность цикла изменения частоты') == '60 сек.' and any('Fн1' in r[0] for r in extra):
        mk['Длительность цикла изменения частоты'] = '60±10 сек.'
    if any(k.startswith('Частота модуляции, режим') for k, _ in extra):
        mk.pop('Частота модуляции амплитуды', None)  # расписана по режимам
    wave = [[k, v] for k, v in mk.items()]
    wave += [r for r in extra if r[0] not in mk]
    groups = [('Основные параметры', main), ('Параметры воздействия', wave), ('Питание', power), ('Размеры и вес', size)]
    for title, rows in fixes.get('spec', {}).get(pid, []):
        for t, r in groups:
            if t == title:
                have = {k for k, _ in r}
                r[:0] = [x for x in rows if x[0] not in have]
    return [{'title': t, 'rows': r} for t, r in groups if r]


# ---------- сборка ----------

def git_json(pid):
    raw = subprocess.run(['git', '-C', ROOT, 'show', '%s:www/content/products/%s.json' % (SRC, pid)],
                         capture_output=True, check=True).stdout
    return json.loads(raw.decode('utf-8'))


def load(name, default=None):
    p = os.path.join(HERE, name)
    return json.load(open(p, encoding='utf-8')) if os.path.exists(p) else default


def package(pid, details, market, fixes):
    """Комплектация с сайта; нет её - из руководства клиента, потом из магазина."""
    bl = blocks(details.get('Комплектация', ''))
    if not bl:
        items = fixes.get('package', {}).get(pid) or market.get('package') or []
        bl = [('ul', items)] if items else []
    return render(bl) if bl else ''


# старые руководства в описаниях меняем на свежие из папки клиента
NEW_PDF = {
    'korset.pdf': 'vibroakusticheskij-korset.pdf',
    'Komplekt-manzhet-mnogofunkcionalnyj-2020.pdf': 'komplekt-manzhet-mnogofunkcionalnyj.pdf',
    'Manzheta-urologucheskaya-2020.pdf': 'manzheta-urologicheskaya.pdf',
    'manzheta-dlya-kolennogo-sustava.pdf': 'manzheta-dlya-kolennogo-sustava.pdf',
    'manzheta-plechevaya.pdf': 'manzheta-plechevaya.pdf',
    'manzheta-pozvonochnaya.pdf': 'manzheta-pozvonochnaya.pdf',
    'manzheta_dla_ruk_i_nog_instrukciya.pdf': 'komplekt-manzhet-dlya-ruk-i-nog.pdf',
    'manzheta_poiasnaia_instrukciya.pdf': 'manzheta-poyasnaya.pdf',
}


def new_pdf(html):
    return re.sub(r'\{\{B\}\}/download/instrukcii/([^"]+)',
                  lambda m: '{{B}}/download/rukovodstva/' + NEW_PDF[m.group(1)] if m.group(1) in NEW_PDF else m.group(0), html)


def main():
    dry = '--dry' in sys.argv
    market = load('vitafon_market.json', {})
    manuals = load('product_manuals.json', {})
    fixes = load('product_tabs_fixes.json', {})
    con_html = render(blocks(market['contraindications']))
    con_html += '\n<p>Более подробно о противопоказаниях можно узнать <a href="{{B}}/nauchnaya_osnova/pribor-vitafon-protivopokazaniya" target="_blank">здесь</a>.</p>'
    tabs = {}
    for f in sorted(os.listdir(PROD), key=lambda x: int(x[:-5])):
        pid = f[:-5]
        if pid in SKIP:
            continue
        src = git_json(pid)
        details = {d['title']: d['html'] for d in src['details']}
        mk = market['products'].get(pid, {})
        desc, ind, con = split_description(blocks(src['description']))
        t = {}
        if ind:
            t['indications'] = plain(render(ind))
        if con or mk.get('contraindications'):
            t['contraindications'] = plain(con_html)
        sp = spec(pid, details, mk, fixes)
        if sp:
            t['spec'] = sp
        pk = package(pid, details, mk, fixes)
        if pk:
            t['package'] = plain(pk)
        ms = []
        for key in manuals.get('products', {}).get(pid, []):
            m = manuals['files'][key]
            path = os.path.join(ROOT, 'www', *m['pdf'].split('/'))
            ms.append({'title': m['title'], 'pdf': '{{B}}/' + m['pdf'], 'size': os.path.getsize(path)})
        if ms:
            t['manuals'] = ms
        tabs[pid] = t
        if not dry:
            p = os.path.join(PROD, f)
            raw = open(p, encoding='utf-8', newline='').read()
            cur = json.loads(raw)
            cur['description'] = new_pdf(render(desc))
            nl = '\r\n' if '\r\n' in raw else '\n'
            new = json.dumps(cur, ensure_ascii=False, indent=1).replace('\n', nl)
            new += raw[len(raw.rstrip()):]
            if new != raw:
                open(p, 'w', encoding='utf-8', newline='').write(new)
        else:
            os.makedirs(sys.argv[-1], exist_ok=True)
            open(os.path.join(sys.argv[-1], pid + '.html'), 'w', encoding='utf-8').write(
                '<!-- %s -->\n%s\n\n=== TABS\n%s' % (src['name'], new_pdf(render(desc)), '\n'.join(
                    '--- %s\n%s' % (k, v if isinstance(v, str) else json.dumps(v, ensure_ascii=False, indent=0)) for k, v in t.items())))
    dst = os.path.join(ROOT, 'www', 'content', 'product-tabs.json') if not dry else os.path.join(sys.argv[-1], 'tabs.json')
    with open(dst, 'w', encoding='utf-8', newline='\n') as fh:
        fh.write(json.dumps(tabs, ensure_ascii=False, indent=1) + '\n')
    print('товаров:', len(tabs))


if __name__ == '__main__':
    main()
