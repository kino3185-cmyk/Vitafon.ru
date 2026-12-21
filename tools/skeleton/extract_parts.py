"""Выносит одинаковые куски середины страниц в общие файлы.

Середина страницы (main.html) режется на куски по меткам начала известных блоков.
Если кусок с одной меткой одинаковый на всех страницах этого типа, где он есть,
он сохраняется один раз в www/templates/parts/<тип>/<имя>.html, а в main.html
остаётся метка {{part:<тип>/<имя>}}. Остальные куски — своё у каждой страницы.

Запуск: python extract_parts.py
"""
import json, re
from collections import defaultdict
from pathlib import Path

WWW = Path(__file__).resolve().parents[2] / "www"
PAGES = WWW / "content/pages"
PARTS = WWW / "templates/parts"

MARKERS = {
    "article": [
        ("start", '<main class="content-container">'),
        ("progress", '<div aria-hidden="true" id="imm-reading-progress">'),
        ("layout-open", '<div class="container" id="cms-blog">'),
        ("hero", '<header class="imm-article-hero'),
        ("hero-divider", '<div aria-hidden="true" class="imm-article-hero-divider">'),
        ("audio", '<div class="imm-article-audio-slot">'),
        ("rail", '<aside aria-label="Навигация по статье"'),
        ("body", '<div class="imm-article-body">'),
        ("mobile-quiz", '<div class="imm-article-mobile-quiz">'),
        ("cta", '<div class="imm-article-cta-row">'),
        ("share", '<aside aria-label="Поделиться статьёй"'),
        ("related", '<section aria-labelledby="imm-related-heading"'),
        ("comments-head", '<div id="comment-container">'),
        ("comments", '<div class="imm-comments__layout">'),
        ("reply-modal", '<div aria-hidden="true" class="imm-feedback-modal imm-comment-reply-modal"'),
        ("comments-close", '<script id="imm-comment-i18n"'),
        ("scripts", '<script id="imm-article-i18n"'),
    ],
    "blog-category": [
        ("start", '<main class="content-container">'),
        ("hero", '<section class="imm-catalog__hero">'),
        ("toolbar", '<div class="imm-catalog__toolbar">'),
        ("body", '<div class="container imm-catalog__body">'),
        ("scripts", '<script type="text/javascript"><!--'),
    ],
}


def cut(html, markers):
    found = []
    pos = 0
    for name, m in markers:
        i = html.find(m, pos)
        if i >= 0:
            found.append((i, name))
            pos = i
    found.sort()
    chunks = []
    for k, (i, name) in enumerate(found):
        j = found[k + 1][0] if k + 1 < len(found) else len(html)
        chunks.append((name, html[i:j]))
    head = html[: found[0][0]] if found else html
    return head, chunks


def main():
    for ptype, markers in MARKERS.items():
        pages = []
        for meta_file in sorted(PAGES.rglob("meta*.json")):
            meta = json.loads(meta_file.read_text(encoding="utf-8"))
            main_file = meta_file.with_name(meta_file.name.replace("meta", "main").replace(".json", ".html"))
            if meta["type"] != ptype or not main_file.exists():
                continue
            html = main_file.read_text(encoding="utf-8")
            head, chunks = cut(html, markers)
            if head.strip():
                raise SystemExit(f"до первой метки есть текст: {main_file}")
            pages.append((main_file, chunks))
        variants = defaultdict(set)
        for _, chunks in pages:
            for name, text in chunks:
                variants[name].add(text)
        shared = {n for n, v in variants.items() if len(v) == 1}
        (PARTS / ptype).mkdir(parents=True, exist_ok=True)
        for n in shared:
            (PARTS / ptype / f"{n}.html").write_text(next(iter(variants[n])), encoding="utf-8")
        saved = 0
        for main_file, chunks in pages:
            out = []
            for name, text in chunks:
                if name in shared:
                    out.append("{{part:%s/%s}}\n" % (ptype, name))
                    saved += len(text)
                else:
                    out.append(text)
            main_file.write_text("".join(out), encoding="utf-8")
        print(f"{ptype}: страниц {len(pages)}, общих кусков {len(shared)}: {sorted(shared)}")
        print(f"  свои у страниц: {sorted(set(variants) - shared)}; убрано повторов {saved // 1024} КБ")


if __name__ == "__main__":
    main()
