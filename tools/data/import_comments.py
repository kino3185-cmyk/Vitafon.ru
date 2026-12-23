"""Комментарии и отзывы старого движка целиком переносятся в страницы (разовый перенос, 23.12.2026).

Старый сайт отдавал вторую и следующие страницы комментариев и ответы кураторов отдельными
запросами, поэтому в копию попали только первые 10 комментариев статьи и 5 отзывов товара.
На вход: папка с all.json (комментарии) и папка с отзывами N-стр.html, снятые с testing.vitafon.ru.

    python -X utf8 tools/data/import_comments.py ПАПКА_КОММЕНТАРИЕВ ПАПКА_ОТЗЫВОВ
"""
import glob, json, os, re, sys
from bs4 import BeautifulSoup

ROOT = os.path.join(os.path.dirname(__file__), '..', '..', 'www', 'content')
STEP = 10
REVIEW_STEP = 5
ALLOWED = {'a', 'br', 'b', 'strong', 'i', 'em', 'p', 'ul', 'ol', 'li'}


def body(node):
    for tag in node.find_all(True):
        if tag.name not in ALLOWED:
            tag.unwrap()
            continue
        href = tag.get('href')
        tag.attrs = {}
        if tag.name == 'a' and href and re.match(r'https?://|/', href):
            local = re.sub(r'^https?://(?:testing\.vitafon\.ru|(?:www\.)?immunitet\.org)(?=/|$)', '{{B}}', href)
            tag['href'] = local
            if not local.startswith('{{B}}'):
                tag['rel'], tag['target'] = 'nofollow noopener', '_blank'
        elif tag.name == 'a':
            tag.unwrap()
    return node.decode_contents().strip()


def comment(node, reply=False, answers=''):
    cid = re.sub(r'\D', '', node.get('id') or '')
    author = node.select_one('.imm-comment__author').get_text(strip=True)
    date = node.select_one('.imm-comment__date').get_text(strip=True)
    text = node.select_one('.imm-comment__body')
    text = body(text) if not node.get('data-local') else text.decode_contents().strip()
    esc = author.replace('&', '&amp;').replace('<', '&lt;')
    out = ['<article class="imm-comment%s"%s>' % (' imm-comment--reply' if reply else '', '' if reply else ' id="comment-%s"' % cid),
           '<header class="imm-comment__head">',
           '<span aria-hidden="true" class="imm-comment__avatar%s">%s</span>' % (' imm-comment__avatar--reply' if reply else '', node.select_one('.imm-comment__avatar').get_text(strip=True)),
           '<div class="imm-comment__meta">',
           '<span class="imm-comment__author">%s</span>' % esc,
           '<time class="imm-comment__date" datetime="%s">%s</time>' % ('-'.join(reversed(date.split('.'))), date),
           '</div>', '</header>', '<div class="imm-comment__body">%s</div>' % text]
    if not reply:
        out += ['<div class="imm-comment__actions">',
                '<button class="imm-comment-reply-btn" data-oc-toggle="comment" type="button" value="%s">Ответить</button>' % cid]
        if answers:
            n = answers.count('<article')
            out.append('<button aria-expanded="false" class="imm-comment-show-replies" data-label-hide="Скрыть ответы" '
                       'data-label-show="Показать ответы (%d)" data-oc-toggle="replies" type="button">Показать ответы (%d)</button>' % (n, n))
        out.append('</div>')
        if answers:
            out += ['<div class="imm-comment__thread">', '<div class="imm-replies-loaded" hidden="">', '<div class="imm-replies">',
                    answers, '</div>', '</div>', '</div>']
    out.append('</article>')
    return '\n'.join(out)


