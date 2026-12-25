"""Картинки первых страниц PDF для страницы товара (правка клиента от 24.12.2026):
  - вкладка "Руководства": www/image/rukovodstva/<имя файла>.webp, ширина 240;
  - галерея "Документы и сертификаты": www/image/dokumenty/<имя>-360.webp, ширина 360,
    размеры и адреса записываются в www/templates/product/documents.json.
Запуск: python -X utf8 tools/data/product_previews.py (после product_documents.py или нового руководства)
"""
import json, os
import pymupdf
from PIL import Image
from product_documents import DOCS

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'www')


def page(pdf, out, width, crop=None):
    p = pymupdf.open(os.path.join(ROOT, pdf))[0]
    # разворот: обложка на правой половине листа
    if crop is None:
        crop = (.5, 1) if p.rect.width > p.rect.height else (0, 1)
    z = width * 2 / (p.rect.width * (crop[1] - crop[0]))
    x = p.get_pixmap(matrix=pymupdf.Matrix(z, z), alpha=False)
    im = Image.frombytes('RGB', (x.width, x.height), x.samples)
    im = im.crop((round(im.width * crop[0]), 0, round(im.width * crop[1]), im.height))
    im = im.resize((width, round(im.height * width / im.width)), Image.LANCZOS)
    im.save(os.path.join(ROOT, out), 'WEBP', quality=82, method=6)
    return im.size


if __name__ == '__main__':
    os.makedirs(os.path.join(ROOT, 'image/rukovodstva'), exist_ok=True)
    tabs = json.load(open(os.path.join(ROOT, 'content/product-tabs.json'), encoding='utf8'))
    for pdf in sorted({m['pdf'] for v in tabs.values() for m in (v.get('manuals') or [])}):
        pdf = pdf.replace('{{B}}/', '')
        print(pdf, page(pdf, 'image/rukovodstva/' + os.path.basename(pdf)[:-4] + '.webp', 240))
    reg = os.path.join(ROOT, 'templates/product/documents.json')
    docs = json.load(open(reg, encoding='utf8'))
    for key, d in docs.items():
        out = d['preview'].replace('{{B}}/', '').replace('-360.webp', '.webp')[:-5] + '-360.webp'
        d['width'], d['height'] = page(d['pdf'].replace('{{B}}/', ''), out, 360, (0, 1) if 'scans' in DOCS[key] else DOCS[key].get('crop', (0, 1)))
        d['preview'] = '{{B}}/' + out
        print(key, d['width'], d['height'])
    with open(reg, 'w', encoding='utf8', newline='\n') as f:
        json.dump(docs, f, ensure_ascii=False, indent=1)
        f.write('\n')
