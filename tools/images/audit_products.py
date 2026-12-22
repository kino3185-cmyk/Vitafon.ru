"""
Аудит фото товаров (ТЗ, п. 25): собственный размер файла против размера показа.

Открывает на стенде страницы всех товаров и каталог на ширине 390 и 1440 и для каждой
картинки товара пишет: файл, его размер в пикселях, размер показа в CSS-пикселях,
object-fit и пропорции. Размытое: файл меньше показа (растянут) или меньше показа x2
(мягко на ретине). Растянутое: пропорции файла и рамки расходятся больше чем на 3 %
при object-fit: fill.

Запуск из корня репозитория:  python -X utf8 tools/images/audit_products.py [out.json]
"""
import asyncio, json, os, sys
from playwright.async_api import async_playwright

STAND = os.environ.get('STAND', 'https://vasil.crazytest.ru/vitafon.ru')
ROOT = os.path.join(os.path.dirname(__file__), '..', '..', 'www')
CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe'

JS = r"""
() => {
  const sel = '.imm-product__gallery img, .imm-product-related img, .product-thumb img, .imm-product-order-dialog__image, .imm-product__description img';
  return [...document.querySelectorAll(sel)].map(img => {
    const r = img.getBoundingClientRect();
    const cs = getComputedStyle(img);
    // сколько пикселей реально занимает картинка: при contain она вписана в рамку
    let dw = r.width, dh = r.height;
    if (cs.objectFit === 'contain' && img.naturalWidth) {
      const k = Math.min(r.width / img.naturalWidth, r.height / img.naturalHeight);
      dw = img.naturalWidth * k; dh = img.naturalHeight * k;
    }
    return {dw: Math.round(dw), dh: Math.round(dh), src: img.currentSrc || img.src, nw: img.naturalWidth, nh: img.naturalHeight,
            w: Math.round(r.width), h: Math.round(r.height), fit: cs.objectFit,
            where: img.closest('.imm-product__gallery-thumbs') ? 'thumb'
                 : img.closest('.imm-product__gallery') ? 'main'
                 : img.closest('.imm-product-related') ? 'related'
                 : img.closest('.imm-product-order-dialog') ? 'dialog'
                 : img.closest('.imm-product__description') ? 'desc' : 'card'};
  }).filter(x => x.w > 0);
}
"""


async def page_imgs(ctx, url):
    p = await ctx.new_page()
    errors = []
    p.on('pageerror', lambda e: errors.append(str(e)))
    await p.goto(url, wait_until='load', timeout=60000)
    # ленивые картинки: прокрутить до конца
    await p.evaluate("""async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) {
        window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } }""")
    await p.wait_for_timeout(800)
    res = await p.evaluate(JS)
    await p.close()
    return res, errors


async def main(out):
    urls = json.load(open(os.path.join(ROOT, 'content', 'product-urls.json'), encoding='utf8'))
    pages = [(f'product {k}', STAND + v) for k, v in urls.items()]
    pages += [(f'catalog {c}', STAND + '/tovary_zdorovia' + c) for c in
              ('', '/apparaty_vitafon', '/dopolnenia_vitafon', '/literatura', '/sredstva_zashhity_pozvonochnika')]
    rows = []
    async with async_playwright() as pw:
        br = await pw.chromium.launch(executable_path=CHROME,
                                      args=['--host-resolver-rules=MAP vasil.crazytest.ru 87.236.16.91'])
        for vw, vh in ((390, 844), (1440, 900)):
            ctx = await br.new_context(viewport={'width': vw, 'height': vh}, device_scale_factor=1)
            for name, url in pages:
                imgs, errs = await page_imgs(ctx, url)
                for i in imgs:
                    i.update(page=name, url=url, vw=vw)
                    rows.append(i)
                if errs:
                    print('JS errors', name, vw, errs)
            await ctx.close()
        await br.close()
    json.dump(rows, open(out, 'w', encoding='utf8'), ensure_ascii=False, indent=1)
    print('rows', len(rows))


if __name__ == '__main__':
    asyncio.run(main(sys.argv[1] if len(sys.argv) > 1 else 'audit.json'))