def articles(folder):
    total = replies = 0
    for a in json.load(open(os.path.join(folder, 'all.json'), encoding='utf8')):
        path = os.path.join(ROOT, 'pages', a['path'])
        html = open(path, encoding='utf8', newline='').read().replace('\r\n', '\n')
        start = html.index('<div class="imm-comments__aside">')
        end = html.index('{{part:article/reply-modal}}')
        local = BeautifulSoup(html[start:end], 'html.parser').select('#comment-0 .imm-comment-list > .imm-comment')
        for node in local:
            node['data-local'] = '1'
        nodes = local + [n for page in a['pages'] for n in BeautifulSoup(page, 'html.parser').select('.imm-comment-list > .imm-comment')]
        seen, items = set(), []
        for node in nodes:
            cid = re.sub(r'\D', '', node['id'])
            if cid in seen:
                continue
            seen.add(cid)
            answers = [comment(r, True) for r in BeautifulSoup(a['rep'].get(cid, ''), 'html.parser').select('.imm-comment--reply')]
            replies += len(answers)
            item = comment(node, answers='\n'.join(answers))
            if len(items) >= STEP:
                item = item.replace('<article ', '<article hidden="" ', 1)
            items.append(item)
        total += len(items)
        old = html[start:end]
        if items:
            block = '<div id="comment-0">\n<div class="imm-comment-list">\n' + '\n'.join(items) + '\n</div>\n'
            if len(items) > STEP:
                block += '<button class="imm-comment-more" type="button">Показать еще комментарии</button>\n'
            block += '</div>\n'
            new = old[:old.index('<div id="comment">')] + '<div id="comment">' + block + '</div>\n</div>\n</div>\n</div>\n'
        else:
            new = re.sub(r'<button class="d-none"[^>]*data-oc-toggle="refresh"[^>]*></button>\n?', '', re.sub(r'<div data-refresh="[^"]*" id="comment-0">', '<div id="comment-0">', old))
        new = re.sub(r' data-sort-href="[^"]*"', '', new)
        if len(items) < 2:  # сортировать нечего
            new = new[:new.index('<div class="imm-comments__list-head">')] + new[new.index('<div id="comment">'):]
        assert new.count('<div') - new.count('</div>') == old.count('<div') - old.count('</div>'), a['path']
        html = html[:start] + new + html[end:]
        html, n = re.subn(r'<div class="imm-comment-captcha">.*?<div class="imm-comment-error" id="error-captcha"></div>\n</div>\n',
                          '<input aria-hidden="true" autocomplete="off" class="imm-newsletter-honeypot" name="website" tabindex="-1" type="text"/>\n', html, flags=re.S)
        assert n == 1, a['path']
        html = re.sub(r'<form action="[^"]*cms/comment\.add[^"]*" class="imm-comment-form"', '<form action="{{B}}/?route=cms/comment.add" class="imm-comment-form" method="post"', html)
        assert 'cms/comment.' not in html.replace('?route=cms/comment.add" class', ''), a['path']
        open(path, 'w', encoding='utf8', newline='').write(html)
    print('комментариев', total, 'ответов', replies)


def reviews(folder):
    for path in glob.glob(os.path.join(ROOT, 'products', '*.json')):
        raw = open(path, encoding='utf8', newline='').read()
        p = json.loads(raw)
        pages = p.get('reviews_pages', {})
        if not any('review.list' in v for v in pages.values()):
            continue
        want = int(re.search(r'из (\d+) \(', pages['0'])[1])
        extra = [pages[k] for k in sorted(pages) if k not in ('0', '1')]
        extra += [open(f, encoding='utf8').read() for f in sorted(glob.glob(os.path.join(folder, '%s-*.html' % p['id'])))]
        items, seen = [], set()
        for n, page in enumerate([pages['0']] + extra):
            for r in BeautifulSoup(page, 'html.parser').select('.imm-product-review'):
                text = r.select_one('.imm-product-review__body')
                key = text.get_text(' ', strip=True)
                if key in seen:
                    continue
                seen.add(key)
                stars = r.select('.imm-product-review__stars i')
                on = len([s for s in stars if 'fa-solid' in s['class']])
                items.append((r, on))
        assert len(items) == want, (path, len(items), want)
        out = []
        for i, (r, on) in enumerate(items):
            date = r.select_one('.imm-product-review__date').get_text(strip=True)
            out.append('<article class="imm-product-review"%s>\n<header class="imm-product-review__head">\n<span aria-hidden="true" class="imm-product-review__avatar">%s</span>\n<div class="imm-product-review__meta">\n<span class="imm-product-review__author">%s</span>\n<time class="imm-product-review__date" datetime="%s">%s</time>\n</div>\n%s\n</header>\n<div class="imm-product-review__body">%s</div>\n</article>' % (
                ' hidden=""' if i >= REVIEW_STEP else '', r.select_one('.imm-product-review__avatar').get_text(strip=True),
                r.select_one('.imm-product-review__author').decode_contents().strip(), '-'.join(reversed(date.split('.'))), date,
                re.sub(r'\s*\n\s*', '\n', str(r.select_one('.imm-product-review__stars'))), body(r.select_one('.imm-product-review__body'))))
        html = '<div class="imm-product-review-list">\n' + '\n'.join(out) + '\n</div>\n<button class="imm-product-review-more" type="button">Показать все отзывы (%d)</button>' % len(items)
        for k in pages:
            pages[k] = html
        open(path, 'w', encoding='utf8', newline='').write(json.dumps(p, ensure_ascii=False, indent=1) + ('\n' if raw.endswith('\n') else ''))
        print(p['id'], len(items))


if __name__ == '__main__':
    if sys.argv[1] != '-':
        articles(sys.argv[1])
    if len(sys.argv) > 2:
        reviews(sys.argv[2])
