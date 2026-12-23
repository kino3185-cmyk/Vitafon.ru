"""
Фото товаров в хорошем разрешении (ТЗ, п. 25).

Было: главное фото товара 500x500 показывалось на компьютере в рамке 650x650 (растянуто
в 1,3 раза, мыло), превью 74x74 в рамке 48 px (мягко на ретине), карточки каталога
250x250 в рамке до 306 px на телефоне. Оригиналов OpenCart (image/catalog/...) нет ни
в проекте, ни на сервере: самые крупные версии снимков, что есть, это кэш 800x800
(у пяти товаров 900x900). Из них и делаем новые файлы.

Для каждого товара в www/image/tovary/<товар>/:
  <товар>.webp            главное фото, полный размер (800 или 900): страница и увеличение
  <товар>-500.webp        главное фото 500: окно заказа, корзина, карточка на ретине
  <товар>-250.webp        главное фото 250: карточка каталога
  <товар>-foto-N.webp     фото галереи, полный размер (по нажатию)
  <товар>-foto-N-120.webp превью галереи (рамка 48 px, с запасом на ретину)

Квадрат с полями не обрезаем: на странице товар остаётся того же размера, что и был,
только резче. Пропорции сохраняются (уменьшение только пропорциональное).

Пишет: content/products/N.json (gallery, modal_image), content/product-photos.json
(старая картинка карточки -> новые 250/500 для product/card.php) и отчёт
tools/images/product_photos.json (источник, размеры, оценка реальной резкости).

Запуск из корня репозитория:  python -X utf8 tools/images/product_photos.py
"""
import glob, json, os, re
import numpy as np
from PIL import Image

ROOT = os.path.join(os.path.dirname(__file__), '..', '..', 'www')
OUT_DIR = 'image/tovary'
THUMB = 120
Q_PHOTO, Q_CUTOUT = 82, 85   # фото с фоном / вырезанный товар на прозрачном


def slug(s):
    return re.sub(r'[^a-z0-9]+', '-', s.lower()).strip('-')


def rel(href):
    return href.replace('{{B}}/', '')


def variants(path):
    """все версии того же снимка в кэше OpenCart рядом: X-74x74.webp, X-800x800.png и т. д."""
    d, fn = path.rsplit('/', 1)
    stem = re.sub(r'-\d+x\d+$', '', os.path.splitext(fn)[0])
    keys = {stem, slug(stem)}
    out = []
    for f in glob.glob(os.path.join(ROOT, d, '*')):
        b = os.path.splitext(os.path.basename(f))[0]
        m = re.fullmatch(r'(.+)-(\d+)x(\d+)', b)
        if m and (m.group(1) in keys or slug(m.group(1)) in keys):
            out.append(f)
    # то же имя в папке со слагом (deformed_memory2 -> deformed-memory2)
    return out


def best_source(item):
    cands = variants(rel(item['href'])) + variants(rel(item['src']))
    best = None
    for f in set(cands):
        try:
            w, h = Image.open(f).size
        except Exception:
            continue
        score = (w * h, f.lower().endswith('.png'))  # при равном размере — png, он без потерь
        if best is None or score > best[0]:
            best = (score, f)
    return best[1]


def load(f):
    im = Image.open(f)
    im.load()
    if im.mode in ('P', 'LA', 'L'):
        im = im.convert('RGBA' if ('transparency' in im.info or im.mode == 'LA') else 'RGB')
    elif im.mode not in ('RGB', 'RGBA'):
        im = im.convert('RGB')
    if im.mode == 'RGBA' and im.getextrema()[3][0] == 255:
        im = im.convert('RGB')
    return im


def effective(im):
    """насколько снимок реально резкий: доля размера, до которой его можно уменьшить
    без заметной потери (1.0 — резкий, 0.5 — когда-то растянут вдвое из маленького)"""
    bg = Image.new('RGB', im.size, (255, 255, 255))
    if im.mode == 'RGBA':
        bg.paste(im, mask=im.split()[3])
    else:
        bg = im
    a = np.asarray(bg).astype(np.int16)
    mask = ~((a > 245).all(-1))
    ys, xs = np.where(mask)
    if len(xs):
        bg = bg.crop((xs.min(), ys.min(), xs.max() + 1, ys.max() + 1))
    a = np.asarray(bg).astype(np.float64)
    w, h = bg.size
    for s in (0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9):
        back = bg.resize((max(1, round(w * s)), max(1, round(h * s))), Image.LANCZOS).resize((w, h), Image.LANCZOS)
        mse = ((a - np.asarray(back).astype(np.float64)) ** 2).mean()
        if mse == 0 or 10 * np.log10(255 ** 2 / mse) >= 38:
            return s
    return 1.0


