"""Замена неуникальных картинок в статьях своими картинками проекта (ТЗ п. 41).

Запуск из корня: python -X utf8 tools/images/replace_images.py [--write]
Картинка меняется только на ту, что уже лежит в проекте и по поиску Яндекса больше нигде не встречается.
Новое имя None: рисунок убран, вместо него в статье стоит блок из infographics.py.
Если новая картинка в статье уже есть, замена пропускается, чтобы не было повтора.
Что заменено, пишется в uniqueness_replaced.json.
"""
import json, re, sys
from pathlib import Path
from PIL import Image

HERE = Path(__file__).parent
WWW = HERE.parents[1] / "www"
P = "image/data/Posts/"
C = "image/cache/data/Posts/"
# старая картинка: (новая, ширина или None как было, новый alt или None как был)
MAP = json.loads((HERE / "uniqueness_map.json").read_text(encoding="utf8"))


def main():
    log_f = HERE / "uniqueness_replaced.json"
    log = json.loads(log_f.read_text(encoding="utf8")) if log_f.exists() else {}
    write = "--write" in sys.argv
    for f in sorted((WWW / "content/pages").rglob("main.html")):
        if f.parent.parent.name not in ("nauchnaya_osnova", "lechenie-zabolevanij"):
            continue
        src = s = f.read_bytes().decode("utf8")
        for old, (new, w, alt) in MAP.items():
            for tag in re.findall(r"<img[^>]*\{\{B\}\}/" + re.escape(old) + r"[^>]*>", s):
                if new is None:
                    s = s.replace(tag, "", 1)
                elif Path(new).stem != Path(old).stem + "-n" and Path(new).name.split("-1440x")[0].split("-768x")[0].rsplit(".", 1)[0] in s:
                    print("ПОВТОР ", f.parent.name[:40], new)
                    continue
                else:
                    nw, nh = Image.open(WWW / new).size
                    t = tag.replace(old, new)
                    m = re.search(r"width: ?(\d+)px; ?height: ?(\d+)px", t)
                    ww = min(w or (int(m[1]) if m else nw), nw)
                    size = f"width: {ww}px; height: {round(ww * nh / nw)}px"
                    if m:
                        t = t.replace(m[0], size)
                    if alt:
                        t = re.sub(r'(alt|title)="[^"]*"', lambda x: f'{x[1]}="{alt}"', t)
                    s = s.replace(tag, t, 1)
                e = log.setdefault(old, {"new": new or "блок инфографики", "pages": []})
                if f.parent.name not in e["pages"]:
                    e["pages"].append(f.parent.name)
                print("замена ", f.parent.name[:40], Path(old).name, "->", new and Path(new).name)
        if write and s != src:
            f.write_bytes(s.encode("utf8"))
    if write:
        log_f.write_text(json.dumps(log, ensure_ascii=False, indent=1), encoding="utf8", newline="\n")


if __name__ == "__main__":
    main()
