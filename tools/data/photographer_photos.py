"""
Фото товаров из съемки фотографа клиента (https://solovev.wfolio.pro/disk/vitafon, 24.12.2026).

Меняет мягкие снимки из списка "Запросить у клиента" (tools/images/product_photos_audit.md)
на те же самые кадры из съемки: комплектация на фото не меняется, растет только четкость.
Номер кадра = "Витафон N.jpg" на диске фотографа.

Имена файлов в www/image/tovary/ прежние, размер 900x900:
  <товар>-foto-N.webp и -foto-N-120.webp     галерея
  <товар>.webp, -500.webp, -250.webp         главное фото (вырезка на прозрачном)
В content/products/N.json меняется только gallery.main.width/height.

После повторного запуска tools/images/product_photos.py (он берет старый кэш) этот скрипт
нужно запустить снова.

Запуск из корня репозитория:
  python -I tools/data/photographer_photos.py <папка с кадрами N.jpg> <папка с вырезками ID.png> [check]
check: ничего не пишет, только сверяет каждый кадр с тем, что стоит на сайте.
"""
import json, os, re, sys
import numpy as np
from PIL import Image

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'www'))
SIZE = 900
# товар: {номер фото галереи: кадр}
GALLERY = {
    49: {2: 39, 3: 87, 5: 44},
    65: {2: 32, 3: 33, 4: 90, 5: 34, 7: 82, 8: 81},
    66: {2: 57, 3: 88, 4: 59, 5: 64, 6: 60},
    67: {2: 52, 4: 53, 5: 82, 6: 81},
    69: {4: 96},
    75: {3: 93},
    76: {2: 118, 4: 148},
    77: {2: 137, 3: 134},
    81: {1: 8, 3: 9},
    88: {2: 87},
    90: {2: 44},
    91: {1: 62, 2: 62, 3: 60, 4: 61},
    92: {1: 124, 2: 125, 3: 127},
    101: {4: 95, 5: 96},
    102: {2: 39, 3: 87, 4: 44},
    103: {2: 32, 3: 33, 6: 34, 7: 90, 8: 35, 9: 36, 10: 82, 11: 81},
    104: {4: 96, 5: 95},
    107: {1: 32, 2: 90, 3: 34},
    108: {5: 50, 6: 39, 7: 87, 8: 106, 9: 105, 10: 102, 11: 41, 12: 42},
    110: {1: 14, 3: 15},
    111: {2: 118, 4: 148, 6: 93},
    112: {5: 97, 6: 99, 7: 100},
    113: {3: 87, 6: 44},
    114: {2: 122},
    116: {5: 87},
    117: {1: 5, 3: 6},
}
# главные фото: вырезка из кадра по контуру прежней (85: кадр 81, 91: кадр 60, 92: кадр 124)
MAIN = [85, 91, 92]


def path(href):
    return os.path.join(ROOT, href.replace('{{B}}/', ''))


def square(im, size):
    im = im.convert('RGB')
    im.thumbnail((size, size), Image.LANCZOS)
    if im.size != (size, size):  # у пары кадров 1999 px по одной стороне
        bg = Image.new('RGB', (size, size), (255, 255, 255))
        bg.paste(im, ((size - im.width) // 2, (size - im.height) // 2))
        im = bg
    return im


def main():
    frames, cuts = sys.argv[1], sys.argv[2]
    check = 'check' in sys.argv[3:]
    n_files = 0
    for pid, photos in GALLERY.items():
        g = json.load(open(os.path.join(ROOT, 'content', 'products', f'{pid}.json'), encoding='utf8'))['gallery']
        by_n = {int(re.search(r'-foto-(\d+)\.webp$', t['href'])[1]): t for t in g['thumbs']}
        for n, frame in photos.items():
            t, src = by_n[n], Image.open(os.path.join(frames, f'{frame}.jpg'))
            if check:
                a, b = (np.asarray(square(x, 300).resize((100, 100), Image.BOX)).astype(int) for x in (Image.open(path(t['href'])), src))
                d = np.abs(a - b)
                print(pid, n, frame, 'среднее', round(float(d.mean()), 2), 'максимум', int(d.max()))
                continue
            square(src, SIZE).save(path(t['href']), 'WEBP', quality=82, method=6)
            square(src, 120).save(path(t['src']), 'WEBP', quality=82, method=6)
            n_files += 2
    if check:
        return
    for pid in MAIN:
        pf = os.path.join(ROOT, 'content', 'products', f'{pid}.json')
        raw = open(pf, encoding='utf8', newline='').read()
        p = json.loads(raw)
        m = p['gallery']['main']
        im, base = Image.open(os.path.join(cuts, f'{pid}.png')), path(m['src'])[:-5]
        for size, tail in ((SIZE, ''), (500, '-500'), (250, '-250')):
            assert os.path.isfile(base + tail + '.webp')
            im.resize((size, size), Image.LANCZOS).save(base + tail + '.webp', 'WEBP', quality=85, alpha_quality=70, method=6)
            n_files += 1
        m['width'] = m['height'] = SIZE
        out = json.dumps(p, ensure_ascii=False, indent=1)
        if '\r\n' in raw:
            out = out.replace('\n', '\r\n')
        if raw.endswith('\n') and not out.endswith('\n'):
            out += raw[len(raw.rstrip('\r\n')):]
        open(pf, 'w', encoding='utf8', newline='').write(out)
    print('файлов', n_files)


if __name__ == '__main__':
    sys.stdout.reconfigure(encoding='utf8')
    main()