def save(im, size, path):
    full = os.path.join(ROOT, path)
    os.makedirs(os.path.dirname(full), exist_ok=True)
    if size and im.width > size:
        im = im.resize((size, round(im.height * size / im.width)), Image.LANCZOS)
    if im.mode == 'RGBA':
        # прозрачность сжимается отдельно: края на сером фоне карточки не меняются, файл в 1,5 раза легче
        im.save(full, 'WEBP', quality=Q_CUTOUT, alpha_quality=70, method=6)
    else:
        im.save(full, 'WEBP', quality=Q_PHOTO, method=6)
    return im.width, im.height


def main():
    urls = json.load(open(os.path.join(ROOT, 'content', 'product-urls.json'), encoding='utf8'))
    cards, report = {}, []
    # повторный запуск: товары уже смотрят на новые файлы, источник берём из прошлого отчёта
    rep_file = os.path.join(os.path.dirname(__file__), 'product_photos.json')
    prev = {}
    if os.path.exists(rep_file):
        for r in json.load(open(rep_file, encoding='utf8')):
            prev[(r['id'], r['kind'], r.get('n'), 'was')] = r['was']
            prev[(r['id'], r['kind'], r.get('n'))] = os.path.join(ROOT, r['source'])
    for pid, url in urls.items():
        pf = os.path.join(ROOT, 'content', 'products', pid + '.json')
        raw = open(pf, encoding='utf8', newline='').read()
        p = json.loads(raw)
        name = slug(url.rsplit('/', 1)[1])
        base = f'{OUT_DIR}/{name}/{name}'
        g = p['gallery']

        again = g['main']['src'].startswith('{{B}}/' + OUT_DIR + '/')
        src = prev[(int(pid), 'main', None)] if again else best_source(g['main'])
        im = load(src)
        w, h = save(im, None, base + '.webp')
        save(im, 500, base + '-500.webp')
        save(im, 250, base + '-250.webp')
        report.append(dict(id=int(pid), kind='main', source=os.path.relpath(src, ROOT).replace('\\', '/'),
                           was=prev[(int(pid), 'main', None, 'was')] if again else rel(g['main']['src']),
                           size=[w, h], eff=effective(im)))
        old_main = report[-1]['was']
        g['main']['href'] = '{{B}}/' + base + '.webp'
        g['main']['src'] = '{{B}}/' + base + '.webp'
        g['main']['width'], g['main']['height'] = w, h
        p['modal_image'] = '{{B}}/' + base + '-500.webp'
        # старая картинка карточки этого товара (каталог, "Дополнения", статьи) -> новые
        for v in variants(old_main):
            r = os.path.relpath(v, ROOT).replace('\\', '/')
            cards[r] = [base + '-250.webp', base + '-500.webp']  # в карточках бывает и 250, и 900

        for n, t in enumerate(g['thumbs'], 1):
            if again:  # документы ушли из галереи (п. 26), номера идут с пропусками: берём номер из имени
                n = int(re.search(r'-foto-(\d+)\.webp$', t['href'])[1])
            src = prev[(int(pid), 'thumb', n)] if again else best_source(t)
            im = load(src)
            fw, fh = save(im, None, f'{base}-foto-{n}.webp')
            tw, th = save(im, THUMB, f'{base}-foto-{n}-{THUMB}.webp')
            report.append(dict(id=int(pid), kind='thumb', n=n, source=os.path.relpath(src, ROOT).replace('\\', '/'),
                               was=prev[(int(pid), 'thumb', n, 'was')] if again else rel(t['src']),
                               size=[fw, fh], eff=effective(im)))
            t['href'] = '{{B}}/' + f'{base}-foto-{n}.webp'
            t['src'] = '{{B}}/' + f'{base}-foto-{n}-{THUMB}.webp'
            t['width'], t['height'] = tw, th
        out = json.dumps(p, ensure_ascii=False, indent=1)
        if '\r\n' in raw:  # пара файлов с переводами строк Windows: оставляем как были
            out = out.replace('\n', '\r\n')
        open(pf, 'w', encoding='utf8', newline='').write(out)
        print(pid, name, len(g['thumbs']), flush=True)

    json.dump(cards, open(os.path.join(ROOT, 'content', 'product-photos.json'), 'w', encoding='utf8', newline='\n'),
              ensure_ascii=False, indent=1)
    json.dump(report, open(os.path.join(os.path.dirname(__file__), 'product_photos.json'), 'w', encoding='utf8', newline='\n'),
              ensure_ascii=False, indent=1)
    print('cards', len(cards), 'photos', len(report))


if __name__ == '__main__':
    main()
