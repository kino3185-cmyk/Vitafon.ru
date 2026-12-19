"""Проверка чистой версии на стенде: каждая страница открывается, все картинки
загрузились, нет запросов с ошибкой (кроме обращений к движку index.php?route=,
которых в голом HTML быть не может — их пишем отдельно).

Запуск: python check_static.py [ru|en|all] [ширина]
Итог: check/<набор>-<ширина>.json
"""
import asyncio, json, sys
from pathlib import Path
from playwright.async_api import async_playwright

ROOT = Path(__file__).parent
SET = sys.argv[1] if len(sys.argv) > 1 else "all"
WIDTH = int(sys.argv[2]) if len(sys.argv) > 2 else 1440
STAND = "http://vasil.crazytest.ru/vitafon.ru"
report = json.loads((ROOT / "raw/report.json").read_text(encoding="utf-8"))
pages = []
for u, v in report.items():
    if v.get("file"):
        path = u.split("testing.vitafon.ru", 1)[1]
        if SET == "ru" and path.startswith("/en"):
            continue
        if SET == "en" and not path.startswith("/en"):
            continue
        rel = v["file"][len("pages/"):].replace("\\", "/")
        stand_rel = rel[: -len("index.html")] if rel.endswith("index.html") else rel
        pages.append((path, f"{STAND}/{stand_rel}"))
pages = sorted(set(pages))

BROKEN_IMGS = """() => Array.from(document.images)
  .filter(i => i.currentSrc && !i.currentSrc.startsWith('data:') && i.complete && i.naturalWidth === 0)
  .map(i => i.currentSrc)"""


async def main():
    out, sem = {}, asyncio.Semaphore(3)
    async with async_playwright() as pw:
        br = await pw.chromium.launch(args=["--host-resolver-rules=MAP vasil.crazytest.ru 87.236.16.91"])
        mobile = WIDTH < 768
        ctx = await br.new_context(viewport={"width": WIDTH, "height": 900}, is_mobile=mobile, has_touch=mobile)
        # внешние счётчики и чаты не проверяем и не грузим: они к снимку отношения не имеют
        await ctx.route("**/*", lambda r: r.abort() if not r.request.url.startswith(("http://vasil.crazytest.ru/", "https://immunitet.org/", "data:")) else r.continue_())

        async def one(i, item):
            path, url = item
            res = {"status": None, "http_errors": [], "engine_calls": [], "broken_images": [], "js_errors": []}
            async with sem:
                page = await ctx.new_page()

                def on_resp(r):
                    if r.status >= 400:
                        (res["engine_calls"] if "index.php" in r.url or "route=" in r.url else res["http_errors"]).append(f"{r.status} {r.url}")
                page.on("response", on_resp)
                page.on("pageerror", lambda e: res["js_errors"].append(str(e)[:160]))
                try:
                    r = None
                    for attempt in range(2):
                        try:
                            r = await page.goto(url, wait_until="domcontentloaded", timeout=60000)
                            break
                        except Exception as e:
                            if attempt:
                                raise
                    try:
                        await page.wait_for_load_state("load", timeout=30000)
                    except Exception:
                        pass
                    res["status"] = r.status if r else None
                    await page.evaluate("""async () => { for (let y = 0; y < document.body.scrollHeight; y += 800) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } }""")
                    try:
                        await page.wait_for_function("Array.from(document.images).every(i => i.complete)", timeout=10000)
                    except Exception:
                        pass
                    res["broken_images"] = sorted(set(await page.evaluate(BROKEN_IMGS)))
                except Exception as e:
                    res["js_errors"].append(f"open: {str(e)[:160]}")
                await page.close()
            out[path] = res
            bad = len(res["http_errors"]) + len(res["broken_images"])
            if bad or res["status"] != 200 or (i + 1) % 50 == 0:
                print(f"{i+1}/{len(pages)} {res['status']} http {len(res['http_errors'])} img {len(res['broken_images'])} {path}", flush=True)

        await asyncio.gather(*(one(i, p) for i, p in enumerate(pages)), return_exceptions=True)
        await br.close()
    d = ROOT / "check"
    d.mkdir(exist_ok=True)
    (d / f"{SET}-{WIDTH}.json").write_text(json.dumps(out, ensure_ascii=False, indent=1), encoding="utf-8")
    ok = sum(1 for v in out.values() if v["status"] == 200 and not v["http_errors"] and not v["broken_images"])
    print(f"DONE pages {len(out)} clean {ok}")


asyncio.run(main())
