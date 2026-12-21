"""Сверяет каждую страницу: оригинал на OpenCart против чистой версии на стенде.

Для каждой страницы снимает полный скриншот обеих версий (ширина 1440 или 390),
считает долю отличающихся пикселей и разницу высоты, собирает ошибки консоли и
не загрузившиеся файлы на стенде. Итог в compare/<width>/report.json и снимки в compare/<width>/.

Запуск: python compare.py 1440 [limit]   |   python compare.py 390 40
"""
import os, re, asyncio, json, sys
from pathlib import Path
from PIL import Image, ImageChops

from playwright.async_api import async_playwright

ROOT = Path(__file__).parent
WIDTH = int(sys.argv[1]) if len(sys.argv) > 1 else 1440
LIMIT = int(sys.argv[2]) if len(sys.argv) > 2 else 0
OUT = ROOT / "compare" / (str(WIDTH) + ("-" + sys.argv[3].strip("/") if len(sys.argv) > 3 else ""))
ORIG = "https://testing.vitafon.ru"
STAND = "http://vasil.crazytest.ru/vitafon-static" if os.environ.get("COMPARE_NEXT") else "http://vasil.crazytest.ru/vitafon.ru"

# COMPARE_NEXT=1: сравнить статический стенд (vitafon.ru) с каркасом на PHP (vitafon-next)
NEXT = "http://vasil.crazytest.ru/vitafon.ru" if os.environ.get("COMPARE_NEXT") else ""
if NEXT:
    OUT = OUT.with_name(OUT.name + "-next")
report = json.loads((ROOT / "raw/report.json").read_text(encoding="utf-8"))
pages = []
for u, v in report.items():
    if v.get("file"):
        rel = Path(v["file"]).relative_to("pages").as_posix()
        path = u.split("testing.vitafon.ru", 1)[1]
        stand_rel = rel[: -len("index.html")] if rel.endswith("index.html") else rel
        if NEXT:
            if path.startswith("/en"):
                continue
            m = re.match(r"(.*?)/?index(?:\.page-(\d+))?\.html$", rel)
            route = "/" + m.group(1) if m.group(1) else "/"
            nxt = NEXT + route + (f"?page={m.group(2)}" if m.group(2) else "")
            pages.append((path, f"{STAND}/{stand_rel}", nxt))
        else:
            pages.append((path, f"{ORIG}{path}", f"{STAND}/{stand_rel}"))
pages.sort()
ONLY = sys.argv[3] if len(sys.argv) > 3 else ""
if ONLY == "ru":
    pages = [p for p in pages if not p[0].startswith("/en")]
elif ONLY:
    pages = [p for p in pages if p[0].lstrip("/").startswith(ONLY.lstrip("/"))]
