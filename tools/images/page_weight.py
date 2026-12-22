"""
Вес страниц на стенде: сколько скачано при открытии и после прокрутки до конца,
отдельно картинки. Плюс ошибки JS. Для сравнения до и после правок картинок.

Запуск:  python -X utf8 tools/images/page_weight.py out.json /адрес1 /адрес2 ...
"""
import asyncio, json, os, sys
from playwright.async_api import async_playwright

STAND = os.environ.get('STAND', 'https://vasil.crazytest.ru/vitafon.ru')
CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe'


async def measure(ctx, url):
    p = await ctx.new_page()
    cdp = await ctx.new_cdp_session(p)
    await cdp.send('Network.enable')
    await cdp.send('Network.setCacheDisabled', {'cacheDisabled': True})
    sizes, kinds, errors = {}, {}, []
    cdp.on('Network.responseReceived', lambda e: kinds.__setitem__(e['requestId'], e['type']))
    cdp.on('Network.loadingFinished', lambda e: sizes.__setitem__(e['requestId'], e['encodedDataLength']))
    p.on('pageerror', lambda e: errors.append(str(e)))
    await p.goto(url, wait_until='load', timeout=90000)
    await p.wait_for_timeout(1500)
    first = dict(total=sum(sizes.values()), img=sum(v for k, v in sizes.items() if kinds.get(k) == 'Image'))
    await p.evaluate("""async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) {
        window.scrollTo(0, y); await new Promise(r => setTimeout(r, 80)); } }""")
    await p.wait_for_timeout(1500)
    full = dict(total=sum(sizes.values()), img=sum(v for k, v in sizes.items() if kinds.get(k) == 'Image'))
    await p.close()
    return dict(first=first, full=full, errors=errors)


async def main(out, paths):
    res = {}
    async with async_playwright() as pw:
        br = await pw.chromium.launch(executable_path=CHROME,
                                      args=['--host-resolver-rules=MAP vasil.crazytest.ru 87.236.16.91'])
        for vw, vh, dpr in ((390, 844, 3), (1440, 900, 1)):
            ctx = await br.new_context(viewport={'width': vw, 'height': vh}, device_scale_factor=dpr,
                                       is_mobile=vw < 768, has_touch=vw < 768)
            for path in paths:
                r = await measure(ctx, STAND + path)
                res[f'{vw} {path}'] = r
                print(vw, path, 'first', r['first']['total'] // 1024, 'KB (img', r['first']['img'] // 1024, ')',
                      'full', r['full']['total'] // 1024, 'KB (img', r['full']['img'] // 1024, ')',
                      'JS errors', len(r['errors']), flush=True)
            await ctx.close()
        await br.close()
    json.dump(res, open(out, 'w', encoding='utf8'), ensure_ascii=False, indent=1)


if __name__ == '__main__':
    asyncio.run(main(sys.argv[1], sys.argv[2:]))
