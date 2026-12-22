"""Обложки видео Rutube для лёгкой заглушки плеера (п. 72).

Собирает все id видео Rutube из content/ и templates/, берёт у Rutube адрес
обложки и название и пишет www/content/rutube-thumbs.json. Запускать заново,
когда в статьях появляются новые видео.
"""
import json, re, pathlib, urllib.request, time
ROOT = pathlib.Path(__file__).resolve().parents[2] / 'www'
ids = set()
for f in list((ROOT / 'content').rglob('*.*')) + list((ROOT / 'templates').rglob('*.*')):
    if f.suffix in ('.html', '.json', '.php'):
        ids |= set(re.findall(r'rutube\.ru/play/embed/([0-9a-f]{32})', f.read_text(encoding='utf8', errors='ignore')))
out_path = ROOT / 'content' / 'rutube-thumbs.json'
out = json.loads(out_path.read_text(encoding='utf8')) if out_path.exists() else {}
for vid in sorted(ids - set(out)):
    try:
        req = urllib.request.Request(f'https://rutube.ru/api/video/{vid}/?format=json', headers={'User-Agent': 'Mozilla/5.0'})
        d = json.load(urllib.request.urlopen(req, timeout=20))
        if d.get('thumbnail_url'):
            out[vid] = {'thumb': d['thumbnail_url'], 'title': d.get('title') or ''}
    except Exception as e:
        print('skip', vid, e)
    time.sleep(0.3)
out_path.write_text(json.dumps(out, ensure_ascii=False, indent=1), encoding='utf8')
print(len(ids), 'videos,', len(out), 'with covers')