if LIMIT:
    step = max(1, len(pages) // LIMIT)
    pages = pages[::step][:LIMIT]

FREEZE = """*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}"""


async def shot(ctx, url, path, errors=None, failed=None):
    page = await ctx.new_page()
    if errors is not None:
        page.on("console", lambda m: m.type == "error" and errors.append(m.text[:200]))
        page.on("pageerror", lambda e: errors.append(str(e)[:200]))
        page.on("requestfailed", lambda r: failed.append(r.url))
        page.on("response", lambda r: r.status >= 400 and failed.append(f"{r.status} {r.url}"))
    try:
        await page.goto(url, wait_until="networkidle", timeout=60000)
    except Exception as e:
        if errors is not None:
            errors.append(f"goto: {e}"[:200])
    for attempt in range(3):
        try:
            await page.add_style_tag(content=FREEZE)
            # прокрутка до низа, чтобы сработала ленивая загрузка картинок
            await page.evaluate("""async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } window.scrollTo(0, 0); }""")
            break
        except Exception as e:  # страница сама ушла на другой адрес
            if errors is not None:
                errors.append(f"navigated to {page.url}: {str(e)[:80]}")
            try:
                await page.wait_for_load_state("networkidle", timeout=20000)
            except Exception:
                pass
    try:
        await page.wait_for_function("Array.from(document.images).every(i => i.complete)", timeout=8000)
    except Exception:
        pass
    await page.wait_for_timeout(500)
    final = page.url
    try:
        text = await page.evaluate("document.body.innerText")
    except Exception:
        text = ""
    (path.with_suffix(".txt")).write_text(text, encoding="utf-8")
    await page.screenshot(path=str(path), full_page=True)
    await page.close()
    return final


def diff(a, b):
    A, B = Image.open(a).convert("RGB"), Image.open(b).convert("RGB")
    h = min(A.height, B.height)
    A2, B2 = A.crop((0, 0, A.width, h)), B.crop((0, 0, B.width, h))
    small = (max(1, A2.width // 4), max(1, h // 4))
    d = ImageChops.difference(A2.resize(small), B2.resize(small)).convert("L").point(lambda v: 255 if v > 24 else 0)
    ratio = sum(1 for v in d.get_flattened_data() if v) / (small[0] * small[1])
    return round(ratio * 100, 2), A.height, B.height


async def main():
    OUT.mkdir(parents=True, exist_ok=True)
    res = {}
    global done
    done = set()
    jl = OUT / "results.jsonl"
    if jl.exists():
        for line in jl.read_text(encoding="utf-8").splitlines():
            r = json.loads(line); done.add(r.pop("path"))
    async with async_playwright() as pw:
        br = await pw.chromium.launch(args=["--host-resolver-rules=MAP testing.vitafon.ru 212.92.101.71, MAP vasil.crazytest.ru 87.236.16.91"])
        mobile = WIDTH < 768
        opts = dict(viewport={"width": WIDTH, "height": 900}, ignore_https_errors=True, reduced_motion="reduce",
                    device_scale_factor=1, is_mobile=mobile, has_touch=mobile)
        c1, c2 = await br.new_context(**opts), await br.new_context(**opts)
        sem = asyncio.Semaphore(6)

        async def one(i, item):
            path, o, s = item
            if path in done:
                return
            key = (path.strip("/").replace("/", "__").replace("?", "_") or "home") + f".{i}"
            a, b = OUT / f"{key}.orig.png", OUT / f"{key}.static.png"
            errors, failed = [], []
            async with sem:
              try:
                await shot(c1, o, a)
                final = await shot(c2, s, b, errors, failed)
                if final.rstrip("/") != s.rstrip("/"):
                    errors.append(f"final url {final}")
              except Exception as e:
                errors.append(f"shot: {e}"[:200])
                for f in (a, b):
                    if not f.exists():
                        Image.new("RGB", (WIDTH, 10), "white").save(f)
                    if not f.with_suffix(".txt").exists():
                        f.with_suffix(".txt").write_text("", encoding="utf-8")
            try:
                pct, ha, hb = diff(a, b)
            except Exception as e:
                errors.append(f"diff: {e}"[:200]); pct, ha, hb = -1, 0, 0
            import difflib
            ta = a.with_suffix(".txt").read_text(encoding="utf-8").split()
            tb = b.with_suffix(".txt").read_text(encoding="utf-8").split()
            text_sim = round(difflib.SequenceMatcher(None, ta, tb, autojunk=False).ratio() * 100, 1)
            a.with_suffix(".txt").unlink(); b.with_suffix(".txt").unlink()
            res[path] = {"text_sim": text_sim, "diff_pct": pct, "h_orig": ha, "h_static": hb, "errors": errors[:10], "failed": sorted(set(failed))[:20]}
            if pct < 1 and abs(ha - hb) < 5:  # совпало: снимки не храним
                a.unlink(); b.unlink()
            with open(OUT / "results.jsonl", "a", encoding="utf-8") as fh:
                fh.write(json.dumps({"path": path, **res[path]}, ensure_ascii=False) + "\n")
            print(f"{i+1}/{len(pages)} text {text_sim:5.1f}% px {pct:5.2f}% h {ha}/{hb} err {len(errors)} fail {len(set(failed))} {path}", flush=True)

        await asyncio.gather(*(one(i, p) for i, p in enumerate(pages)))
        await br.close()
    allres = {}
    for line in (OUT / "results.jsonl").read_text(encoding="utf-8").splitlines():
        r = json.loads(line); allres[r.pop("path")] = r
    (OUT / "report.json").write_text(json.dumps(allres, ensure_ascii=False, indent=1), encoding="utf-8")


asyncio.run(main())
