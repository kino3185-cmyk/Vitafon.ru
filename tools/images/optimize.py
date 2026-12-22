"""
Картинки сайта в WebP с понятными именами (ТЗ, п. 42-43).

Берёт список картинок, которые реально выводятся на страницах (imgs.json: адрес ->
страницы, собирается обходом стенда), и для каждого JPG/PNG или файла с плохим именем
делает рядом WebP с именем строчной латиницей через дефис. Ссылки в content/,
templates/, app/ и стилях переписываются на новый файл. Старые файлы остаются на
месте, чтобы не ломать внешние ссылки на них (поисковики, соцсети).

Запуск из корня репозитория:  python -X utf8 tools/images/optimize.py путь/к/imgs.json
Итог пишется в tools/images/renamed.json (старый путь -> новый, размеры).
"""
import json, os, re, shutil, sys, urllib.parse
from PIL import Image

ROOT = os.path.join(os.path.dirname(__file__), '..', '..', 'www')
MAX_W = 1920
TR = dict(zip('абвгдеёжзийклмнопрстуфхцчшщъыьэюя',
              ['a','b','v','g','d','e','e','zh','z','i','y','k','l','m','n','o','p','r','s','t','u','f','h','ts','ch','sh','sch','','y','','e','yu','ya']))

def slug(name):
    s = ''.join(TR.get(c, c) for c in name.lower())
    s = re.sub(r'[^a-z0-9]+', '-', s).strip('-')
    return s or 'image'

def good(fn):
    return re.fullmatch(r'[a-z0-9][a-z0-9.\-_]*\.webp', fn) is not None

def convert(src, dst):
    im = Image.open(src)
    im.load()
    if getattr(im, 'is_animated', False):
        return False
    if im.mode in ('P', 'LA', 'L'):
        im = im.convert('RGBA' if 'transparency' in im.info or im.mode == 'LA' else 'RGB')
    elif im.mode not in ('RGB', 'RGBA'):
        im = im.convert('RGB')
    if im.mode == 'RGBA' and im.getextrema()[3][0] == 255:
        im = im.convert('RGB')
    if im.width > MAX_W:
        im = im.resize((MAX_W, round(im.height * MAX_W / im.width)), Image.LANCZOS)
    q = 85 if src.lower().endswith('.png') else 80
    im.save(dst, 'WEBP', quality=q, method=6)
    return True

def main(imgs_json):
    srcs = json.load(open(imgs_json, encoding='utf8'))
    plan, taken = {}, set()
    for src in sorted(srcs):
        rel = re.sub(r'^/vitafon\.ru/', '', urllib.parse.unquote(src.split('?')[0]))
        if not rel.startswith('image/') or not os.path.isfile(os.path.join(ROOT, rel)):
            continue
        d, fn = rel.rsplit('/', 1)
        base, ext = os.path.splitext(fn)
        if ext.lower() == '.gif' or good(fn):
            continue
        new = f'{d}/{slug(base)}.webp'
        n = 2
        while new in taken or (os.path.exists(os.path.join(ROOT, new)) and new != rel):
            if new not in taken and os.path.exists(os.path.join(ROOT, new)):
                break  # уже сконвертирован прошлым запуском
            new = f'{d}/{slug(base)}-{n}.webp'; n += 1
        taken.add(new)
        plan[rel] = new
    done = {}
    for old, new in plan.items():
        a, b = os.path.join(ROOT, old), os.path.join(ROOT, new)
        if not os.path.exists(b):
            if old.lower().endswith('.webp'):
                shutil.copyfile(a, b)  # уже WebP: только новое имя, без пережатия
            elif not convert(a, b):
                continue
        done[old] = {'new': new, 'old_kb': os.path.getsize(a) // 1024, 'new_kb': os.path.getsize(b) // 1024}
    # ссылки: сырой путь и URL-кодированный (в текстах встречаются оба)
    pairs = []
    for old, v in done.items():
        for form in {old, urllib.parse.quote(old), urllib.parse.quote(old).replace('%2F', '/'),
                     urllib.parse.quote(old, safe='/()'), old.replace(' ', '%20')}:
            pairs.append((form, v['new']))
    pairs.sort(key=lambda p: -len(p[0]))
    rx = re.compile('|'.join(re.escape(f) for f, _ in pairs))
    m = dict(pairs)
    changed = 0
    for top in ('content', 'templates', 'app', 'catalog/view'):
        for dp, _, files in os.walk(os.path.join(ROOT, top)):
            for f in files:
                if not f.endswith(('.html', '.json', '.php', '.css', '.js')):
                    continue
                p = os.path.join(dp, f)
                s = open(p, encoding='utf8').read()
                t = rx.sub(lambda x: m[x.group(0)], s)
                if t != s:
                    open(p, 'w', encoding='utf8', newline='').write(t); changed += 1
    out = os.path.join(os.path.dirname(__file__), 'renamed.json')
    prev = json.load(open(out, encoding='utf8')) if os.path.exists(out) else {}
    prev.update(done)
    json.dump(prev, open(out, 'w', encoding='utf8'), ensure_ascii=False, indent=1)
    print('files', len(done), 'old MB', sum(v['old_kb'] for v in done.values()) // 1024,
          'new MB', sum(v['new_kb'] for v in done.values()) // 1024, 'texts changed', changed)

if __name__ == '__main__':
    main(sys.argv[1])
